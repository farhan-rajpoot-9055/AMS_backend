<?php

namespace App\Services\Ledger;

use App\Models\Account\Account;
use App\Models\Account\AccountBalance;
use App\Models\Currency\Currency;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;

class LedgerService
{

    /**
     * Trial Balance list
     * @param $view
     * @param $page
     * @param $sortBy
     * @param $orderBy
     * @param $date_range
     * @param $start
     * @param $end
     * @param $filterAccountIds
     *
     * @return array
     */
    public function list($page, $view, $sortBy, $orderBy, $date_range, $start, $end, $filterAccountIds = null){
        $organizationId = request()->_current_user->current_organization_id;
        $date =  convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
        // get all account ids which are used in that specific time
        $accountIds = JournalEntries::whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
            ->where('display_entry', true)->where('organization_id',$organizationId)
            ->has('journal')->groupBy('account_id')->get()->pluck('account_id');
        if(!empty($filterAccountIds)){
            $accountIds = $accountIds->intersect($filterAccountIds)->values();
        }
        $ledger = $this->getLedger($accountIds, $dateRange, $organizationId);
        $message = ($ledger['total_records'] > 0) ? 'ledger records found' : 'No record found';
        $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'ledger');
        return [
            'message' => $message,
            'data'  => $ledger,
            'show_onboard_screen' => $showOnboardScreen
        ];
    }

    private function getLedger($accountIds, $dateRange, $organizationId){
        $ledger = [];
        $total_records = 0;
        $base_currency = Currency::getOrganizationBaseCurrency();
        if(count($accountIds) > 0){
            $accounts = Account::with(['account_category', 'journal_entries' => function($query) use($dateRange, $organizationId){
                $query->with('journal')->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId]);
            }])->whereIn('id',$accountIds)->orderBy('title', 'asc')->get();
            foreach ($accounts as $i=> $account){
                $totalDebit = $totalCredit = $runningBalance = 0;
                //DB::enableQueryLog();
                /*$journalEntries = JournalEntries::with(['journal'])->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId,'account_id' => $account->id])->get();*/
                $accountType = ($account->account_category->debit) ? 'debit' : 'credit';
                //dd(DB::getQueryLog());
                $accountLedger = [];
                $initBalanceType = $accountType;
                $index = 0;
                // get initial balance from account_balances
                //DB::enableQueryLog();
                $initAccountBalance = AccountBalance::where(['account_id' => $account->id, 'organization_id' => $organizationId, 'duration' => 'daily'])
                    ->where('balance_date', '<' , $dateRange['start'])->orderBy('id','desc')->first();
                //dd(DB::getQueryLog());
                $initBalance = 0;
                if($initAccountBalance){
                    $initBalance = $initAccountBalance->balance;
                    $initBalanceType = $initAccountBalance->type;
                }
                // first entry in account transaction
                $accountLedger[$index]['transaction'] = 'Balance b/f';
                $accountLedger[$index]['split'] = null;
                $accountLedger[$index]['date'] = $dateRange['start'];
                $accountLedger[$index]['debit'] = ($initBalanceType == 'debit') ? $initBalance : null;
                $accountLedger[$index]['credit'] = ($initBalanceType == 'credit') ? $initBalance : null;
                $accountLedger[$index]['balance'] = null;
                $accountLedger[$index]['balance_type'] = ($initBalance == 0) ? 'nill' : $initBalanceType;
                $accountLedger[$index]['narration'] = null;
                $accountLedger[$index]['symbol'] = $base_currency->symbol;
                if($initBalanceType == 'debit'){
                    $totalDebit += $initBalance;
                }else{
                    $totalCredit += $initBalance;
                }
                foreach ($account->journal_entries as $key => $entry){
                    if($accountType == 'debit'){
                        $getDetails = $this->getDebitAccountRunningBalance($entry, $accountLedger, $index, $totalDebit, $totalCredit, $accountType);
                        $getDetails['balance'] = $getDetails['debit'] - $getDetails['credit'];
                    }else{
                        $getDetails = $this->getCreditAccountRunningBalance($entry, $accountLedger, $index, $totalDebit, $totalCredit, $accountType);
                        $getDetails['balance'] = $getDetails['credit'] - $getDetails['debit'];
                    }
                    //echo $getDetails['balance']."\r\n";
                    $balance_type = $accountType;
                    if($getDetails['balance'] == 0){
                        $balance_type = 'nill';
                    }elseif($getDetails['balance'] < 0){
                        if($accountType == 'debit'){
                            $balance_type = 'credit';
                        }else{
                            $balance_type = 'debit';
                        }
                    }/*elseif($getDetails['balance'] > 0){
                        if($accountType == 'debit' &&  $accountLedger[$index]['balance_type'] == 'credit'){
                            $balance_type = 'credit';
                        }elseif($accountType == 'credit' &&  $accountLedger[$index]['balance_type'] == 'debit'){
                            $balance_type = 'debit';
                        }else{
                            $balance_type = $accountType;
                        }
                    }*/
//                    dd($entry->journal->subject);
                    $accountLedger[$index+1]['transaction'] = isset($entry->journal) ? $entry->journal->transaction_type : '-';
                    $accountLedger[$index+1]['transaction_no'] = isset($entry->journal) ? $entry->journal->subject : '-';
                    $accountLedger[$index+1]['split'] = null;
                    $accountLedger[$index+1]['date'] = $entry->transaction_date;
                    $accountLedger[$index+1]['debit'] = ($entry->type == 'debit') ? $entry->amount : null;
                    $accountLedger[$index+1]['credit'] = ($entry->type == 'credit') ? $entry->amount : null;
                    $accountLedger[$index+1]['balance'] = abs(formatNumber($getDetails['balance'], 'price'));
                    $accountLedger[$index+1]['balance_type'] = $balance_type;
                    $accountLedger[$index+1]['narration'] = isset($entry->journal) ? $entry->journal->notes : "-";
                    $accountLedger[$index+1]['symbol'] = $base_currency->symbol;
                    $totalCredit = $getDetails['credit'];
                    $totalDebit = $getDetails['debit'];
                    $index++;
                }
                // last entry in account transaction
                $getDetails = $this->getAccountCDBalance($accountLedger, $index, $dateRange, $totalDebit, $totalCredit, $base_currency->symbol, $accountType);
                $accountLedger[$index+1] = $getDetails['transaction'];
                $totalCredit = abs(formatNumber($getDetails['credit'],'price'));
                $totalDebit = abs(formatNumber($getDetails['debit'],'price'));
                $ledger[$i] = [
                    'id' => $account->id,
                    'title' => $account->title,
                    'account_type' => $accountType,
                    'credit' => $totalCredit,
                    'debit' => $totalDebit,
                    'transactions' => $accountLedger,
                ];
                $total_records++;
            }
        }
        return [
            'ledger' => $ledger,
            'currency_symbol' => $base_currency->symbol,
            'total_records' => $total_records
        ];
    }

    public function getDebitAccountRunningBalance($entry, $accountLedger, $index, $totalDebit, $totalCredit, $accountType){
        if($index == 0){
            $accBalance = ($accountLedger[$index]['debit'] !== null) ? $accountLedger[$index]['debit'] : $accountLedger[$index]['credit'];
        }else{
            $accBalance = $accountLedger[$index]['balance'];
        }
        $balanceType = ($accountLedger[$index]['balance_type'] == 'nill') ? $accountType : $accountLedger[$index]['balance_type'];
        if($entry->type == 'debit'){
            $balance = ($balanceType == 'debit') ? $accBalance + $entry->amount : $accBalance - $entry->amount;
            $totalDebit = $totalDebit + $entry->amount;
        }else{
            $balance = ($balanceType == 'credit') ? $accBalance + $entry->amount : $accBalance - $entry->amount;
            $totalCredit = $totalCredit + $entry->amount;
        }
        return ['balance' => $balance, 'debit' => abs($totalDebit), 'credit' => abs($totalCredit)];
    }

    public function getCreditAccountRunningBalance($entry, $accountLedger, $index, $totalDebit, $totalCredit, $accountType){
        if($index == 0){
            $accBalance = ($accountLedger[$index]['credit'] !== null) ? $accountLedger[$index]['credit'] : $accountLedger[$index]['debit'];
        }else{
            $accBalance = $accountLedger[$index]['balance'];
        }
        $balanceType = ($accountLedger[$index]['balance_type'] == 'nill') ? $accountType : $accountLedger[$index]['balance_type'];
        if($entry->type == 'debit'){
            $balance = ($balanceType == 'debit') ? $accBalance + $entry->amount : $accBalance - $entry->amount;
            $totalDebit = $totalDebit + $entry->amount;
        }else{
            $balance = ($balanceType == 'credit') ? $accBalance + $entry->amount : $accBalance - $entry->amount;
            $totalCredit = $totalCredit + $entry->amount;
        }
        return ['balance' => $balance, 'debit' => abs($totalDebit), 'credit' => abs($totalCredit)];
    }

    public function getAccountCDBalance($accountLedger, $index, $dateRange, $totalDebit, $totalCredit, $symbol, $accountType){
        $data = [];
        $lastBalance = $accountLedger[$index]['balance'];
        $calc_balance = abs($accountLedger[$index]['balance']);
        $balance_type = $accountLedger[$index]['balance_type'];
        $debit = $credit = 0;
        // if account type is debit
        if($accountType == 'debit'){
            // if last balance is positive or zero, and balance type is also debit then balance entry will be in credit side
            if($lastBalance >= 0 && $balance_type == 'debit'){
                $credit = $calc_balance;
                $debit = null;
                $totalCredit += $calc_balance;
            }
            // if last balance is positive or zero, and balance type is credit then balance entry will be in debit side
            else if($lastBalance > 0 && $balance_type == 'credit'){
                $debit = $calc_balance;
                $credit = null;
                $totalDebit += $calc_balance;
            }
            // if last balance is negative, then balance entry will be in debit side
            else{
                $debit = $calc_balance;
                $data['credit'] = null;
                $totalDebit += $calc_balance;
            }
        }
        // if account type is credit
        else{
            // if last balance is positive or zero, and balance type is also credit then balance entry will be in debit side
            if($lastBalance >= 0 && $balance_type == 'credit'){
                $debit = $calc_balance;
                $credit = null;
                $totalDebit += $calc_balance;
            }
            // if last balance is positive or zero, and balance type is debit then balance entry will be in credit side
            else if($lastBalance > 0 && $balance_type == 'debit'){
                $credit = $calc_balance;
                $debit = null;
                $totalCredit += $calc_balance;
            }
            // if last balance is negative, then balance entry will be in credit side
            else{
                $credit = $calc_balance;
                $debit = null;
                $totalCredit += $calc_balance;
            }
        }
        $data['transaction'] = 'Balance c/d';
        $data['split'] = null;
        $data['date'] = $dateRange['end'];
        $data['debit'] = $debit;
        $data['credit'] = $credit;
        $data['balance'] = null;
        $data['balance_type'] = null;
        $data['total_balance'] = isset($debit) ? $debit : $credit;
        $data['narration'] = null;
        $data['symbol'] = $symbol;
        return ['transaction' => $data, 'debit' => abs($totalDebit), 'credit' => abs($totalCredit)];
    }


    /**
     * PDF
     *
     * @param $type
     * @param $sortBy
     * @param $orderBy
     * @param $date_range
     * @param $start
     * @param $end
     * @param $page
     * @param $view
     * @param $filterAccountIds
     *
     * @return mixed
     */
    public function pdf($type, $sortBy, $orderBy, $date_range, $start, $end, $page, $view, $filterAccountIds = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $base_currency = Currency::getOrganizationBaseCurrency();
        $ledger = $this->list($page, $view, $sortBy, $orderBy, $date_range, $start, $end, $filterAccountIds);
        $date = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
//        dd($ledger);
        if($type === 'pdf') {
            return \PDF::loadView('new-pdf.ledger-pdf', [
                'ledger' => $ledger['data']['ledger'],
                'organization' => $organization,
                'currency_symbol' => $base_currency->symbol,
                'dateRange' => $dateRange,
            ])->download('Ledger');
        } else {
            return [
                'body' => view('new-pdf.ledger-pdf')
                    ->with([
                        'ledger' => $ledger['data']['ledger'],
                        'organization' => $organization,
                        'currency_symbol' => $base_currency->symbol,
                        'dateRange' => $dateRange,
                    ])->render()
            ];
        }
    }
}
