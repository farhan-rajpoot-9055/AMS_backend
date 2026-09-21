<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use Illuminate\Support\Facades\DB;

trait ItemJournalTrait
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
    function ItemStoreJournal($itemId, $organizationId,$openingBalance,$contactId, $time_zone, $data)
    {
        if($openingBalance !== 0.0 && $openingBalance !== null){
        $debitCreditAccounts = null;
        $userId = request()->get('_current_user')->id;
        $debitCreditAccounts = $this->getItemDebitCreditAccount($openingBalance,$organizationId, $data['inventory_account_id']);
        DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $itemId,
            'contact_id' => $contactId,
            'module_type' => 'item',
            'transaction_type' => 'Opening Balance',
            'organization_id' => $organizationId,
            'created_by' => $userId,
            'time_zone' => $time_zone,
            'added_by' => 'system'
        ];
        $journal = Journal::store($journalData);
        if($journal){
        // storing journal entries
        $journalId = $journal['journal']->id;
            $journalEntryData = [
                'accounts' => $debitCreditAccounts,
                'contact_id' => $contactId,
                'journal_id' => $journal['journal']->id,
                'organization_id' => $organizationId,
                'module_type' => 'item',
                'transaction_type' => 'Opening Balance',
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $userId,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $journalDetailsData = [
                'accounts' => $debitCreditAccounts,
                'module_type' => 'item',
                'contact_id' => $contactId,
                'journal_id' => $journalId,
                'organization_id' => $organizationId,
                'transaction_type' => 'Opening Balance',
                'item_id' => $itemId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $userId,
            ];
            $JournalDetails = JournalDetails::store($journalDetailsData, 'item', $itemId);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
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

    function getItemDebitCreditAccount($balance,$organizationId, $itemInventoryAccountId){
        $creditAccount = [];
        $debitAccount = [];
        //if balance is positive
        if($balance > 0.0){
            if($itemInventoryAccountId){
                $debitAccount[$itemInventoryAccountId]['account_id'] = $itemInventoryAccountId;
                $debitAccount[$itemInventoryAccountId]['title'] = FindAccountTitleByAccountId($itemInventoryAccountId);
                $debitAccount[$itemInventoryAccountId]['amount'] = abs($balance);
                $debitAccount[$itemInventoryAccountId]['type'] = 'debit';
            }

            $credit = $this->findContactJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForItems')[0]);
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

    function ItemUpdateJournal($itemId, $organizationId,$openingBalance,$contactId,$time_zone, $data){
        DB::beginTransaction();
        $this->ItemDeletejournal($itemId,'item',$organizationId);
        DB::commit();
        if($openingBalance !== 0.0 && $openingBalance !== null){
            DB::beginTransaction();
        $storeJournal = $this->ItemStoreJournal($itemId, $organizationId,$openingBalance,$contactId,$time_zone, $data);
        DB::commit();
        return $storeJournal;
        }
    }
    function  ItemDeletejournal($itemId,$moduleType,$organizationId){
        Journal::deleteJournal($itemId,$moduleType,$organizationId);
    }

}