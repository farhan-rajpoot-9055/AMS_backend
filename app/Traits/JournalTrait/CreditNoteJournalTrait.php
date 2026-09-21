<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\AdminAccount;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Bill\BillItemDetail;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use App\Models\SalesReturn\CreditNotes;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;

trait CreditNoteJournalTrait
{
    /**
     * check journal entry
     * @param integer $CNId
     * @param integer $organizationId
     * @param object $CN_details
     * @param object $CN_items
     * @param integer $customerId
     * @param integer $createdBy
     * @param string $time_zone
     *
     * @return array
     */
    function CNStoreJournal($CNId, $organizationId, $CN_details, $CN_items, $customerId, $createdBy, $time_zone,$totalIssueAbleCredits)
    {
        $itemAccountForJournalEntry = null;
        $itemAccountForJournalDetails = null;
        $itemDiscountAccount = [];
        $account_details=[];
        $itemDiscountAmount = $this->getCNItemDiscountAmount($CN_items,$organizationId);
        if($itemDiscountAmount > 0){
            $itemDiscountAccount = $this->getCNItemDiscountAccount($itemDiscountAmount, $organizationId);
        }
        $taxAmount = $this->getCNItemTaxAmount($CN_items,$organizationId);
        if($taxAmount > 0){
            $taxAccount = $this->getCNTaxAccount($taxAmount, $organizationId);
            $account_details = array_merge($itemDiscountAccount,$taxAccount);
        }
        if(count($CN_items) > 0){
            $getItemsTotal = $this->getCNItemsTotal($CN_items, $organizationId,$totalIssueAbleCredits);
            //get Receive accounts
            $getCreditAccountForSalesReturnPayable = $this->getCNSalesReturnPayableAccount($organizationId, $getItemsTotal, $CN_details,$CN_items,$itemDiscountAmount,$taxAmount);
            $account_details = array_merge($account_details, $getCreditAccountForSalesReturnPayable);
            //get item sales account
            $getItemAccounts = $this->getCNItemAccounts($CN_items, $organizationId,$totalIssueAbleCredits);
            foreach ($getItemAccounts as $itemKey=>$itemAccount){
                if($itemKey == 'for_Journal_entry'){
                    $itemAccountForJournalEntry = $itemAccount;
                }else{
                    $itemAccountForJournalDetails = $itemAccount;
                }
            }
            $account_details = array_merge($account_details, $itemAccountForJournalEntry);
        }else{
            $getCNAccounts = $this->forCNAccountsWithNoItems($organizationId,$CN_details);
            foreach ($getCNAccounts as $key=>$CNAccount){
                if($key == 'for_Journal_entry'){
                    $itemAccountForJournalEntry = $CNAccount;
                }else{
                    $itemAccountForJournalDetails = $CNAccount;
                }
            }
            $account_details = array_merge($itemAccountForJournalEntry);
        }
        if(isset($itemDiscountAccount)){
            $itemDisAccount = $itemDiscountAccount;
        }else{
            $itemDisAccount = $itemDisAccount ?? [];
        }
        if(isset($taxAccount)){
            $tAccount = $taxAccount;
        }else{
            $tAccount = $tAccount ?? [];
        }
        if(isset($getCreditAccountForSalesReturnPayable)){
            $saleReturnPayableAccount = $getCreditAccountForSalesReturnPayable;
        }else{
            $saleReturnPayableAccount = $saleReturnPayableAccount ?? [];
        }
        if(isset($itemAccountForJournalDetails)){
            $itemSalesAccount = $itemAccountForJournalDetails;
        }else{
            $itemSalesAccount = $itemSalesAccount ?? [];
        }
        if($tAccount != null || $itemDisAccount != null){
            $itemize_accounts = array_merge(["tAccount" => $tAccount, "itemDisAccount" => $itemDisAccount]);
        }else{
            $itemize_accounts = $itemize_accounts ?? [];
        }
        $accountType =null;
        $accountsForJournalEntry = [];
        $accountIdsForJournalEntry = [];
        if(count($account_details) > 0){
            foreach ($account_details as $key=>$account_detail){
                if(!in_array($account_detail['account_id'], $accountIdsForJournalEntry)){
                    $accountIdsForJournalEntry[] = $account_detail['account_id'];
                    $accountToCheckAccountType = Account::where(['organization_id'=> $organizationId, 'id' => $account_detail['account_id']])
                        ->with('account_category')->first();
                    if($accountToCheckAccountType->account_category->debit == 1){
                        $accountType = 'debit';
                    }else{
                        $accountType = 'credit';
                    }
                    $accountsForJournalEntry[$account_detail['account_id']] = [
                        'account_id' => $account_detail['account_id'],
                        'title' => $account_detail['title'],
                        'amount' => $account_detail['amount'],
                        'type' => $account_detail['type'],
                        'account_type' => $accountType
                    ];
                } else {
                    $accountsForJournalEntry[$account_detail['account_id']]['amount'] += $account_detail['amount'];

                }
            }
        }
//        dd($accountsForJournalEntry);
        DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $CNId,
            'contact_id' => $CN_details->customer_id,
            'module_type' => 'credit-notes',
            'transaction_type' => 'Credit Notes',
            'organization_id' => $organizationId,
            'created_by' => $createdBy,
            'time_zone' => $time_zone,
            'added_by' => 'system'
        ];
        $journal = Journal::store($journalData);
        if($journal){
            // storing journal entries
            $journalEntryData = [
                'accounts' => $accountsForJournalEntry,
                'contact_id' => $CN_details->customer_id,
                'journal_id' => $journal['journal']->id,
                'module_type' => 'credit-notes',
                'transaction_type' => 'Credit Notes',
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $createdBy,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $journalDetails = JournalDetails::storeCN($itemAccountForJournalDetails, $tAccount, $itemDisAccount,$saleReturnPayableAccount, $createdBy, $CNId, $organizationId,$journal, $CN_items,$customerId);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }

    public function getCNItemAccounts($CN_items, $organizationId,$totalIssueAbleCredits){
        $accounts = $this->forCNInventoryItems($organizationId, $CN_items,$totalIssueAbleCredits);
        return $accounts;
    }

    public function getCNItemSalesAccounts($CN_item, $organizationId, $totalIssueAbleCredits){
        $accounts = [];
        $accountIds = [];
        $itemTotal = 0;
        $item = Item::where(['id' => $CN_item->item_id, 'organization_id' => $organizationId])->first();
        $invoiceItemDetail = InvoiceItemDetail::where('id', $CN_item->invoice_item_details_id)->first();
        if ($CN_item->adjustment > 0) {
            $itemTotal = $totalIssueAbleCredits;
        } else {
            $itemTotal = $CN_item->quantity_processed * $invoiceItemDetail->rate;
        }
        $account = Account::where(['id' => $item->sales_account_id, 'organization_id' => $organizationId])->first();
        if($account->account_category_id == null) {
            $item->sales_account_id = CheckItemPlatformAndChangeItsAccount($organizationId, $item->sales_account_id);
            $account = Account::where(['id' => $item->sales_account_id, 'organization_id' => $organizationId])->first();
        }
        if ($account) {
            if (!in_array($account->id, $accountIds)) {
                $accountIds[] = $account->id;
                $accounts[] = [
                    'account_id' => $account->id,
                    'account_type' => 'sales',
                    'title' => $account->title,
                    'amount' => $itemTotal,
                    'item_id' => $CN_item->item_id,
                    'quantity' => $CN_item->quantity_processed,
                    'type' => 'debit'
                ];
            } else {
                foreach ($accounts as &$acc) {
                    if ($acc['account_id'] == $account->id) {
                        $acc['amount'] += $itemTotal;
                    }
                }
            }
        }

        return $accounts;
    }

    public function getCNItemPurchaseAccounts($CN_item, $organizationId, $totalIssueAbleCredits){
        $accounts = [];
        $accountIds = [];
        $itemPrice = 0;
        $invRemainingQuantity = 0;
        $item = Item::where(['id' => $CN_item->item_id, 'organization_id' => $organizationId])->first();
        $purchaseAccount = Account::where(['id' => $item->purchase_account_id, 'organization_id' => $organizationId])->first();
        if($purchaseAccount->account_category_id == null) {
            $item->purchase_account_id = CheckItemPlatformAndChangeItsAccount($organizationId,$item->purchase_account_id);
            $purchaseAccount = Account::where(['id' => $item->purchase_account_id, 'organization_id' => $organizationId])->first();
        }
        $itemSale = JournalDetails::where([
            'item_id' => $item->id,
            'organization_id' => $organizationId,
            'module_type' => 'invoice',
            'subject_id' => $CN_item->invoice_id,
            'account_type' => 'inventory',
            'display_entry' => true
        ])->where('credit_note_consumed_quantity', '<', DB::raw("quantity"))
            ->first();

        if ($itemSale) {
            if ($itemSale->credit_note_consumed_quantity <= $CN_item->quantity_processed) {
                if ($invRemainingQuantity > 0) {
                    $itemPrice = $invRemainingQuantity * $itemSale->amount;
                } else {
                    $itemPrice = $CN_item->quantity_processed * $itemSale->amount;
                }
            } else {
                $invRemainingQuantity = $CN_item->processed_quantity = $itemSale->credit_note_consumed_quantity;
            }

            if ($purchaseAccount) {
                if (!in_array($purchaseAccount->id, $accountIds)) {
                    $accountIds[] = $purchaseAccount->id;
                    $accounts[] = [
                        'account_id' => $purchaseAccount->id,
                        'account_type' => 'purchase',
                        'title' => $purchaseAccount->title,
                        'amount' => abs($itemPrice),
                        'item_id' => $item->id,
                        'quantity' => $CN_item->quantity_processed,
                        'type' => 'credit'
                    ];
                } else {
                    foreach ($accounts as &$acc) {
                        if ($acc['account_id'] == $purchaseAccount->id) {
                            $acc['amount'] += $itemPrice;
                        }
                    }
                }
            }

        }

        return $accounts;
    }

    public function getCNItemInventoryAccounts($CN_item, $organizationId ){
        $accounts = [];
        $accountIds = [];
        $itemPrice = 0;
        $invRemainingQuantity = 0;

        $item = Item::where(['id' => $CN_item->item_id, 'organization_id' => $organizationId])->first();
        $inventoryAccount = Account::where(['id' => $item->inventory_account_id, 'organization_id' => $organizationId])->first();
        $itemSale = JournalDetails::where([
            'item_id' => $CN_item->item_id,
            'organization_id' => $organizationId,
            'module_type' => 'invoice',
            'subject_id' => $CN_item->invoice_id,
            'account_type' => 'inventory',
            'display_entry' => true
        ])->where('credit_note_consumed_quantity','<',DB::raw("quantity"))
            ->first();
        if ($itemSale) {
            $CNConsumedQuantity = $itemSale->credit_note_consumed_quantity + $CN_item->quantity_processed;
            if ($itemSale->credit_note_consumed_quantity <= $CN_item->quantity_processed) {
                if ($invRemainingQuantity > 0) {
                    $itemPrice = $invRemainingQuantity * $itemSale->amount;
                } else {
                    $itemPrice = $CN_item->quantity_processed * $itemSale->amount;
                }
            } else {
                $invRemainingQuantity = $CN_item->processed_quantity = $itemSale->credit_note_consumed_quantity;
            }

            if ($inventoryAccount) {
                if (!in_array($inventoryAccount->id, $accountIds)) {
                    $accountIds[] = $inventoryAccount->id;
                    $accounts[] = [
                        'account_id' => $inventoryAccount->id,
                        'account_type' => 'inventory',
                        'title' => $inventoryAccount->title,
                        'amount' => abs($itemPrice),
                        'item_id' => $item->id,
                        'quantity' => $CN_item->quantity_processed,
                        'type' => 'debit'
                    ];
                } else {
                    foreach ($accounts as &$acc) {
                        if ($acc['account_id'] == $inventoryAccount->id) {
                            $acc['amount'] += $itemPrice;
                        }
                    }
                }
            }
            JournalDetails::where([
                'item_id' => $item->id,
                'organization_id' => $organizationId,
                'module_type' => 'invoice',
                'subject_id' => $CN_item->invoice_id
            ])->update(['credit_note_consumed_quantity' => $CNConsumedQuantity]);
        }

        return $accounts;
    }

    public function getCNSalesReturnPayableAccount($organizationId, $getItemsTotal, $invoice_details,$CN_items,$itemDiscountAmount,$taxAmount){
        $debitAccount = [];
        $amount = 0;
        $account = null;
        foreach ($CN_items as $item){
            if($item->adjustment > 0) {
//                if ($item->adjustement_criteria == 'percent') {
                    $account = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[6]);
//                }
            }else{
                $account = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[6]);
            }
        }

        if($itemDiscountAmount != 0 && $itemDiscountAmount!= null ||
            $taxAmount != 0 && $taxAmount != null){

            $receivableAmount = ($getItemsTotal - $itemDiscountAmount) + $taxAmount;
        }else{
            $receivableAmount = $getItemsTotal;
        }
        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $receivableAmount;
        $debitAccount[$account->id]['type'] = 'credit';
        return $debitAccount;
    }

    public function getCNItemReceivableAccount($organizationId, $getItemsTotal, $invoice_details){
        $debitAccount = [];
        $account = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[6]);
        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $getItemsTotal;
        $debitAccount[$account->id]['type'] = 'debit';
        return $debitAccount;
    }

    public function getCNItemTaxAmount($CN_items,$organizationId){
        $taxAmounts = [];
        foreach ($CN_items as $CN_item) {
            $taxAmountFromJournalDetails = JournalDetails::where([
                'item_id' => $CN_item->item_id,
                'organization_id' => $organizationId,
                'module_type' => 'invoice',
                'subject_id' => $CN_item->invoice_id,
                'account_type' => 'tax',
                'display_entry' => true
            ])->where('credit_note_consumed_quantity', '<', DB::raw("quantity"))
                ->first();
            if($taxAmountFromJournalDetails){
                if($CN_item->adjustment > 0){
                    $taxAmounts[] = $taxAmountFromJournalDetails->amount;
                }
            }
        }
        $totalTaxAmount = array_sum($taxAmounts);
        return $totalTaxAmount;
    }

    public function getCNItemsTotal($CN_items,$organizationId,$totalIssueAbleCredits){
        $itemTotal = [];
        foreach ($CN_items as $CN_item) {
            if($CN_item->adjustment > 0){
                $itemTotal[] = $totalIssueAbleCredits;
            }else{
                $invoiceItemDetail = InvoiceItemDetail::where('id',$CN_item->invoice_item_details_id)->first();
                $itemTotal[] =  $CN_item->quantity_processed * $invoiceItemDetail->rate;
            }
        }
        $itemTotalAmount= array_sum($itemTotal);
        return $itemTotalAmount;
    }

    public function getCNItemDiscountAmount($CN_items,$organizationId){
        $discountAmounts = [];
        foreach ($CN_items as $CN_item) {
            $discountAmountFromJournalDetails = JournalDetails::where([
                'item_id' => $CN_item->item_id,
                'organization_id' => $organizationId,
                'module_type' => 'invoice',
                'subject_id' => $CN_item->invoice_id,
                'account_type' => 'item_discount',
                'display_entry' => true
            ])->where('credit_note_consumed_quantity', '<', DB::raw("quantity"))
                ->first();
            if($discountAmountFromJournalDetails){
                if($CN_item->adjustment > 0){
                    $discountAmounts[] = $discountAmountFromJournalDetails->amount;
                }
            }
        }
        $totalDiscountAmount = array_sum($discountAmounts);
        return $totalDiscountAmount;
    }

    public function getCNTaxAccount($taxAmount, $organizationId){
        $accounts = [];
        $account = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[3]);
        if($account){
            $accounts[$account->id]['account_id'] = $account->id;
            $accounts[$account->id]['account_type'] = 'tax';
            $accounts[$account->id]['title'] = $account->title;
            $accounts[$account->id]['amount'] = $taxAmount;
            $accounts[$account->id]['type'] = 'debit';
        }
        return $accounts;
    }

    public function getCNItemDiscountAccount($itemDiscountAmount, $organizationId){
        $accounts = [];
        $account = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[2]);
        if($account){
            $accounts[$account->id]['account_id'] = $account->id;
            $accounts[$account->id]['account_type'] = 'item_discount';
            $accounts[$account->id]['title'] = $account->title;
            $accounts[$account->id]['amount'] = $itemDiscountAmount;
            $accounts[$account->id]['type'] = 'credit';
        }
        return $accounts;
    }

    function findCNJournalAccounts($organizationId,$slug){
        $mappingTypes = TypeForAccountMapping::where('slug', $slug)->first();
        if($mappingTypes){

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
        }else{
            $account = Account::where('is_active', 1)->where(['organization_id' => $organizationId, 'title' => $slug])->first();
            if($account){
                return $account;
            }else{
                $adminAccount = AdminAccount::where('is_active', 1)->where(['account_title' => $slug])->first();
                if($adminAccount){
                    $newAccount = $this->createAccountForCN($adminAccount, $organizationId, $slug);
                    return $newAccount;
                }else{
                    $newAdminAccount = $this->createAdminAccountForCN();
                    $newAccount = $this->createAccountForCN($newAdminAccount, $organizationId, $slug);
                    return $newAccount;
                }
            }
        }
    }

    function forCNInventoryItems($organizationId, $CN_items, $totalIssueAbleCredits) {
        $accountsForJournalDetails = [];
        $accountsForJournalEntry = [];

        foreach ($CN_items as $CN_item) {
            $purchaseAccounts = $this->getCNItemPurchaseAccounts($CN_item, $organizationId,$totalIssueAbleCredits);
            $saleAccounts = $this->getCNItemSalesAccounts($CN_item, $organizationId, $totalIssueAbleCredits);
            $inventoryAccounts = $this->getCNItemInventoryAccounts($CN_item, $organizationId,$totalIssueAbleCredits);

            $accountsForJournalEntry = array_merge($accountsForJournalEntry, $inventoryAccounts, $saleAccounts, $purchaseAccounts);
            $accountsForJournalDetails = array_merge($accountsForJournalDetails, $inventoryAccounts, $saleAccounts, $purchaseAccounts);
        }

        return ['for_Journal_entry' => $accountsForJournalEntry, 'for_journal_details' => $accountsForJournalDetails];
    }

    function forCNAccountsWithNoItems($organizationId,$CN_details){
        $debit = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[5]);
        if($debit){
            $debitAccount[$debit->id]['account_id'] = $debit->id;
            $debitAccount[$debit->id]['title'] = $debit->title;
            $debitAccount[$debit->id]['amount'] = abs($CN_details->issued_credits);
            $debitAccount[$debit->id]['type'] = 'debit';
        }

        $credit = $this->findCNJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForCN')[6]);
        if($credit){
            $creditAccount[$credit->id]['account_id'] = $credit->id;
            $creditAccount[$credit->id]['title'] = $credit->title;
            $creditAccount[$credit->id]['amount'] = abs($CN_details->issued_credits);
            $creditAccount[$credit->id]['type'] = 'credit';
        }

        $accounts = array_merge($debitAccount,$creditAccount);
        return ['for_Journal_entry' => $accounts, 'for_journal_details' => $accounts];
    }

    function createAccountForCN($adminAccount, $organizationId, $slug){

        $organization = Organization::where('id',$organizationId)->first();
        if($adminAccount){
            DB::beginTransaction();
            $createAccount = Account::create([
                'title' => $adminAccount->account_title,
                'opening_balance' => isset($adminAccount->opening_balance) ? $adminAccount->opening_balance : 0,
                'current_balance' => isset($adminAccount->current_balance) ? $adminAccount->current_balance : 0,
                'currency' => $organization->base_currency_id,
                'is_active' => $adminAccount->is_active,
                'admin_account_id' => $adminAccount->id,
                'account_category_id' => isset($adminAccount->account_category_id) ? $adminAccount->account_category_id : null,
                'account_type_id' => isset($adminAccount->account_type_id) ? $adminAccount->account_type_id : null,
                'account_subtype_id' => isset($adminAccount->account_subtype_id) ? $adminAccount->account_subtype_id : null,
                'account_no' => isset($adminAccount->account_no) ? $adminAccount->account_no : null,
                'description' => isset($adminAccount->description) ? $adminAccount->description : null,
                'bank_account_no' => isset($adminAccount->bank_account_no) ? $adminAccount->bank_account_no : null,
                'is_sub_account' => $adminAccount->is_sub_account,
                //'parent_account_id' => $parendAccountIdForAccounts,
                'tax_id' => null, // add organization_taxes if there any or it will be nullable
                'original_cost' => isset($adminAccount->original_cost) ? $adminAccount->original_cost : 0,
                'original_cost_date' => date('Y-m-d H:i:s'),
                'account_opening_date' => date('Y-m-d H:i:s'),
                'is_default' => isset($adminAccount->is_default) ? $adminAccount->is_default : 0,
                'can_rename' => isset($adminAccount->can_rename) ? $adminAccount->can_rename : 0,
                'can_change_type_subtype' => isset($adminAccount->can_change_type_subtype) ? $adminAccount->can_change_type_subtype : 0,
                'can_create_another_account' => isset($adminAccount->can_create_another_account) ? $adminAccount->can_create_another_account : 0,
                'can_be_deactivated' =>  isset($adminAccount->can_be_deactivated) ? $adminAccount->can_be_deactivated : 0,
                'is_depreciation_asset' => isset($adminAccount->is_depreciation_asset) ? $adminAccount->is_depreciation_asset : 0,
                'depreciation_amount' => isset($adminAccount->depreciation_amount) ? $adminAccount->depreciation_amount : 0,
                'depreciation_date' => date('Y-m-d H:i:s'),
                'balance' =>  isset($adminAccount->balance) ? $adminAccount->balance : 0,
                'balance_date' =>  date('Y-m-d H:i:s'),
                'account_date' => date('Y-m-d H:i:s'),
                'account_level' => $adminAccount->account_level,
                'organization_id' => $organizationId,
                'created_by' =>$organization->owner_id,
                'deletable' => (isset($adminAccount->is_default) && $adminAccount->is_default == 1) ? 0 : 1,
                'platform_type' =>  checkOrganizationPlatformType($organizationId)
            ]);
            DB::commit();
            $newAccount = Account::where('is_active', 1)->where(['organization_id' => $organizationId, 'title' => $slug])->first();
            if($newAccount){
                return $newAccount;
            }
        }
    }

    function createAdminAccountForCN(){
        $accounts = [
            'Liabilities' => [
                'Other Current Liabilities' => [
                    'Other Current Liabilities' => [
                        ['name' => 'Sales Returns payable', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
            ],
        ];
        //if account title, account category name or account type name will be change in seeder, then we need to do same changes in above array accordingly
        $i = 0;
        foreach($accounts as $cat => $categories){
            $accountCategory = AccountCategory::where('name',$cat)->first();
            if($accountCategory) {
                foreach ($categories as $ty => $types) {
                    $accountType = AccountType::where('name', $ty)->first();
                    if ($accountType) {
                        foreach ($types as $sbty => $subTypes) {
                            $subType = AccountSubType::where('name', $sbty)->first();
                            if ($subType) {
                                foreach ($subTypes as $ac => $account) {
                                    $i++;
                                    $accountFound = AdminAccount::where(['account_category_id' => $accountCategory->id, 'account_type_id' => $accountType->id,
                                        'account_subtype_id' => $subType->id, 'account_title' => $account['name']])->first();
                                    if($accountFound){
                                    }else{
                                        $newAdminAccount = AdminAccount::create([
                                            'account_category_id' => $accountCategory->id,
                                            'account_type_id' => $accountType->id,
                                            'account_subtype_id' => $subType->id,
                                            'account_title' => $account['name'],
                                            'description' => isset($account['description']) ? $account['description'] : null,
                                            'is_default' => isset($account['is_default']) ? $account['is_default'] : true,
                                            'can_rename' => isset($account['rename']) ? $account['rename'] : false,
                                            'is_sub_account' => isset($account['is_sub_account']) ? $account['is_sub_account'] : false,
                                            'parent_account_id' => isset($account['parent_account_id']) ? $account['parent_account_id'] : null,
                                            'common_account' => isset($account['common_account']) ? $account['common_account'] : true,
                                            'account_level' => isset($account['account_level']) ? $account['account_level'] : 1,
                                            'is_active' => true,
                                            'created_by' => 1,
                                            'is_deleteable' => 0,
                                        ]);
                                        return $newAdminAccount;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    function CNUpdateJournal($CNId, $organizationId, $creditNote, $creditNoteItemDetails, $customerId, $createdBy, $time_zone,$totalIssueAbleCredits){
        DB::beginTransaction();
        $this->CNDeletejournal($CNId,'credit-notes',$organizationId);
        $journalDetails = $this->CNStoreJournal($CNId, $organizationId, $creditNote, $creditNoteItemDetails, $customerId, $createdBy, $time_zone,$totalIssueAbleCredits);
        DB::commit();
        return $journalDetails;
    }

    function  CNDeletejournal($CNId,$moduleType,$organizationId){
        Journal::deleteJournal($CNId,$moduleType,$organizationId);
    }
}