<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use Illuminate\Support\Facades\DB;

trait BillPaymentsJournalTrait
{
    /**
     * check journal entry
     * @param integer $vendorId
     * @param integer $organizationId
     * @param integer $amount
     * @param string $billPaymentId
     * @param string $userId
     * @param string $time_zone
     *
     * @return array
     */
    function BillPaymentsStoreJournal($vendorId, $organizationId, $amount , $billPaymentId, $userId, $time_zone)
    {
        $debitCreditAccounts = null;
            $debitCreditAccounts = $this->getBillPaymentsDebitCreditAccount($amount,$organizationId);
            DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $billPaymentId,
            'contact_id' => $vendorId,
            'module_type' => 'bill-payment',
            'transaction_type' => 'Bill payment',
            'organization_id' => $organizationId,
            'created_by' => $userId,
            'time_zone' => $time_zone,
            'added_by' => 'system'
        ];
        $journal = Journal::store($journalData);
        if($journal){
            // storing journal entries
            $journalEntryData = [
                'accounts' => $debitCreditAccounts,
                'contact_id' => $vendorId,
                'module_type' => 'bill-payment',
                'transaction_type' => 'Bill payment',
                'journal_id' => $journal['journal']->id,
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $userId,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $journalDetails = JournalDetails::store($journalEntryData, 'bill-payment', $billPaymentId);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }


    }

    function findBillPaymentsJournalAccounts($organizationId,$slug)
    {
        $mappingTypes = TypeForAccountMapping::where('slug', $slug)->first();
        $organizationAccountPivot = OrganizationAccountsMappingPivot::where('mapping_account_id', $mappingTypes->id)
            ->where('organization_id', $organizationId)->first();
        if ($organizationAccountPivot) {
            $account = Account::where('is_active', 1)->where('organization_id', $organizationId)->where('id', $organizationAccountPivot->account_id)->first();
            return $account;
        } else {
            $accounts = Account::where('is_active', 1)->where('organization_id', $organizationId);
            if ($mappingTypes->drop_building_category_id) {
                $accounts = $accounts->where('account_category_id', $mappingTypes->drop_building_category_id);
            }
            if ($mappingTypes->drop_building_type_id) {
                $accounts = $accounts->where('account_type_id', $mappingTypes->drop_building_type_id);
            }
            if ($mappingTypes->drop_building_subtype_id) {
                $accounts = $accounts->where('account_subtype_id', $mappingTypes->drop_building_subtype_id);
            }
            $account = $accounts->first();
            return $account;
        }
    }

    function getBillPaymentsDebitCreditAccount($amount,$organizationId){
        $creditAccount = [];
        $debitAccount = [];
        //Debit in Account receivable account and Credit in opening balance equity
        $debit = $this->findBillPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForBillPayments')[0]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = $amount;
            $debitAccount[$debit->id]['type'] = 'debit';
        }

        $credit = $this->findBillPaymentsJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForBillPayments')[1]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = $amount;
            $creditAccount[$credit->id]['type'] = 'credit';
        }

        $account_details = array_merge($debitAccount,$creditAccount);
        return $account_details;
    }

    function  BillPaymentDeleteJournal($billPaymentId,$moduleType,$organizationId){
        Journal::deleteJournal($billPaymentId,$moduleType,$organizationId);
    }
}