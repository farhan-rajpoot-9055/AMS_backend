<?php

namespace App\Services\Report;

use App\Models\Account\Account;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Account\AccountBalance;
use App\Services\Ledger\LedgerService;
use Illuminate\Support\Facades\Log;

class AccountingReportService extends BaseReportService
{

    private $ledgerService;

    /**
     * TaxReportService constructor.
     *
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $date_range
     * @param $start
     * @param $end
     * @param $warehouseId
     * @param $contactId
     * @param $status
     * @param $item
     * @param $items
     */
    public function __construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items)
    {
        parent::__construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items);
        $this->ledgerService = new LedgerService();
    }


    /**
     * Returns the tax details report
     *
     * @return array
     */
    public function generalLedgerReport()
    {
        $organizationId = request()->_current_user->current_organization_id;
        $date = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($this->date_range, $date, $this->start, $this->end);
        // get all account ids which are used in that specific time
        $accountIds = JournalEntries::whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
            ->where('display_entry', true)->where('organization_id',$organizationId)
            ->has('journal')->groupBy('account_id')->get()->pluck('account_id');
        $ledgerBalance = $this->getLedgerBalance($accountIds, $dateRange, $organizationId,$this->orderBy,$this->sortBy);
        $ledgerBalance = $this->view ? GetCustomPagination($ledgerBalance, $this->page, $this->view) : $ledgerBalance;
        return ['data' => $ledgerBalance] ;
    }

    /**
     * Returns the Tax details report in pdf
     *
     * @return mixed
     */
    public function generalLedgerReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $report = $this->generalLedgerReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.general-ledger-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $organization,
                    $startingDate,
                    $endingDate
                ]
            ]
        )->stream();
    }

    private function getLedgerBalance($accountIds, $dateRange, $organizationId,$orderBy,$sortBy = 'title'){
        $trialBalance = [];
        $total = null;
        $totalDebit = $totalCredit = $total_records = 0;
        $base_currency = Currency::getOrganizationBaseCurrency();
        if(count($accountIds) > 0){
            $accounts = Account::with(['account_category', 'journal_entries' => function($query) use($dateRange, $organizationId){
                $query->with('journal')->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId]);
            }])->whereIn('id',$accountIds)->orderBy($sortBy, $orderBy)->get();
            foreach ($accounts as $i=>$account){
                $totalAccDebit = $totalAccCredit = $debit = $credit = 0;
                $accountType = ($account->account_category->debit) ? 'debit' : 'credit';
                $totalAccDebit = $account->journal_entries->where('type','=','debit')->sum('amount');
                $totalAccCredit = $account->journal_entries->where('type','=','credit')->sum('amount');
                if($accountType == 'debit'){
                    $total = $totalAccDebit - $totalAccCredit;
                }else{
                    $total = $totalAccCredit - $totalAccDebit;
                }
                if($accountType == 'debit' && $debit < 0){
                    $total = abs($debit);

                }elseif($accountType == 'credit' && $credit < 0){
                    $total = abs($credit);
                }
                $trialBalance[$i]['account_id'] = $account->id;
                $trialBalance[$i]['title'] = $account->title;
                $trialBalance[$i]['account_type'] = $accountType;
                $trialBalance[$i]['total_balance'] = ($total != null) ? formatNumber($total,'price') : null;
                $trialBalance[$i]['debit'] = $totalAccDebit;
                $trialBalance[$i]['credit'] = $totalAccCredit;
                $trialBalance[$i]['balance_type'] = ($total < 0 && $accountType == 'debit') ? 'credit': 'debit';
                $trialBalance[$i]['currency_symbol'] = $base_currency->symbol;
                $totalDebit += $debit;
                $totalCredit += $credit;
                $total_records++;
            }
        }
        return array_values($trialBalance);
    }

    public function showAccountHistory($accountId, $page, $view, $sortBy, $orderBy, $date_range, $start, $end){
        // dd($accountId);
        $organizationId = request()->_current_user->current_organization_id;
        $date = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
        // get all account ids which are used in that specific time
        $entry = Account::where('organization_id',$organizationId)->where('id',$accountId)->first();
        if($entry){
            $accountHistory = $this->getAccountHistory($accountId, $dateRange, $organizationId);
            if(isset($accountHistory) && $accountHistory != null){
                return [
                    'data' => $accountHistory,
                ];
            }else{
                return [
                    'message' => 'No record found',
                ];
            }
        }else{
            abort(401,'Account not found');
        }
        
    }

    private function getAccountHistory($accountId, $dateRange, $organizationId){
        $history = [];
        $total_records = 0;
        $base_currency = Currency::getOrganizationBaseCurrency();
        if($accountId){
            $account = Account::with(['account_category', 'journal_entries' => function($query) use($dateRange, $organizationId){
                $query->with('journal');
                if($dateRange['start'] == $dateRange['end']){
                    $query->whereDate('transaction_date', $dateRange['start']);
                } else {
                    $query->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']]);
                }
                    $query->where(['organization_id' => $organizationId]);
            }])->where('id',$accountId)->first();
                $totalDebit = $totalCredit = $runningBalance = 0;
                $accountType = ($account->account_category->debit) ? 'debit' : 'credit';
                $accountHistory = [];
                $initBalanceType = $accountType;
                $index = 0;
                $initAccountBalance = AccountBalance::where(['account_id' => $account->id, 'organization_id' => $organizationId, 'duration' => 'daily'])
                    ->where('balance_date', '<' , $dateRange['start'])->orderBy('id','desc')->first();
                $initBalance = 0;
                if($initAccountBalance){
                    $initBalance = $initAccountBalance->balance;
                    $initBalanceType = $initAccountBalance->type;
                }
                // first entry in account transaction
                $accountHistory[$index]['title'] = 'Opening Balance';
                $accountHistory[$index]['transaction_type'] = 'Balance b/f';
                $accountHistory[$index]['transaction_no'] = isset($account->journal) ? $account->journal->subject : null;
                $accountHistory[$index]['transaction_details'] = null;
                $accountHistory[$index]['date'] = $dateRange['start'];
                $accountHistory[$index]['debit'] = ($initBalanceType == 'debit') ? $initBalance : null;
                $accountHistory[$index]['credit'] = ($initBalanceType == 'credit') ? $initBalance : null;
                $accountHistory[$index]['balance'] = null;
                $accountHistory[$index]['balance_type'] = ($initBalance == 0) ? 'null' : $initBalanceType;
                $accountHistory[$index]['total_balance'] = isset($initBalance) ? $initBalance : null;
                $accountHistory[$index]['symbol'] = $base_currency->symbol;
                if($initBalanceType == 'debit'){
                    $totalDebit += $initBalance;
                }else{
                    $totalCredit += $initBalance;
                }
                foreach ($account->journal_entries as $key => $entry){
                    if($accountType == 'debit'){
                        $getDetails = $this->ledgerService->getDebitAccountRunningBalance($entry, $accountHistory, $index, $totalDebit, $totalCredit, $accountType);
                        $getDetails['balance'] = $getDetails['debit'] - $getDetails['credit'];
                    }else{
                        $getDetails = $this->ledgerService->getCreditAccountRunningBalance($entry, $accountHistory, $index, $totalDebit, $totalCredit, $accountType);
                        $getDetails['balance'] = $getDetails['credit'] - $getDetails['debit'];
                    }
                    $balance_type = $accountType;
                    if($getDetails['balance'] == 0){
                        $balance_type = 'null';
                    }elseif($getDetails['balance'] < 0){
                        if($accountType == 'debit'){
                            $balance_type = 'credit';
                        }else{
                            $balance_type = 'debit';
                        }
                    }
                    $accountHistory[$index+1]['title'] = isset($account->title) ? $account->title : null;
                    $accountHistory[$index+1]['transaction_type'] = isset($entry->journal) ? $entry->journal->transaction_type : null;
                    $accountHistory[$index+1]['transaction_no'] = isset($entry->journal) ? $entry->journal->subject : null;
                    $accountHistory[$index+1]['transaction_details'] = isset($entry->description) ? $entry->description : null;
                    $accountHistory[$index+1]['date'] = $entry->transaction_date;
                    $accountHistory[$index+1]['debit'] = ($entry->type == 'debit') ? $entry->amount : null;
                    $accountHistory[$index+1]['credit'] = ($entry->type == 'credit') ? $entry->amount : null;
                    $accountHistory[$index+1]['balance'] = abs(formatNumber($getDetails['balance'], 'price'));
                    $accountHistory[$index+1]['balance_type'] = $balance_type;
                    $accountHistory[$index+1]['total_balance'] = isset($entry->amount) ? $entry->amount : null;
                    $accountHistory[$index+1]['symbol'] = $base_currency->symbol;
                    $totalCredit = $getDetails['credit'];
                    $totalDebit = $getDetails['debit'];
                    $index++;
                }
                // last entry in account transaction
                $getDetails = $this->ledgerService->getAccountCDBalance($accountHistory, $index, $dateRange, $totalDebit, $totalCredit, $base_currency->symbol, $accountType);
                $accountHistory[$index+1] = $getDetails['transaction'];
                $totalCredit = abs(formatNumber($getDetails['credit'],'price'));
                $totalDebit = abs(formatNumber($getDetails['debit'],'price'));
                $history = [
                    'id' => $account->id,
                    'title' => $account->title,
                    'account_type' => $accountType,
                    'credit' => $totalCredit,
                    'debit' => $totalDebit,
                    'transactions' => $accountHistory,
                ];
                $history['currency_symbol'] = $base_currency->symbol;
        }
        return $history;
    }

}
