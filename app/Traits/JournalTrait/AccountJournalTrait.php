<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use Illuminate\Support\Facades\DB;

trait AccountJournalTrait
{
    /**
     * check journal entry
     * @param integer $accountId
     * @param integer $organizationId
     * @param integer $openingBalance
     * @param string $time_zone
     * @param string $account
     * @param string $accountCategory
     *
     * @return array
     */
    function AccountStoreJournal($accountId, $organizationId,$openingBalance, $time_zone,$account,$accountCategory, $action)
    {
        $debitCreditAccounts = null;
        $transactionType = null;
        $userId = request()->get('_current_user')->id;
        if($action == 'store'){
            $debitCreditAccounts = $this->getAccountDebitCreditAccount($openingBalance,$organizationId,$account,$accountCategory);
            $transactionType = 'Opening Balance';
        }

        if($action == 'inactive'){
            $debitCreditAccounts = $this->AccountInactiveJournal($openingBalance,$organizationId,$account,$accountCategory);
            $transactionType = 'Adjustment (make inactive)';
        }

        if($action == 'active'){
            $debitCreditAccounts = $this->AccountActiveJournal($openingBalance,$organizationId,$account,$accountCategory);
            $transactionType = 'Adjustment (make active)';
        }
        // storing journal
        if($debitCreditAccounts){
        DB::beginTransaction();
            $journalData = [
                'subject_id' => $accountId,
                'contact_id' => null,
                'module_type' => 'account',
                'transaction_type' => $transactionType,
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
                    'contact_id' => null,
                    'journal_id' => $journal['journal']->id,
                    'module_type' => 'account',
                    'transaction_type' => $transactionType,
                    'organization_id' => $organizationId,
                    'transaction_date' => $journal['journal']->transaction_date,
                    'created_by' => $userId,
                ];
                $journalEntries = JournalEntries::store($journalEntryData);
                $journalDetails = JournalDetails::store($journalEntryData, 'account', $accountId);
                DB::commit();
                return ['status' => true, 'message' => 'Journal created successfully'];
            }else{
                return ['status' => false, 'message' => 'something went wrong'];
            }
        }
        return ['status' => true, 'message' => 'balance is zero'];

    }

    function findAccountJournalAccounts($organizationId,$slug)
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

    function getAccountDebitCreditAccount($balance,$organizationId,$account,$accountCategory)
    {
        $creditAccount = [];
        $debitAccount = [];
        //if selected category is Debit
        if ($accountCategory->debit == 1) {
            //if balance is positive
            if ($balance > 0.0) {
                //opening balance equity account is credit
                $credit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($credit) {
                    $creditAccount[$credit->id]['account_id'] = $credit->id;
                    $creditAccount[$credit->id]['title'] = $credit->title;
                    $creditAccount[$credit->id]['amount'] = abs($balance);
                    $creditAccount[$credit->id]['description'] = 'Account opening balance';
                    $creditAccount[$credit->id]['type'] = 'credit';
                }
                //Newly Created account is Debit
                $debitAccount[$account->id]['account_id'] = $account->id;
                $debitAccount[$account->id]['title'] = $account->title;
                $debitAccount[$account->id]['amount'] = abs($balance);
                $debitAccount[$account->id]['type'] = 'debit';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
            //if balance is Negative
            if ($balance < 0.0) {
                //Newly Created account is Credit
                $creditAccount[$account->id]['account_id'] = $account->id;
                $creditAccount[$account->id]['title'] = $account->title;
                $creditAccount[$account->id]['amount'] = abs($balance);
                $creditAccount[$account->id]['type'] = 'credit';
                //opening balance equity account is Debit
                $debit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($debit) {
                    $debitAccount[$debit->id]['account_id'] = $debit->id;
                    $debitAccount[$debit->id]['title'] = $debit->title;
                    $debitAccount[$debit->id]['amount'] = abs($balance);
                    $debitAccount[$debit->id]['description'] = 'Account opening balance';
                    $debitAccount[$debit->id]['type'] = 'debit';
                }

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
        }
        //if selected category is not debit
        if ($accountCategory->debit == 0){
            //if balance is positive
            if ($balance > 0.0) {
                //Newly Created account is Credit
                $creditAccount[$account->id]['account_id'] = $account->id;
                $creditAccount[$account->id]['title'] = $account->title;
                $creditAccount[$account->id]['amount'] = abs($balance);
                $creditAccount[$account->id]['type'] = 'credit';
                //opening balance equity account is Debit
                $debit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($debit) {
                    $debitAccount[$debit->id]['account_id'] = $debit->id;
                    $debitAccount[$debit->id]['title'] = $debit->title;
                    $debitAccount[$debit->id]['amount'] = abs($balance);
                    $debitAccount[$debit->id]['description'] = 'Account opening balance';
                    $debitAccount[$debit->id]['type'] = 'debit';
                }

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
            //if balance is negative
            if ($balance < 0.0) {
                //opening balance equity account is Credit
                $credit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($credit) {
                    $creditAccount[$credit->id]['account_id'] = $credit->id;
                    $creditAccount[$credit->id]['title'] = $credit->title;
                    $creditAccount[$credit->id]['amount'] = abs($balance);
                    $creditAccount[$credit->id]['description'] = 'Account opening balance';
                    $creditAccount[$credit->id]['type'] = 'credit';
                }
                //Newly Created account is Credit
                $debitAccount[$account->id]['account_id'] = $account->id;
                $debitAccount[$account->id]['title'] = $account->title;
                $debitAccount[$account->id]['amount'] = abs($balance);
                $debitAccount[$account->id]['type'] = 'debit';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
        }
    }

    function AccountUpdateJournal($accountId, $organizationId,$openingBalance,$contactType,$time_zone, $action){
        DB::beginTransaction();
        $this->AccountDeletejournal($accountId,'account',$organizationId);
        DB::commit();
        if($openingBalance !== 0.0 && $openingBalance !== null){
            DB::beginTransaction();
            $storeJournal = $this->AccountStoreJournal($accountId, $organizationId,$openingBalance,$contactType,$time_zone, $action);
            DB::commit();
            return $storeJournal;
        }
    }
    function  AccountDeletejournal($accountId,$moduleType,$organizationId){
        Journal::deleteAccountJournal($accountId,$moduleType,$organizationId);
    }

    function AccountInactiveJournal($balance,$organizationId,$account,$accountCategory)
    {
        $creditAccount = [];
        $debitAccount = [];
        //if selected category is Debit
        if ($accountCategory->debit == 1) {
            //if balance is positive
            if ($balance > 0.0) {
                //opening balance equity account is credit
                $debit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($debit) {
                    $debitAccount[$debit->id]['account_id'] = $debit->id;
                    $debitAccount[$debit->id]['title'] = $debit->title;
                    $debitAccount[$debit->id]['amount'] = abs($balance);
                    $debitAccount[$debit->id]['description'] = 'Account opening balance';
                    $debitAccount[$debit->id]['type'] = 'debit';
                }
                //Newly Created account is Credit
                $creditAccount[$account->id]['account_id'] = $account->id;
                $creditAccount[$account->id]['title'] = $account->title;
                $creditAccount[$account->id]['amount'] = abs($balance);
                $creditAccount[$account->id]['type'] = 'credit';
                $creditAccount[$account->id]['account_type'] = 'Adjustment (make inactive)';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
            //if balance is Negative
            if ($balance < 0.0) {
                $credit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($credit) {
                    $creditAccount[$credit->id]['account_id'] = $credit->id;
                    $creditAccount[$credit->id]['title'] = $credit->title;
                    $creditAccount[$credit->id]['amount'] = abs($balance);
                    $creditAccount[$credit->id]['description'] = 'Account opening balance';
                    $creditAccount[$credit->id]['type'] = 'credit';
                }
                //Newly Created account is Debit
                $debitAccount[$account->id]['account_id'] = $account->id;
                $debitAccount[$account->id]['title'] = $account->title;
                $debitAccount[$account->id]['amount'] = abs($balance);
                $debitAccount[$account->id]['type'] = 'debit';
                $debitAccount[$account->id]['account_type'] = 'Adjustment (make inactive)';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
        }
        //if selected category is not debit
        if ($accountCategory->debit == 0){
            //if balance is positive
            if ($balance > 0.0) {
                //opening balance equity account is Credit
                $credit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($credit) {
                    $creditAccount[$credit->id]['account_id'] = $credit->id;
                    $creditAccount[$credit->id]['title'] = $credit->title;
                    $creditAccount[$credit->id]['amount'] = abs($balance);
                    $creditAccount[$credit->id]['description'] = 'Account opening balance';
                    $creditAccount[$credit->id]['type'] = 'credit';
                }
                //Newly Created account is Credit
                $debitAccount[$account->id]['account_id'] = $account->id;
                $debitAccount[$account->id]['title'] = $account->title;
                $debitAccount[$account->id]['amount'] = abs($balance);
                $debitAccount[$account->id]['type'] = 'debit';
                $debitAccount[$account->id]['account_type'] = 'Adjustment (make inactive)';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
                
            }
            //if balance is negative
            if ($balance < 0.0) {
                //Newly Created account is Credit
                $creditAccount[$account->id]['account_id'] = $account->id;
                $creditAccount[$account->id]['title'] = $account->title;
                $creditAccount[$account->id]['amount'] = abs($balance);
                $creditAccount[$account->id]['type'] = 'credit';
                $creditAccount[$account->id]['account_type'] = 'Adjustment (make inactive)';
                //opening balance equity account is Debit
                $debit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($debit) {
                    $debitAccount[$debit->id]['account_id'] = $debit->id;
                    $debitAccount[$debit->id]['title'] = $debit->title;
                    $debitAccount[$debit->id]['amount'] = abs($balance);
                    $debitAccount[$debit->id]['description'] = 'Account opening balance';
                    $debitAccount[$debit->id]['type'] = 'debit';
                }

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
        }


    }

    function AccountActiveJournal($balance,$organizationId,$account,$accountCategory)
    {
        $creditAccount = [];
        $debitAccount = [];
        //if selected category is Debit
        if ($accountCategory->debit == 1) {
            //if balance is positive
            if ($balance > 0.0) {
                //opening balance equity account is credit
                $credit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($credit) {
                    $creditAccount[$credit->id]['account_id'] = $credit->id;
                    $creditAccount[$credit->id]['title'] = $credit->title;
                    $creditAccount[$credit->id]['amount'] = abs($balance);
                    $creditAccount[$credit->id]['description'] = 'Account opening balance';
                    $creditAccount[$credit->id]['type'] = 'credit';
                }
                //Newly Created account is Debit
                $debitAccount[$account->id]['account_id'] = $account->id;
                $debitAccount[$account->id]['title'] = $account->title;
                $debitAccount[$account->id]['amount'] = abs($balance);
                $debitAccount[$account->id]['type'] = 'debit';
                $debitAccount[$account->id]['account_type'] = 'Adjustment (make active)';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
            //if balance is Negative
            if ($balance < 0.0) {
                $debit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($debit) {
                    $debitAccount[$debit->id]['account_id'] = $debit->id;
                    $debitAccount[$debit->id]['title'] = $debit->title;
                    $debitAccount[$debit->id]['amount'] = abs($balance);
                    $debitAccount[$debit->id]['description'] = 'Account opening balance';
                    $debitAccount[$debit->id]['type'] = 'debit';
                }
                //Newly Created account is Credit
                $creditAccount[$account->id]['account_id'] = $account->id;
                $creditAccount[$account->id]['title'] = $account->title;
                $creditAccount[$account->id]['amount'] = abs($balance);
                $creditAccount[$account->id]['type'] = 'credit';
                $creditAccount[$account->id]['account_type'] = 'Adjustment (make active)';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
        }
        //if selected category is not debit
        if ($accountCategory->debit == 0){
            //if balance is positive
            if ($balance > 0.0) {
                 //Newly Created account is Credit
                 $creditAccount[$account->id]['account_id'] = $account->id;
                 $creditAccount[$account->id]['title'] = $account->title;
                 $creditAccount[$account->id]['amount'] = abs($balance);
                 $creditAccount[$account->id]['type'] = 'credit';
                 $creditAccount[$account->id]['account_type'] = 'Adjustment (make active)';
                 //opening balance equity account is Debit
                 $debit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                 if ($debit) {
                     $debitAccount[$debit->id]['account_id'] = $debit->id;
                     $debitAccount[$debit->id]['title'] = $debit->title;
                     $debitAccount[$debit->id]['amount'] = abs($balance);
                     $debitAccount[$debit->id]['description'] = 'Account opening balance';
                     $debitAccount[$debit->id]['type'] = 'debit';
                 }
 
                 $account_details = array_merge($debitAccount, $creditAccount);
                 return $account_details;
                
            }
            //if balance is negative
            if ($balance < 0.0) {
                //opening balance equity account is Credit
                $credit = $this->findAccountJournalAccounts($organizationId, config('constants.typesOfMappingAccountSlugsForAccounts')[0]);
                if ($credit) {
                    $creditAccount[$credit->id]['account_id'] = $credit->id;
                    $creditAccount[$credit->id]['title'] = $credit->title;
                    $creditAccount[$credit->id]['amount'] = abs($balance);
                    $creditAccount[$credit->id]['description'] = 'Account opening balance';
                    $creditAccount[$credit->id]['type'] = 'credit';
                }
                //Newly Created account is Credit
                $debitAccount[$account->id]['account_id'] = $account->id;
                $debitAccount[$account->id]['title'] = $account->title;
                $debitAccount[$account->id]['amount'] = abs($balance);
                $debitAccount[$account->id]['type'] = 'debit';
                $debitAccount[$account->id]['account_type'] = 'Adjustment (make active)';

                $account_details = array_merge($debitAccount, $creditAccount);
                return $account_details;
            }
        }


    }
}