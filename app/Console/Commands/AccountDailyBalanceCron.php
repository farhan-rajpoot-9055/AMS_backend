<?php

namespace App\Console\Commands;

use App\Models\Account\Account;
use App\Models\Account\AccountBalance;
use App\Models\Account\AccountCategory;
use App\Models\CronLogs\CronLogsAccountBalance;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use App\Models\User;
use Illuminate\Console\Command;
class AccountDailyBalanceCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'account:balance';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is calculate daily balance of accounts of an organization for previous date';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {
        // gat all organizations
        $organizations = Organization::whereJsonContains('platform_type', config('app.platformtype_name'))->get();
        $date = date('Y-m-d');
            $accData = [];
        foreach ($organizations as $org){
           /* if($org->id != 666){
                continue;
            }*/
            // check if organization is books platform or shared organization
            $user = User::where('id',$org->owner_id)->first();
            $endDate = $date." 23:59:59";
            // to find 1 day before end date
            $dateTime = \DateTime::createFromFormat('Y-m-d H:i:s', $endDate);
            $dateTime->modify('-1 day');
            $previousDayDate = $dateTime->format('Y-m-d');

            $startDate = null;
            echo $org->platform_type.' --> '.$org->id.' --> '.$org->name.' --> '.$user->name.' --> '.$user->email."\r\n";
            // fetch all organizations accounts
            $accounts = Account::where('organization_id', $org->id)->with('account_category')->get();
            if(count($accounts) > 0){
                $cronCount =0;
                    $i=0;
                foreach ($accounts as $key => $account){
                    // check from which date we need to start calculate balance, to check this we need to find last entry account balances table
                    // check last date entry of that organization in account balances
                    $account_balance = AccountBalance::where(['organization_id' => $org->id, 'account_id' => $account->id])->orderBy('id', 'desc')->first();
                    $cronLogRecord = CronLogsAccountBalance::where('organization_id',$org->id)->first();
                    if($cronLogRecord){

                    if($previousDayDate == $cronLogRecord->balance_date && $cronLogRecord->status == 'complete'){
                        continue;
                    }

                        $startDate = $cronLogRecord->balance_date;
                    }
                    elseif($account_balance){
                        $startDate = $account_balance->balance_date;
                    }
                    else{
                        $startDate = $account->created_at;
                    }
//                    $accountType = ($account->account_category->debit == 1) ? "debit" : "credit";
                    echo "\t".$key.' '.$account->id.' --> '.$account->title. ' start date is: '
                        .date('Y-m-d', strtotime($startDate)). '   end date is: '.date('Y-m-d', strtotime($endDate))."\r\n";
                    $period = new \DatePeriod(
                        new \DateTime($startDate),
                        new \DateInterval('P1D'),
                        new \DateTime($endDate)
                    );
                    foreach ($period as $key => $value) {
                        if($account->account_category_id == null){
                            $i++;
                            $this->CronDataEntry($org->id,$account->id,$value->format('Y-m-d'));
                            if(count($accounts) == $i){
                                CronLogsAccountBalance::where('organization_id',$org->id)->update(['status'=>'complete']);
                            }
                            continue;
                        }
                        $currentDate = new \DateTime();
                        $orgTimeZone = convertTimeToUserZone(date('Y-m-d'), $org->time_zone);
                       // if($value->format('Y-m-d 00"0000') < $orgTimeZone) {
                        if ($value->format('Y-m-d') != $currentDate->format('Y-m-d')) {

                                //echo "\t\t" . $value->format('Y-m-d') . "\r\n";
                                /*if($startDate === $value->format('Y-m-d')){
                                    continue;
                                }*/
                                $debitAccountBalance = 0;
                                $creditAccountBalance = 0;
                                //get all accounts journal entries between dates
                                $journalEntries = JournalEntries::where(['account_id' => $account->id, 'organization_id' => $org->id,'display_entry' => true])
                                    ->whereBetween('transaction_date', [$value->format('Y-m-d 00:00:00'), $value->format('Y-m-d 23:59:59')])
                                    ->get();
                                $accountBalanceEntry = AccountBalance::where(['account_id' => $account->id, 'organization_id' => $org->id])->latest()->first();
                                if ($accountBalanceEntry) {
                                    if($accountBalanceEntry->balance_date == $value->format('Y-m-d')){
                                        continue;
                                    }
                                    if ($accountBalanceEntry->type == 'debit') {
                                        $debitAccountBalance = $debitAccountBalance + $accountBalanceEntry->balance;
                                    } else {
                                        $creditAccountBalance = $creditAccountBalance + $accountBalanceEntry->balance;
                                    }
                                }
                                if (count($journalEntries) > 0) {
                                    $accountBalance = 0;
                                    $type = "";
                                    foreach ($journalEntries as $journalEntry) {
                                        if ($journalEntry->type == 'debit') {
                                            $debitAccountBalance += $journalEntry->amount;
                                        } else {
                                            $creditAccountBalance += $journalEntry->amount;
                                        }
                                    }
                                    if ($account->account_category->debit == 1) {
                                        $accountBalance = $debitAccountBalance - $creditAccountBalance;
                                        $type = ($accountBalance < 0) ? 'credit' : 'debit';
                                    }
                                    if ($account->account_category->debit == 1) {
                                        $accountBalance = $debitAccountBalance - $creditAccountBalance;
                                        $type = ($accountBalance >= 0) ? 'debit' : 'credit';
                                    }
                                    if ($account->account_category->debit == 0) {
                                        $accountBalance = $creditAccountBalance - $debitAccountBalance;
                                        $type = ($accountBalance < 0) ? 'debit' : 'credit';
                                    }
                                    if ($account->account_category->debit == 0) {
                                        $accountBalance = $creditAccountBalance - $debitAccountBalance;
                                        $type = ($accountBalance >= 0) ? 'credit' : 'debit';
                                    }
                                    $data = [
                                        'account_id' => $account->id,
                                        'balance' => abs($accountBalance),
                                        'type' => $type,
                                        'duration' => 'daily',
                                        'balance_date' => $value->format('Y-m-d'),
                                        'organization_id' => $org->id,
                                        'added_by' => 'system_generated'
                                    ];
                                    $accData[] = $data;
                                    var_dump($data);
                                    echo "-------------------------------------\r\n\r\n";
                                    AccountBalance::create($data);
                                   $this->CronDataEntry($org->id,$account->id,$value->format('Y-m-d'));
                                    $cronCount += 1;
                                }else{
                                    $i++;
                                    $this->CronDataEntry($org->id,$account->id,$value->format('Y-m-d'));
                                    if(count($accounts) == $i){
                                        CronLogsAccountBalance::where('organization_id',$org->id)->update(['status'=>'complete']);
                                    }
                                }
                            }
                        /*}else{
                            continue;
                        }*/
                    }
                }
                if(count($accData) == $cronCount){
                    CronLogsAccountBalance::where('organization_id',$org->id)->update(['status'=>'complete']);
                }

        }
            }

    }

    public function CronDataEntry($orgId,$accountId,$balanceDate){
        $cronLogAccountBalance = CronLogsAccountBalance::where('organization_id',$orgId)->first();
        $logData=[
            'organization_id' => $orgId,
            'account_id' => $accountId,
            'balance_date' => $balanceDate
        ];
        if($cronLogAccountBalance){
            $cronLogAccountBalance->update($logData);
        }else{
            CronLogsAccountBalance::create($logData);
        }
    }
}


