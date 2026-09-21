<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use Illuminate\Support\Facades\DB;

trait ExpenseJournalTrait
{
    /**
     * check journal entry
     * @param $expenseId
     * @param $organizationId
     * @param $expense
     * @param $expenseDetails
     * @param $customerId
     * @param $createdBy
     * @param $action
     * @param $vendorId
     * @param $time_zone
     *
     * @return array
     */
    function ExpenseStoreJournal($expenseId, $organizationId, $expense,$expenseDetails, $customerId, $createdBy, $action , $vendorId, $time_zone){
        if($expense->itemize == false){
            $getCreditAccountForPaymentAccounts = $this->getPaymentAccount($organizationId, $expense->paid_through_id,$expense->total_amount);
            $getDebitAccountForExpenseAccounts = $this->getExpenseAccount($organizationId, $expense->expense_account_id,$expense->total_amount);
            $account_details = array_merge($getCreditAccountForPaymentAccounts, $getDebitAccountForExpenseAccounts);
            DB::beginTransaction();
            $journalData = [
                'subject_id' => $expenseId,
                'contact_id' => $vendorId,
                'module_type' => 'expense',
                'transaction_type' => 'Expense',
                'organization_id' => $organizationId,
                'created_by' => $createdBy,
                'time_zone' => $time_zone,
                'added_by' => 'system'
            ];
            $journal = Journal::store($journalData);
            if($journal){
                // storing journal entries
                $journalEntryData = [
                    'accounts' => $account_details,
                    'contact_id' => $vendorId,
                    'module_type' => 'expense',
                    'transaction_type' => 'Expense',
                    'journal_id' => $journal['journal']->id,
                    'organization_id' => $organizationId,
                    'transaction_date' => $journal['journal']->transaction_date,
                    'created_by' => $createdBy,
                ];
                $journalEntries = JournalEntries::store($journalEntryData);
                $journalDetails = JournalDetails::store($journalEntryData, 'expense', $expenseId);
                DB::commit();
                return ['status' => true, 'message' => 'Journal created successfully'];
            }else{
                return ['status' => false, 'message' => 'something went wrong'];
            }
        }else{
            $allAccounts = [];
            $account_details = null;
            foreach ($expenseDetails as $expenseDetail){
               $total = $expenseDetail->amount +$expenseDetail->tax_amount;
               $getCreditAccountForPaymentAccounts = $this->getPaymentAccount($organizationId, $expense->paid_through_id,$total);
               $getDebitAccountForExpenseAccounts = $this->getExpenseAccount($organizationId, $expenseDetail->expense_account_id,$total);
               $account_details[] = array_merge($getCreditAccountForPaymentAccounts, $getDebitAccountForExpenseAccounts);
           }
            $merged = [];
            foreach ($account_details as $group) {
                foreach ($group as $item) {
                    $key = $item['account_id'] . '-' . $item['type'];
                    if (isset($merged[$key])) {
                        $merged[$key]['amount'] += $item['amount'];
                    } else {
                        $merged[$key] = $item;
                    }
                $allAccounts[] = $item;
                }
            }
            $accountsForjournalEntry = array_values($merged);
            DB::beginTransaction();
            $journalData = [
                'subject_id' => $expenseId,
                'contact_id' => $vendorId,
                'module_type' => 'expense',
                'transaction_type' => 'Expense',
                'organization_id' => $organizationId,
                'created_by' => $createdBy,
                'time_zone' => $time_zone,
                'added_by' => 'system'
            ];
            $journal = Journal::store($journalData);
            if($journal){
                // storing journal entries
                $journalEntryData = [
                    'accounts' => $accountsForjournalEntry,
                    'contact_id' => $vendorId,
                    'module_type' => 'expense',
                    'transaction_type' => 'Expense',
                    'journal_id' => $journal['journal']->id,
                    'organization_id' => $organizationId,
                    'transaction_date' => $journal['journal']->transaction_date,
                    'created_by' => $createdBy,
                ];
                $journalDetailData = [
                    'accounts' => $allAccounts,
                    'contact_id' => $vendorId,
                    'module_type' => 'expense',
                    'transaction_type' => 'Expense',
                    'journal_id' => $journal['journal']->id,
                    'organization_id' => $organizationId,
                    'transaction_date' => $journal['journal']->transaction_date,
                    'created_by' => $createdBy,
                ];
                $journalEntries = JournalEntries::store($journalEntryData);
                $journalDetails = JournalDetails::store($journalDetailData, 'expense', $expenseId);
                DB::commit();
                return ['status' => true, 'message' => 'Journal created successfully'];
            }else{
                return ['status' => false, 'message' => 'something went wrong'];
            }
        }
    }

    function getPaymentAccount($organization_id , $accountId,$total){
        $creditAccount = [];
        $account = Account::where('id',$accountId)->where('organization_id',$organization_id)->first();

        $creditAccount[$account->id]['account_id'] = $account->id;
        $creditAccount[$account->id]['title'] = $account->title;
        $creditAccount[$account->id]['amount'] = $total;
        $creditAccount[$account->id]['type'] = 'credit';
        return $creditAccount;
    }

    function getExpenseAccount($organization_id , $accountId,$total){
        $debitAccount = [];
        $account = Account::where('id',$accountId)->where('organization_id',$organization_id)->first();

        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $total;
        $debitAccount[$account->id]['type'] = 'debit';
        return $debitAccount;
    }

    function expenseUpdateJournal($expenseId, $organizationId, $expense,$expenseDetails, $customerId, $createdBy, $action , $vendorId, $time_zone){
        DB::beginTransaction();
        $this->expenseDeletejournal($expenseId,'expense',$organizationId);
        $journalDetails = $this->expenseStoreJournal($expenseId, $organizationId, $expense,$expenseDetails, $customerId, $createdBy, $action , $vendorId, $time_zone);
        DB::commit();
        return $journalDetails;
    }

    function  expenseDeletejournal($expenseId,$moduleType,$organizationId){
        Journal::deleteJournal($expenseId,$moduleType,$organizationId);
    }
}