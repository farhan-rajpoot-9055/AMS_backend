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

trait BillJournalTrait
{
    /**
     * check journal entry
     * @param integer $billId
     * @param integer $organizationId
     * @param object $bill_details
     * @param object $bill_items
     * @param integer $supplierId
     * @param integer $createdBy
     * @param string $time_zone
     *
     * @return array
     */
    function BillStoreJournal($billId, $organizationId, $bill_details, $bill_items, $supplierId, $createdBy, $time_zone)
    {
        $getItemAccountsForDebit = $this->getItemAccounts($bill_items, $organizationId);
        //dump($getItemAccountsForDebit);
        $getCreditAccountForAccountPayable = $this->getPayableAccount($organizationId, $bill_details);
        $account_details = array_merge($getItemAccountsForDebit, $getCreditAccountForAccountPayable);
        if ($bill_details->adjustment != 0) {
            $adjAccount = $this->getAdjustmentAccount($organizationId, $bill_details->adjustment);
            $account_details = array_merge($adjAccount, $account_details);
        }
        if ($bill_details->discount_transaction_level != 0 && $bill_details->discount_transaction_level != null) {
            if ($bill_details->discount_type && $bill_details->discount_type == 'percent') {
                $sum = 0;
                foreach ($bill_items as $bill_item) {
                    $sum = $sum + ($bill_item->quantity * $bill_item->rate);
                }
                $amount = ($bill_details->discount_transaction_level * $sum) / 100;
            }else{
                $amount = $bill_details->discount_transaction_level ;
            }
            $discountAccount = $this->getDiscountAccount($organizationId, $amount);
            $account_details = array_merge($discountAccount, $account_details);
        }
        $taxAmount = $this->getItemTaxAmount($bill_items);
        if($taxAmount > 0){
            $taxAccount = $this->getTaxAccount($taxAmount, $organizationId);
            $account_details = array_merge($taxAccount, $account_details);
        }
        // for journal details record
        if(isset($taxAccount)){
            $tAccount = $taxAccount;
        }else{
            $tAccount = $tAccount ?? [];
        }
        if(isset($discountAccount)){
            $disAccount = $discountAccount;
        }else{
            $disAccount = $disAccount ?? [];
        }
        if(isset($getCreditAccountForAccountPayable)){
            $payAccount = $getCreditAccountForAccountPayable;
        }else{
            $payAccount = $payAccount ?? [];
        }
        if(isset($adjAccount)){
            $misleniousAccount = $adjAccount;
        }else{
            $misleniousAccount = $misleniousAccount ?? [];
        }
        // dd($disAccount, $payAccount, $misleniousAccount);
        if($disAccount != null || $payAccount != null || $misleniousAccount != null){
            $other_accounts = array_merge($disAccount, $payAccount, $misleniousAccount);
        }else{
            $other_accounts = $other_accounts ?? [];
        }
        // dd($bill_items);
        DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $billId,
            'contact_id' => $bill_details->vendor_id,
            'module_type' => 'bills',
            'transaction_type' => 'Bill',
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
                'contact_id' => $bill_details->vendor_id,
                'module_type' => 'bills',
                'transaction_type' => 'Bill',
                'journal_id' => $journal['journal']->id,
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $createdBy,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);

            $journalDetails = JournalDetails::storeBill($other_accounts, $createdBy, $billId, $organizationId, $bill_details, $tAccount, $account_details, $journalEntries, $journal, $bill_items);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }

    public function getItemAccounts($bill_items, $organizationId){
        $account = null;
        $accounts = [];
        $accountIds = [];
        foreach ($bill_items as $bill_item) {
            $account = Account::where(['id'=>$bill_item->account_id,'organization_id' => $organizationId])->first();

            if($account){
                if(!in_array($account->id,$accountIds)){
                    $accountIds[] = $account->id;
                    $accounts[$account->id]['account_id'] = $account->id;
                    $accounts[$account->id]['title'] = $account->title;
                    $accounts[$account->id]['amount'] = $bill_item->quantity * $bill_item->rate;
                    $accounts[$account->id]['type'] = 'debit';
                }else{
                    $accounts[$account->id]['amount'] = $accounts[$account->id]['amount'] + ($bill_item->quantity * $bill_item->rate);
                }
            }
        }
        return $accounts;
    }

    public function getPayableAccount($organizationId, $billDetails){
        $creditAccount = [];
        $account = $this->findBillJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForBills')[0]);

        $creditAccount[$account->id]['account_id'] = $account->id;
        $creditAccount[$account->id]['title'] = $account->title;
        $creditAccount[$account->id]['amount'] = $billDetails->total;
        $creditAccount[$account->id]['type'] = 'credit';
        return $creditAccount;
    }

    public function getAdjustmentAccount($organizationId, $adjustment){
        $creditAccount = [];
        $account = $this->findBillJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForBills')[1]);
        if($account){
            $creditAccount[$account->id]['account_id'] = $account->id;
            $creditAccount[$account->id]['title'] = $account->title;
            $creditAccount[$account->id]['amount'] = $adjustment;
            $creditAccount[$account->id]['type'] = ($adjustment > 0) ? 'debit' : 'credit';
        }
        return $creditAccount;
    }

    public function getDiscountAccount($organizationId, $discount){
        $creditAccount = [];
        $account = $this->findBillJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForBills')[2]);
        if($account){
            $creditAccount[$account->id]['account_id'] = $account->id;
            $creditAccount[$account->id]['title'] = $account->title;
            $creditAccount[$account->id]['amount'] = $discount;
            $creditAccount[$account->id]['type'] =  'credit';
        }
        return $creditAccount;
    }

    public function getItemTaxAmount($bill_items){
        $taxAmounts = [];
        foreach ($bill_items as $bill_item) {
            if ($bill_item->tax_id) {
                $taxAmount = (($bill_item->tax_rate / 100) * $bill_item->rate) * $bill_item->quantity;
                $taxAmounts[] = $taxAmount;
            }
        }
        $totalTaxAmount = array_sum($taxAmounts);
        return $totalTaxAmount;
    }

    public function getTaxAccount($taxAmount, $organizationId){
        $accounts = [];
        $account = $this->findBillJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForBills')[3]);
        if($account){
            $accounts[$account->id]['account_id'] = $account->id;
            $accounts[$account->id]['title'] = $account->title;
            $accounts[$account->id]['amount'] = $taxAmount;
            $accounts[$account->id]['type'] = 'debit';
        }
        return $accounts;
    }


    function findBillJournalAccounts($organizationId,$slug){
        $mappingTypes = TypeForAccountMapping::where('slug', $slug)->first();
        $organizationAccountPivot = OrganizationAccountsMappingPivot::where('mapping_account_id', $mappingTypes->id)
            ->where('organization_id', $organizationId)->first();
        if($organizationAccountPivot){
            $account = Account::where('is_active',1)->where('organization_id',$organizationId)->where('id',$organizationAccountPivot->account_id)->first();
            return $account;
        }else{
            $accounts = Account::where('is_active',1)->where('organization_id',$organizationId);
            if($mappingTypes->drop_building_category_id){
                $accounts = $accounts->where('account_category_id',$mappingTypes->drop_building_category_id);
            }
            if($mappingTypes->drop_building_type_id){
                $accounts = $accounts->where('account_type_id',$mappingTypes->drop_building_type_id);
            }
            if($mappingTypes->drop_building_subtype_id){
                $accounts = $accounts->where('account_subtype_id',$mappingTypes->drop_building_subtype_id);
            }
            $account = $accounts->first();
            return $account;
        }
    }

    function BillUpdateJournal($billId, $organizationId, $bill_details, $bill_items, $supplierId, $createdBy, $time_zone){
        DB::beginTransaction();
        $this->BillDeletejournal($billId,'bills',$organizationId);
        $journalDetails = $this->BillStoreJournal($billId, $organizationId, $bill_details, $bill_items, $supplierId, $createdBy, $time_zone);
        DB::commit();
        return $journalDetails;
    }

    function  BillDeletejournal($billId,$moduleType,$organizationId){
        Journal::deleteJournal($billId,$moduleType,$organizationId);
    }
}