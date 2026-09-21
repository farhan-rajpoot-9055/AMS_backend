<?php

namespace App\Services\TrialBalance;

use App\Models\Account\Account;
use App\Models\Currency\Currency;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;

class TrialBalanceService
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
     *
     * @return array
     */
    public function list($page, $view, $sortBy, $orderBy, $date_range, $start, $end){
        $organizationId = request()->_current_user->current_organization_id;
        $date =  convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
        // get all account ids which are used in that specific time
        $accountIds = JournalEntries::whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
            ->where('display_entry', true)->where('organization_id',$organizationId)
            ->has('journal')->groupBy('account_id')->get()->pluck('account_id');
        $trialBalance = $this->getTrialBalance($accountIds, $dateRange, $organizationId);
        $message = ($trialBalance['total_records'] > 0) ? 'trial balance record found' : 'No record found';
        $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'trial_balance');
        return [
            'message' => $message,
            'data'  => $trialBalance,
            'show_onboard_screen' => $showOnboardScreen
        ];
    }

    private function getTrialBalance($accountIds, $dateRange, $organizationId){
        $trialBalance = [];
        $totalDebit = $totalCredit = $total_records = 0;
        $base_currency = Currency::getOrganizationBaseCurrency();
        if(count($accountIds) > 0){
            $accounts = Account::with(['account_category', 'journal_entries' => function($query) use($dateRange, $organizationId){
                $query->with('journal')->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId]);
            }])->whereIn('id',$accountIds)->orderBy('title', 'asc')->get();
            foreach ($accounts as $i=>$account){
                $totalAccDebit = $totalAccCredit = $debit = $credit = 0;
                /*$journalEntries = JournalEntries::with(['account', 'journal'])
                    ->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId,'account_id' => $account->id]);*/
                $accountType = ($account->account_category->debit) ? 'debit' : 'credit';
                //$totalAccDebit = (clone $journalEntries)->where('type','=','debit')->sum('amount');
                $totalAccDebit = $account->journal_entries->where('type','=','debit')->sum('amount');
                //$totalAccCredit = (clone $journalEntries)->where('type','=','credit')->sum('amount');
                $totalAccCredit = $account->journal_entries->where('type','=','credit')->sum('amount');
               /* foreach ($journalEntries as $entry){
                    if(($entry->type == 'debit')){
                        $totalAccDebit += $entry->amount;
                    }else{
                        $totalAccCredit += $entry->amount;
                    }
                }*/
                if($accountType == 'debit'){
                    $debit = $totalAccDebit - $totalAccCredit;
                    $credit = null;
                }else{
                    $credit = $totalAccCredit - $totalAccDebit;
                    $debit = null;
                }
                if($accountType == 'debit' && $debit < 0){
                    $credit = abs($debit);
                    $debit = null;
                }elseif($accountType == 'credit' && $credit < 0){
                    $debit = abs($credit);
                    $credit = null;
                }
                $trialBalance[$i]['account_id'] = $account->id;
                $trialBalance[$i]['category'] = $account->account_category_name;
                $trialBalance[$i]['type'] = $account->account_type_name;
                $trialBalance[$i]['sub_type'] = $account->account_subtype_name;
                $trialBalance[$i]['title'] = $account->title;
                $trialBalance[$i]['account_no'] = $account->account_no;
                $trialBalance[$i]['description'] = $account->description;
                $trialBalance[$i]['account_type'] = $accountType;
                $trialBalance[$i]['debit'] = ($debit != null) ? formatNumber($debit,'price') : null;
                $trialBalance[$i]['credit'] = ($credit != null) ? formatNumber($credit,'price') : null;
                $trialBalance[$i]['currency_symbol'] = $base_currency->symbol;
                $totalDebit += $debit;
                $totalCredit += $credit;
                $total_records++;
            }
        }
        return [
            'trial_balance' => array_values($trialBalance),
            'credit' => formatNumber($totalCredit,'price'),
            'debit' => formatNumber($totalDebit,'price'),
            'total_records' => $total_records,
            'currency_symbol' => $base_currency->symbol
        ];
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
     *
     * @return mixed
     */
    public function pdf($type, $sortBy, $orderBy, $date_range, $start, $end, $page, $view)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $trialBalance = $this->list($page, $view, $sortBy, $orderBy, $date_range, $start, $end);
        if($type === 'pdf') {
            return \PDF::loadView('new-pdf.trial-balance-pdf', [
                'trial_balance' => $trialBalance['data']['trial_balance'],
                'totalCredit' =>$trialBalance['data']['currency_symbol'].$trialBalance['data']['credit'],
                'totalDebit' =>$trialBalance['data']['currency_symbol'].$trialBalance['data']['debit'],
                'organization' => $organization,
            ])->download('TrialBalance');
        } else {
            return [
                'body' => view('new-pdf.journal-pdf')
                    ->with([
                        'trial_balance' => $trialBalance['data']['trial_balance'],
                        'totalCredit' =>$trialBalance['data']['currency_symbol'].$trialBalance['data']['credit'],
                        'totalDebit' =>$trialBalance['data']['currency_symbol'].$trialBalance['data']['debit'],
                        'organization' => $organization])->render()
            ];
        }
    }


}
