<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use Illuminate\Support\Facades\DB;

trait ContactJournalTrait
{
    /**
     * check journal entry
     * @param integer $contactId
     * @param integer $organizationId
     * @param integer $openingBalance
     * @param string $contactType
     * @param string $time_zone
     *
     * @return array
     */
    function ContactStoreJournal($contactId, $organizationId,$openingBalance,$contactType, $time_zone)
    {
        $debitCreditAccounts = null;
        $userId = request()->get('_current_user')->id;
        //check contact type if contact type is customer
        if($contactType == 'customer'){
            $debitCreditAccounts = $this->getCustomerDebitCreditAccount($openingBalance,$organizationId);
        }
        //if contact type is supplier
        if($contactType == 'supplier'){
            $debitCreditAccounts  = $this->getSupplierDebitCreditAccount($openingBalance,$organizationId);
        }
        DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $contactId,
            'contact_id' => $contactId,
            'module_type' => 'contact',
            'transaction_type' => 'Opening Balance',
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
                'contact_id' => $contactId,
                'module_type' => 'contact',
                'transaction_type' => 'Opening Balance',
                'journal_id' => $journal['journal']->id,
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $userId,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $JournalDetails = JournalDetails::store($journalEntryData, 'contact', $contactId);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }


    }

    function findContactJournalAccounts($organizationId,$slug)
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

    function getCustomerDebitCreditAccount($balance,$organizationId){
        $creditAccount = [];
        $debitAccount = [];
        //if balance is positive
        if($balance > 0){
            //Debit in Account receivable account and Credit in opening balance equity
            $debit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[1]);
            if($debit){
                $debitAccount[$debit->id]['account_id'] = $debit->id;
                $debitAccount[$debit->id]['title'] = $debit->title;
                $debitAccount[$debit->id]['amount'] = abs($balance);
                $debitAccount[$debit->id]['type'] = 'debit';
            }

            $credit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[0]);
            if($credit){
                $creditAccount[$credit->id]['account_id'] = $credit->id;
                $creditAccount[$credit->id]['title'] = $credit->title;
                $creditAccount[$credit->id]['amount'] = abs($balance);
                $creditAccount[$credit->id]['type'] = 'credit';
            }

            $account_details = array_merge($debitAccount,$creditAccount);
            return $account_details;
        }
        //if balance is negative
        if($balance < 0){
            //Credit in Account receivable account and Debit in opening balance equity
            $debit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[0]);
            if($debit){
                $debitAccount[$debit->id]['account_id'] = $debit->id;
                $debitAccount[$debit->id]['title'] = $debit->title;
                $debitAccount[$debit->id]['amount'] = abs($balance);
                $debitAccount[$debit->id]['type'] = 'debit';
            }
            $credit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[1]);
            if($credit){
                $creditAccount[$credit->id]['account_id'] = $credit->id;
                $creditAccount[$credit->id]['title'] = $credit->title;
                $creditAccount[$credit->id]['amount'] = abs($balance);
                $creditAccount[$credit->id]['type'] = 'credit';
            }
            $account_details = array_merge($debitAccount,$creditAccount);
            return $account_details;
        }


    }
    function getSupplierDebitCreditAccount($balance,$organizationId){
        $creditAccount = [];
        $debitAccount = [];
        //if balance is positive
        if($balance > 0){
            //Credit in Account payable account and Debit in opening balance equity
            $debit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[0]);
            if($debit){
                $debitAccount[$debit->id]['account_id'] = $debit->id;
                $debitAccount[$debit->id]['title'] = $debit->title;
                $debitAccount[$debit->id]['amount'] = abs($balance);
                $debitAccount[$debit->id]['type'] = 'debit';
            }
            $credit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[2]);
            if($credit){
                $creditAccount[$credit->id]['account_id'] = $credit->id;
                $creditAccount[$credit->id]['title'] = $credit->title;
                $creditAccount[$credit->id]['amount'] = abs($balance);
                $creditAccount[$credit->id]['type'] = 'credit';
            }
            $account_details = array_merge($debitAccount,$creditAccount);
            return $account_details;
        }
        //if balance is negative
        if($balance < 0){
            //Debit in Account payable account and Credit in opening balance equity
            $debit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[2]);
            if($debit){
                $debitAccount[$debit->id]['account_id'] = $debit->id;
                $debitAccount[$debit->id]['title'] = $debit->title;
                $debitAccount[$debit->id]['amount'] = abs($balance);
                $debitAccount[$debit->id]['type'] = 'debit';
            }
            $credit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForContacts')[0]);
            if($credit){
                $creditAccount[$credit->id]['account_id'] = $credit->id;
                $creditAccount[$credit->id]['title'] = $credit->title;
                $creditAccount[$credit->id]['amount'] = abs($balance);
                $creditAccount[$credit->id]['type'] = 'credit';
            }
            $account_details = array_merge($debitAccount,$creditAccount);
            return $account_details;
        }
    }

    function ContactUpdateJournal($contactId, $organizationId,$openingBalance,$contactType,$time_zone){
        DB::beginTransaction();
        $this->ContactDeletejournal($contactId,'contact',$organizationId);
        DB::commit();
        if($openingBalance !== 0.0 && $openingBalance !== null){
            DB::beginTransaction();
        $storeJournal = $this->ContactStoreJournal($contactId, $organizationId,$openingBalance,$contactType,$time_zone);
        DB::commit();
        return $storeJournal;
        }
    }
    function  ContactDeletejournal($contactId,$moduleType,$organizationId){
        Journal::deleteJournal($contactId,$moduleType,$organizationId);
    }

}