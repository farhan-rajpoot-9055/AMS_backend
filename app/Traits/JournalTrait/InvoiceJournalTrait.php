<?php

namespace App\Traits\JournalTrait;

use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Bill\BillItemDetail;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;

trait InvoiceJournalTrait
{
    /**
     * check journal entry
     * @param integer $invoiceId
     * @param integer $organizationId
     * @param object $invoice_details
     * @param object $invoice_items
     * @param integer $customerId
     * @param integer $createdBy
     * @param string $time_zone
     *
     * @return array
     */
    function InvoiceStoreJournal($invoiceId, $organizationId, $invoice_details, $invoice_items, $customerId, $createdBy, $time_zone)
    {
        $itemAccountForJournalEntry = null;
        $itemAccountForJournalDetails = null;
        $getItemsTotal = $this->getItemsTotal($invoice_items, $organizationId);
        //get Receive accounts
        $getDebitAccountForAccountReceivable = $this->getReceivableAccount($organizationId, $getItemsTotal, $invoice_details,$invoice_items);
        $getItemDebitAccountForAccountReceivable = $this->getItemReceivableAccount($organizationId, $getItemsTotal, $invoice_details);
        //get item sales account
        $getItemAccounts = $this->getInvoiceItemAccounts($invoice_items, $organizationId);
        foreach ($getItemAccounts as $itemKey=>$itemAccount){
            if($itemKey == 'for_Journal_entry'){
                $itemAccountForJournalEntry = $itemAccount;
            }else{
                $itemAccountForJournalDetails = $itemAccount;
            }
        }
        $account_details = array_merge($getDebitAccountForAccountReceivable, $itemAccountForJournalEntry);
        if ($invoice_details->adjustment != 0) {
            //get adjustment account
            $adjAccount = $this->getAdjustmentAccount($organizationId, $invoice_details->adjustment);
            //get adjustment receivable account
            $adjReceivableAccount = $this->getAdjustmentReceivableAccount($organizationId, $invoice_details->adjustment);
            $account_details = array_merge($account_details, $adjAccount);
        }
        if ($invoice_details->discount_transaction_level != 0 && $invoice_details->discount_transaction_level != null) {
            if ($invoice_details->discount_type && $invoice_details->discount_type == 'percent') {
                $sum = 0;
                foreach ($invoice_items as $invoice_item) {
                    $sum = $sum + ($invoice_item->quantity * $invoice_item->rate);
                }
                $amount = ($invoice_details->discount_transaction_level * $sum) / 100;
            }else{
                $amount = $invoice_details->discount_transaction_level ;
            }
            $discountAccount = $this->getDiscountAccount($organizationId, $amount);
            $discountReceivableAccount = $this->getDiscountReceivableAccount($organizationId, $amount);
            $account_details = array_merge($account_details, $discountAccount);
        }
        if ($invoice_details->shipping_charge != 0 && $invoice_details->shipping_charge != null) {
            $shippingAmount = $invoice_details->shipping_charge ;
            $shippingAccount = $this->getShippingAccount($organizationId, $shippingAmount);
            $shippingReceivableAccount = $this->getShippingReceivableAccount($organizationId, $shippingAmount);
            $account_details = array_merge($account_details, $shippingAccount);
        }
        $taxAmount = $this->getItemTaxAmount($invoice_items);
        if($taxAmount > 0){
            $taxAccount = $this->getTaxAccount($taxAmount, $organizationId);
            $account_details = array_merge($taxAccount, $account_details);
        }
        $itemDiscountAmount = $this->getItemDiscountAmount($invoice_items);
        if($itemDiscountAmount > 0){
            $itemDiscountAccount = $this->getItemDiscountAccount($itemDiscountAmount, $organizationId);
            $account_details = array_merge($account_details, $itemDiscountAccount);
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
        if(isset($getDebitAccountForAccountReceivable)){
            $receiveAccount = $getDebitAccountForAccountReceivable;
        }else{
            $receiveAccount = $receiveAccount ?? [];
        }
        if(isset($adjAccount)){
            $misleniousAccount = $adjAccount;
        }else{
            $misleniousAccount = $misleniousAccount ?? [];
        }
        if(isset($shippingAccount)){
            $shipAccount = $shippingAccount;
        }else{
            $shipAccount = $shipAccount ?? [];
        }
        if(isset($itemDiscountAccount)){
            $itemDisAccount = $itemDiscountAccount;
        }else{
            $itemDisAccount = $itemDisAccount ?? [];
        }
        if(isset($itemAccountForJournalDetails)){
            $itemSalesAccount = $itemAccountForJournalDetails;
        }else{
            $itemSalesAccount = $itemSalesAccount ?? [];
        }
        if(isset($adjReceivableAccount)){
            $adjReceivable = $adjReceivableAccount;
        }else{
            $adjReceivable = $adjReceivable ?? [];
        }
        if(isset($shippingReceivableAccount)){
            $shippingReceivable = $shippingReceivableAccount;
        }else{
            $shippingReceivable = $shippingReceivable ?? [];
        }
        if(isset($discountReceivableAccount)){
            $discountReceivable = $discountReceivableAccount;
        }else{
            $discountReceivable = $discountReceivableAccount ?? [];
        }
        if(isset($getItemDebitAccountForAccountReceivable)){
            $itemDebitReceivable = $getItemDebitAccountForAccountReceivable;
        }else{
            $itemDebitReceivable = $itemDebitReceivable ?? [];
        }
        if($tAccount != null || $disAccount != null){
            $itemize_accounts = array_merge(["tAccount" => $tAccount, "itemDisAccount" => $itemDisAccount]);
        }else{
            $itemize_accounts = $itemize_accounts ?? [];
        }
        if($shipAccount != null || $misleniousAccount != null || $adjReceivable != null || $shippingReceivable != null ||
            $itemDebitReceivable != null || $discountReceivable != null || $disAccount != null){

            $other_accounts = array_merge($shipAccount, $misleniousAccount, $adjReceivable, $shippingReceivable, $itemDebitReceivable,$discountReceivable,$disAccount);
        }else{
            $other_accounts = $other_accounts ?? [];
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
        foreach ($itemAccountForJournalDetails as $key=>$accountForJournalDetail){
            $totalAmount = $accountForJournalDetail['amount'];
            $amount = $totalAmount /  $accountForJournalDetail['quantity'];
            $itemAccountForJournalDetails[$key]['amount'] = $amount;
        }
        DB::beginTransaction();
        // storing journal
        $journalData = [
            'subject_id' => $invoiceId,
            'contact_id' => $invoice_details->customer_id,
            'module_type' => 'invoice',
            'transaction_type' => 'Invoice',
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
                'contact_id' => $invoice_details->customer_id,
                'module_type' => 'invoice',
                'transaction_type' => 'Invoice',
                'journal_id' => $journal['journal']->id,
                'organization_id' => $organizationId,
                'transaction_date' => $journal['journal']->transaction_date,
                'created_by' => $createdBy,
            ];
            $journalEntries = JournalEntries::store($journalEntryData);
            $journalDetails = JournalDetails::storeInvoice($itemAccountForJournalDetails,$other_accounts, $createdBy, $invoiceId, $organizationId, $invoice_details, $tAccount, $itemDisAccount, $account_details, $journalEntries, $journal, $invoice_items, $itemize_accounts,$customerId);
            DB::commit();
            return ['status' => true, 'message' => 'Journal created successfully'];
        }else{
            return ['status' => false, 'message' => 'something went wrong'];
        }
    }

    public function getInvoiceItemAccounts($invoice_items, $organizationId){
        $accounts = [];
        foreach ($invoice_items as $invoice_item) {
            $items = Item::where(['id' => $invoice_item->item_id, 'organization_id' => $organizationId])->get();

            foreach ($items as $item) {
                if($item->inventory_type == 'noninventory'){
                    $accounts = $this->getItemSalesAccounts($invoice_items, $organizationId);
                }else{
                    $accounts = $this->forInventoryItems($item, $organizationId,$invoice_item, $invoice_items);
                }
            }
        }
        return $accounts;
    }

    public function getItemSalesAccounts($invoice_items, $organizationId){
        $accounts = [];
        $accountIds = [];

        foreach ($invoice_items as $invoice_item) {
            $item = Item::where(['id' => $invoice_item->item_id, 'organization_id' => $organizationId])->first();
//            foreach ($items as $item) {
                $salesAccount = Account::where(['id' => $item->sales_account_id, 'organization_id' => $organizationId])->first();
                if($salesAccount->account_category_id == null) {
                    $item->sales_account_id = CheckItemPlatformAndChangeItsAccount($organizationId, $item->sales_account_id);
                    $salesAccount = Account::where(['id' => $item->sales_account_id, 'organization_id' => $organizationId])->first();
                }

                if ($salesAccount) {
                    $accountIds[] = $salesAccount->id;
                    $accounts[] = [
                        'account_id' => $salesAccount->id,
                        'account_type' => 'sales',
                        'title' => $salesAccount->title,
                        'amount' => $invoice_item->quantity * $invoice_item->rate,
                        'item_id' => $item->id,
                        'quantity' => $invoice_item->quantity,
                        'type' => 'credit'
                    ];
                }
//            }
        }
        return ['for_Journal_entry' => $accounts, 'for_journal_details' => $accounts];
    }

    public function getItemPurchaseAccounts($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue){
        $accounts = [];
        $accountIds = [];
        foreach ($invoice_items as $key => $invoice_item) {
            $item = Item::where(['id' => $invoice_item->item_id, 'organization_id' => $organizationId])->first();
//            foreach ($items as $key1 => $item) {
                $purchaseAccount = Account::where(['id' => $item->purchase_account_id, 'organization_id' => $organizationId])->first();
                if($purchaseAccount->account_category_id == null) {
                    $item->purchase_account_id = CheckItemPlatformAndChangeItsAccount($organizationId,$item->purchase_account_id);
                    $purchaseAccount = Account::where(['id' => $item->purchase_account_id, 'organization_id' => $organizationId])->first();
                }

                if($itemInitialQuantityValue){
                    $itemPrice = $item->opening_stock_value;
                }else{
                    $itemPrice = $item->purchase_unit_price;
                }

                /*if($itemHavingPurchase == false ) {
                    if ($purchaseAccount) {
                        if (!in_array($purchaseAccount->id, $accountIds)) {
                            $accountIds[] = $purchaseAccount->id;
                            $accounts[$purchaseAccount->id] = [
                                'account_id' => $purchaseAccount->id,
                                'account_type' => 'purchase',
                                'title' => $purchaseAccount->title,
                                'amount' => abs($invoice_item->quantity * $itemPrice),
                                'item_id' => $item->id,
                                'quantity' => $invoice_item->quantity,
                                'type' => 'debit'
                            ];
                        } else {
                            $accounts[$purchaseAccount->id]['amount'] += $invoice_item->quantity * $itemPrice;
                        }
                    }
                }else{*/
                    if ($purchaseAccount) {
                        if (!in_array($purchaseAccount->id, $accountIds)) {
                            $accountIds[] = $purchaseAccount->id;
                            $accounts[$purchaseAccount->id] = [
                                'account_id' => $purchaseAccount->id,
                                'account_type' => 'purchase',
                                'title' => $purchaseAccount->title,
                                'amount' => abs($invoice_item->quantity * $itemPrice),
                                'item_id' => $item->id,
                                'quantity' => $invoice_item->quantity,
                                'type' => 'debit'
                            ];
                        } else {
                            $accounts[$purchaseAccount->id]['amount'] += $invoice_item->quantity * $itemPrice;
                        }
                    }
                //}

//            }
        }
        return ['for_Journal_entry' => $accounts, 'for_journal_details' => $accounts];
    }

    public function getItemPurchaseAccountsForInvoiceQuantityGreaterThanRemainingItemQuantity($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue){
        $accounts = [];
        $accountIds = [];
        $purchaseAccount = null;
        foreach ($invoice_items as $invoice_item) {
            $item = Item::where(['id' => $invoice_item->item_id, 'organization_id' => $organizationId])->first();
//            foreach ($items as $item) {
                $itemPurchaseHistory = JournalDetails::where([
                    'item_id' => $item->id,'organization_id' => $organizationId,
                    'module_type' => 'bills','display_entry' => true
                ])
                    ->orderBy('transaction_date', 'asc')
                    ->where('consumed_quantity','<',DB::raw("quantity"))->get();

                $purchaseAccount = Account::where(['id' => $item->purchase_account_id, 'organization_id' => $organizationId])->first();
                if($purchaseAccount->account_category_id == null) {
                    $item->purchase_account_id = CheckItemPlatformAndChangeItsAccount($organizationId,$item->purchase_account_id);
                    $purchaseAccount = Account::where(['id' => $item->purchase_account_id, 'organization_id' => $organizationId])->first();
                }
                $itemSoldQuantity = $item->sold_quantity;
                if ($itemSoldQuantity > 0) {
                    $remainingStockQuantity = $initialQuantityOnHand - $itemSoldQuantity;
                } else {
                    $remainingStockQuantity = $initialQuantityOnHand;
                }
                if ($itemInitialQuantityValue) {
                    $itemPrice = $item->opening_stock_value;
                } else {
                    $itemPrice = $item->purchase_unit_price;
                }
                if ($itemHavingPurchase == false && !$latestBillAmount) {
                    $finalAmount = $invoice_item->quantity * $itemPrice;
                    if ($purchaseAccount) {
                        $accountIds[] = $purchaseAccount->id;
                        $accounts[] = [
                            'account_id' => $purchaseAccount->id,
                            'account_type' => 'purchase',
                            'title' => $purchaseAccount->title,
                            'amount' => abs($finalAmount),
                            'item_id' => $item->id,
                            'quantity' => $invoice_item->quantity,
                            'type' => 'debit'
                        ];
                    }

                } else {
                    $accountsBill = null;
                    $account = null;
                    $itemRateAccordingToBill = 0;
                    $itemRateAccordingToPurchaseUnitPrice = 0;
                    $invoiceQuantity =  $invoice_item->quantity ;
                    if($initialQuantityOnHand > 0 && $remainingStockQuantity > 0) {
                        $itemRateAccordingToPurchaseUnitPrice = $remainingStockQuantity * $item->opening_stock_value;
                        if ($purchaseAccount) {
                            $accountIds[] = $purchaseAccount->id;
                            $accounts[] = [
                                'account_id' => $purchaseAccount->id,
                                'account_type' => 'purchase',
                                'title' => $purchaseAccount->title,
                                'amount' => abs($itemRateAccordingToPurchaseUnitPrice),
                                'item_id' => $item->id,
                                'quantity' => $remainingStockQuantity,
                                'type' => 'debit'
                            ];
                        }
                        $invoiceQuantity = $invoiceQuantity - $remainingStockQuantity;
                    }
                    foreach ($itemPurchaseHistory as $purchaseHistory) {
                        // Check if there is any remaining quantity in the bill
                        $remainingQuantityInBill = $purchaseHistory->quantity - $purchaseHistory->consumed_quantity;

                        if ($remainingQuantityInBill > 0) {
                            // Calculate the quantity to be used from this bill
                            $quantityToUse = min($remainingQuantityInBill, $invoiceQuantity);

                            // Calculate the rate according to the bill
                            $itemRateAccordingToBill += $quantityToUse * $purchaseHistory->amount;

                            // Update the consumed quantity in the bill
                            $purchaseHistory->consumed_quantity += $quantityToUse;
                            JournalDetails::where('id', $purchaseHistory->id)->update(['consumed_quantity' => $purchaseHistory->consumed_quantity]);
                            // Update the remaining quantity in the invoice item
                            $invoiceQuantity -= $quantityToUse;
                            $billAccount = Account::where('id',$purchaseHistory->account_id)->first();
                            if($billAccount->account_category_id == null) {
                                $purchaseHistory->account_id= CheckItemPlatformAndChangeItsAccount($organizationId,$purchaseHistory->account_id);
                                $billAccount = Account::where('id',$purchaseHistory->account_id)->first();
                            }
                            if ($billAccount) {
                                $billAmount = $quantityToUse * $purchaseHistory->amount;
                                $accountsBill[]= [
                                    'account_id' => $purchaseAccount->id,
                                    'account_type' => 'purchase',
                                    'title' => $purchaseAccount->title,
                                    'amount' => abs($billAmount),
                                    'item_id' => $item->id,
                                    'quantity' => $invoice_item->quantity,
                                    'type' => 'debit'
                                ];
                            }
                            if ($invoiceQuantity == 0) {
                                break; // If all invoice item quantity is used, exit the loop
                            }
                        }
                    }
                    // If there are remaining invoice item quantities, use item purchase unit price
                    if ($invoiceQuantity > 0 ) {
                        if($latestBillAmount){
                            $itemPurchaseUnitPrice = $invoiceQuantity * $latestBillAmount->amount;
                        }elseif ($itemInitialQuantityValue) {
                            $itemPurchaseUnitPrice = $invoiceQuantity * $item->opening_stock_value;
                        }else{
                            $itemPurchaseUnitPrice = $invoiceQuantity * $item->purchase_unit_price;
                        }
                        if ($purchaseAccount) {
                            $accountIds[] = $purchaseAccount->id;
                            $accounts[] = [
                                'account_id' => $purchaseAccount->id,
                                'account_type' => 'purchase',
                                'title' => $purchaseAccount->title,
                                'amount' => abs($itemPurchaseUnitPrice),
                                'item_id' => $item->id,
                                'quantity' => $invoiceQuantity,
                                'type' => 'debit'
                            ];
                        }
                    }
                    if($accountsBill !=null){
                        $accounts = array_merge($accountsBill,$accounts);
                    }else{
                        $accounts = $accounts;
                    }
                }
//            }

        }
        return ['for_Journal_entry' => $accounts, 'for_journal_details' => $accounts];
    }

    public function getItemInventoryAccounts($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue){
        $accounts = [];
        $accountIds = [];
        $org = Organization::where('id',$organizationId)->first();
        foreach ($invoice_items as $invoice_item) {
            $item = Item::where(['id' => $invoice_item->item_id, 'organization_id' => $organizationId])->first();

//            foreach ($items as $item) {
                $InventoryAccount = Account::where(['id' => $item->inventory_account_id, 'organization_id' => $organizationId])->first();
                if(!$InventoryAccount){
                    $InventoryAccount = ItemsInventoryAssetsAccountUpdate($org);
                }
                if($itemInitialQuantityValue){
                    $itemPrice = $item->opening_stock_value;
                }else{
                    $itemPrice = $item->purchase_unit_price;
                }
                /*if($itemHavingPurchase == false) {
                    if ($InventoryAccount) {
                        if (!in_array($InventoryAccount->id, $accountIds)) {
                            $accountIds[] = $InventoryAccount->id;
                            $accounts[$InventoryAccount->id] = [
                                'account_id' => $InventoryAccount->id,
                                'account_type' => 'inventory',
                                'title' => $InventoryAccount->title,
                                'amount' => abs($invoice_item->quantity * $itemPrice),
                                'item_id' => $item->id,
                                'quantity' => $invoice_item->quantity,
                                'type' => 'credit'
                            ];
                        } else {
                            $accounts[$InventoryAccount->id]['amount'] += $invoice_item->quantity * $itemPrice;
                        }
                    }

                }else{*/
                    if ($InventoryAccount) {
                        if (!in_array($InventoryAccount->id, $accountIds)) {
                            $accountIds[] = $InventoryAccount->id;
                            $accounts[$InventoryAccount->id] = [
                                'account_id' => $InventoryAccount->id,
                                'account_type' => 'inventory',
                                'title' => $InventoryAccount->title,
                                'amount' => abs($invoice_item->quantity * $itemPrice),
                                'item_id' => $item->id,
                                'quantity' => $invoice_item->quantity,
                                'type' => 'credit'
                            ];
                        } else {
                            $accounts[$InventoryAccount->id]['amount'] += $invoice_item->quantity * $itemPrice;
                        }
                    }
                //}

//            }
        }

        return ['for_Journal_entry' => $accounts, 'for_journal_details' => $accounts];
    }

    public function getItemInventoryAccountsForInvoiceQuantityGreaterThanRemainingItemQuantity($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue){
        $accounts = [];
        $accountIds = [];
        $org =Organization::where('id',$organizationId)->first();
        foreach ($invoice_items as $invoice_item) {

            $item = Item::where(['id' => $invoice_item->item_id, 'organization_id' => $organizationId])->first();

//            foreach ($items as $key=>$item) {
                $itemPreviousPurchaseHistory = JournalDetails::where([
                    'item_id' => $item->id, 'organization_id' => $organizationId,
                    'module_type' => 'bills','display_entry' => true
                ])
                    ->orderBy('transaction_date', 'asc')
                    ->where('consumed_quantity','<',DB::raw("quantity"))->get();
                $itemSoldQuantity = $item->sold_quantity;
                if($itemSoldQuantity > 0) {
                    $remainingStockQuantity = $initialQuantityOnHand - $itemSoldQuantity;
                }else{
                    $remainingStockQuantity = $initialQuantityOnHand ;
                }
                $InventoryAccount = Account::where(['id' => $item->inventory_account_id, 'organization_id' => $organizationId])->first();
                if(!$InventoryAccount){
                    $InventoryAccount = ItemsInventoryAssetsAccountUpdate($org);
                }
                if($itemInitialQuantityValue){
                    $itemPrice = $invoice_item->quantity * $item->opening_stock_value;
                }else{
                    $purchaseItemsPrice =$invoice_item->quantity * $item->purchase_unit_price;
                    $itemPrice = abs($purchaseItemsPrice) ;
                }
                if($itemHavingPurchase == false && !$latestBillAmount) {
                    if ($InventoryAccount) {
                        $accountIds[] = $InventoryAccount->id;
                        $accounts[] = [
                            'account_id' => $InventoryAccount->id,
                            'account_type' => 'inventory',
                            'title' => $InventoryAccount->title,
                            'amount' => abs($itemPrice),
                            'item_id' => $item->id,
                            'quantity' => $invoice_item->quantity,
                            'type' => 'credit'
                        ];
                    }
                }else{
                    $itemForOpeningStockValue = 0;
                    if($itemSoldQuantity > $initialQuantityOnHand){
                        $itemForPurchaseItemValue = $invoice_item->quantity;
                    }else{
                        $itemForOpeningStockValue = $remainingStockQuantity;
                        $itemForPurchaseItemValue = $remainingStockQuantity - $invoice_item->quantity;
                    }

                    $itemRateAccordingToBillAmount = 0;
                    $itemRateAccordingToPurchaseUnitPrice = 0;
                    $usedQuan = 0;
                    $accountsBill = null;
                    $invoiceQuantity =  $invoice_item->quantity ;
                    if($initialQuantityOnHand > 0 && $remainingStockQuantity >0) {
                        $itemRateAccordingToPurchaseUnitPrice = $itemForOpeningStockValue * $item->opening_stock_value;
                        if ($InventoryAccount) {
                            $accounts[] = [
                                'account_id' => $InventoryAccount->id,
                                'account_type' => 'inventory',
                                'title' => $InventoryAccount->title,
                                'amount' => abs($itemRateAccordingToPurchaseUnitPrice),
                                'item_id' => $item->id,
                                'quantity' => $invoice_item->quantity,
                                'type' => 'credit'
                            ];
                        }
                        $invoiceQuantity = $invoiceQuantity - $itemForOpeningStockValue;
                    }
                    foreach ($itemPreviousPurchaseHistory as $purchasePreviousHistory) {
                        // Check if there is any remaining quantity in the bill
                        $remainingQuanInBill = $purchasePreviousHistory->quantity - $purchasePreviousHistory->consumed_quantity;

                        if ($remainingQuanInBill > 0) {
                            // Calculate the quantity to be used from this bill
                            $quantityToUseInINV = min($remainingQuanInBill, $invoiceQuantity);
                            $usedQuan +=$quantityToUseInINV;
                            // Calculate the rate according to the bill
                            $itemRateAccordingToBillAmount += $quantityToUseInINV * $purchasePreviousHistory->amount;

                            // Update the consumed quantity in the bill
                            $purchasePreviousHistory->consumed_quantity += $quantityToUseInINV;

                            $accountInBill = Account::where('id',$purchasePreviousHistory->account_id)->first();
                            if ($accountInBill) {
                                $billAmount = $quantityToUseInINV * $purchasePreviousHistory->amount;
                                $accountsBill[] = [
                                    'account_id' => $accountInBill->id,
                                    'account_type' => 'inventory',
                                    'title' => $accountInBill->title,
                                    'amount' => abs($billAmount),
                                    'item_id' => $item->id,
                                    'quantity' => $invoice_item->quantity,
                                    'type' => 'credit'
                                ];
                                $invoiceQuantity = $invoiceQuantity - $usedQuan;
                            }
                            if ($invoiceQuantity == 0) {
                                break; // If all invoice item quantity is used, exit the loop
                            }
                        }
                    }
                    $remainingInvQuan = $invoiceQuantity - $usedQuan;
                    if($remainingInvQuan > 0){
                        // If there are remaining invoice item quantities, use item purchase unit price
                        if ($invoiceQuantity > 0 ) {
                            $accountTitle = null;
                            $InvAccountID = null;
                            if($latestBillAmount){
                                $itemPurchaseUnitPrice = $remainingInvQuan * $latestBillAmount->amount;
                                $accountBill = Account::where('id',$latestBillAmount->account_id)->first();
                                if($accountBill){
                                    $accountTitle = $accountBill->title;
                                    $InvAccountID = $accountBill->id;
                                }
                            }elseif ($itemInitialQuantityValue) {
                                $itemPurchaseUnitPrice = $remainingInvQuan * $item->opening_stock_value;
                                $accountTitle = $InventoryAccount->title;
                                $InvAccountID = $InventoryAccount->id;
                            }else{
                                $itemPurchaseUnitPrice = $remainingInvQuan * $item->purchase_unit_price;
                                $accountTitle = $InventoryAccount->title;
                                $InvAccountID = $InventoryAccount->id;
                            }
                            if ($InventoryAccount) {
                                $accountIds[] = $InventoryAccount->id;
                                $accounts[] = [
                                    'account_id' => $InvAccountID,
                                    'account_type' => 'inventory',
                                    'title' => $accountTitle,
                                    'amount' => abs($itemPurchaseUnitPrice),
                                    'item_id' => $item->id,
                                    'quantity' => $invoice_item->quantity,
                                    'type' => 'credit'
                                ];
                            }
                        }
                    }
                    if($accountsBill !=null){
                        $accounts = array_merge($accountsBill,$accounts);
                    }
                }

//            }
        }
        return ['for_Journal_entry' => $accounts, 'for_journal_details' => $accounts];
    }

    public function getReceivableAccount($organizationId, $getItemsTotal, $invoice_details,$invoice_items){
        $debitAccount = [];
        $amount = 0;
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[0]);
        if ($invoice_details->discount_transaction_level != 0 && $invoice_details->discount_transaction_level != null) {
            if ($invoice_details->discount_type && $invoice_details->discount_type == 'percent') {
                $sum = 0;
                foreach ($invoice_items as $invoice_item) {
                    $sum = $sum + ($invoice_item->quantity * $invoice_item->rate);
                }
                $amount = ($invoice_details->discount_transaction_level * $sum) / 100;
            }else{
                $amount = $invoice_details->discount_transaction_level ;
            }
        }
        if($invoice_details->adjustment != 0 && $invoice_details->adjustment != null ||
            $invoice_details->shipping_charge != 0 && $invoice_details->shipping_charge != null ||
            $invoice_details->discount_transaction_level != 0 &&  $invoice_details->discount_transaction_level !=null){

            $receivableAmount = ($getItemsTotal + $invoice_details->adjustment + $invoice_details->shipping_charge) - $amount;
        }else{
            $receivableAmount = $getItemsTotal;
        }
        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['account_type'] = 'account_receivable(A/R)';
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $receivableAmount;
        $debitAccount[$account->id]['type'] = 'debit';
        return $debitAccount;
    }

    public function getItemReceivableAccount($organizationId, $getItemsTotal, $invoice_details){
        $debitAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[0]);
        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['account_type'] = 'item_account_receivable(A/R)';
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $getItemsTotal;
        $debitAccount[$account->id]['type'] = 'debit';
        return $debitAccount;
    }

    public function getShippingReceivableAccount($organizationId, $shipping){
        $debitAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[0]);

        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['account_type'] = 'shipping_receivable';
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $shipping;
        $debitAccount[$account->id]['type'] = 'debit';
        return $debitAccount;
    }

    public function getAdjustmentReceivableAccount($organizationId, $adjustment){
        $debitAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[0]);

        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['account_type'] = 'adjustment_receivable';
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = abs($adjustment);
        $debitAccount[$account->id]['type'] = ($adjustment > 0) ? 'debit' : 'credit';
        return $debitAccount;
    }

    public function getAdjustmentAccount($organizationId, $adjustment){
        $debitAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[1]);
        if($account){
            $debitAccount[$account->id]['account_id'] = $account->id;
            $debitAccount[$account->id]['account_type'] = 'adjustment';
            $debitAccount[$account->id]['title'] = $account->title;
            $debitAccount[$account->id]['amount'] = abs($adjustment);
            $debitAccount[$account->id]['type'] = ($adjustment > 0) ? 'credit' : 'debit';
        }
        return $debitAccount;
    }

    public function getDiscountAccount($organizationId, $discount){
        $debitAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[2]);
        if($account){
            $debitAccount[$account->id]['account_id'] = $account->id;
            $debitAccount[$account->id]['account_type'] = 'discount';
            $debitAccount[$account->id]['title'] = $account->title;
            $debitAccount[$account->id]['amount'] = $discount;
            $debitAccount[$account->id]['type'] =  'debit';
        }
        return $debitAccount;
    }

    public function getDiscountReceivableAccount($organizationId, $discount){

        $debitAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[2]);

        $debitAccount[$account->id]['account_id'] = $account->id;
        $debitAccount[$account->id]['account_type'] = 'discount_receivable';
        $debitAccount[$account->id]['title'] = $account->title;
        $debitAccount[$account->id]['amount'] = $discount;
        $debitAccount[$account->id]['type'] = 'credit';
        return $debitAccount;
    }

    public function getItemTaxAmount($invoice_items){
        $taxAmounts = [];
        foreach ($invoice_items as $invoice_item) {
            if ($invoice_item->tax_id) {
                $taxAmount = (($invoice_item->tax_rate / 100) * $invoice_item->rate) * $invoice_item->quantity;
                $taxAmounts[] = $taxAmount;
            }
        }
        $totalTaxAmount = array_sum($taxAmounts);
        return $totalTaxAmount;
    }

    public function getItemsTotal($invoice_items){
        $taxAmounts = [];
        foreach ($invoice_items as $invoice_item) {
            $taxAmount = $invoice_item->amount;
            $taxAmounts[] = $taxAmount;
        }
        $totalTaxAmount = array_sum($taxAmounts);
        return $totalTaxAmount;
    }

    public function getItemDiscountAmount($invoice_items){
        $discountAmounts = [];
        foreach ($invoice_items as $invoice_item) {
            if ($invoice_item->discount_item_level > 0) {
                if($invoice_item->discount_type == 'percent'){
                    $discountAmount = (($invoice_item->discount_item_level / 100) * $invoice_item->rate) * $invoice_item->quantity;
                }else{
                    $discountAmount = $invoice_item->discount_item_level;
                }

                $discountAmounts[] = $discountAmount;
            }
        }
        $totalDiscountAmount = array_sum($discountAmounts);
        return $totalDiscountAmount;
    }

    public function getTaxAccount($taxAmount, $organizationId){
        $accounts = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[3]);
        if($account){
            $accounts[$account->id]['account_id'] = $account->id;
            $accounts[$account->id]['account_type'] = 'tax';
            $accounts[$account->id]['title'] = $account->title;
            $accounts[$account->id]['amount'] = $taxAmount;
            $accounts[$account->id]['type'] = 'credit';
        }
        return $accounts;
    }

    public function getItemDiscountAccount($itemDiscountAmount, $organizationId){
        $accounts = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[2]);
        if($account){
            $accounts[$account->id]['account_id'] = $account->id;
            $accounts[$account->id]['account_type'] = 'item_discount';
            $accounts[$account->id]['title'] = $account->title;
            $accounts[$account->id]['amount'] = $itemDiscountAmount;
            $accounts[$account->id]['type'] = 'debit';
        }
        return $accounts;
    }

    public function getShippingAccount($organizationId, $shipping){
        $creditAccount = [];
        $account = $this->findInvoiceJournalAccounts($organizationId,config('constants.typesOfMappingAccountSlugsForInvoice')[4]);
        if($account){
            $creditAccount[$account->id]['account_id'] = $account->id;
            $creditAccount[$account->id]['account_type'] = 'shipping';
            $creditAccount[$account->id]['title'] = $account->title;
            $creditAccount[$account->id]['amount'] = $shipping;
            $creditAccount[$account->id]['type'] =  'credit';
        }
        return $creditAccount;
    }

    function findInvoiceJournalAccounts($organizationId,$slug){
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

    function forInventoryItems($item, $organizationId,$invoice_item, $invoice_items){
        $accountsForJournalDetails = [];
        $accountsForJournalEntry = [];
        $inventoryAccountForJournalEntry = null;
        $purchaseAccountForJournalEntry = null;
        $saleAccountForJournalEntry = null;
        $inventoryAccountForJournalDetails = null;
        $purchaseAccountForJournalDetails = null;
        $saleAccountForJournalDetails = null;
        $initialQuantityOnHand =  Stock::where('item_id',$item->id)->where('organization_id',$organizationId)->sum('opening_quantity');
        $itemSoldQuantity = $item->sold_quantity;
        if($itemSoldQuantity > 0) {
            $remainingStockQuantity = $initialQuantityOnHand - $itemSoldQuantity;
        }else{
            $remainingStockQuantity = $initialQuantityOnHand ;
        }

        $itemHavingPurchase =JournalDetails::where(['item_id' => $item->id,
            'organization_id' => $organizationId, 'module_type' => 'bills',
            'display_entry' => true])->where('consumed_quantity','<',DB::raw("quantity"))
            ->exists();
        $latestBillAmount = JournalDetails::where(['item_id' => $item->id, 'organization_id' => $organizationId,
            'module_type' => 'bills','display_entry' => true])
            ->orderBy('created_at', 'desc')->first();
        $itemInitialQuantityValue =  Stock::where('item_id',$item->id)->where('opening_quantity','>',0)->where('organization_id',$organizationId)->first();
        if($remainingStockQuantity >= $invoice_item->quantity){
            $purchaseAccounts = $this->getItemPurchaseAccounts($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue);
            $saleAccounts = $this->getItemSalesAccounts($invoice_items, $organizationId);
            $inventoryAccounts = $this->getItemInventoryAccounts($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue);
            foreach ($inventoryAccounts as $invKey=>$inventoryAccount){
                if($invKey == 'for_Journal_entry'){
                    $inventoryAccountForJournalEntry = $inventoryAccount;
                }else{
                    $inventoryAccountForJournalDetails = $inventoryAccount;
                }
            }
            foreach ($saleAccounts as $saleKey=>$saleAccount){
                if($saleKey == 'for_Journal_entry'){
                    $saleAccountForJournalEntry = $saleAccount;
                }else{
                    $saleAccountForJournalDetails = $saleAccount;
                }
            }
            foreach ($purchaseAccounts as $purchaseKey=>$purchaseAccount){
                if($purchaseKey == 'for_Journal_entry'){
                    $purchaseAccountForJournalEntry = $purchaseAccount;
                }else{
                    $purchaseAccountForJournalDetails = $purchaseAccount;
                }
            }
            $accountsForJournalDetails = array_merge($inventoryAccountForJournalDetails, $saleAccountForJournalDetails, $purchaseAccountForJournalDetails);
            $accountsForJournalEntry = array_merge($inventoryAccountForJournalEntry, $saleAccountForJournalEntry, $purchaseAccountForJournalEntry);
        }else {
            $inventoryAccounts = $this->getItemInventoryAccountsForInvoiceQuantityGreaterThanRemainingItemQuantity($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue);
            $saleAccounts = $this->getItemSalesAccounts($invoice_items, $organizationId);
            $purchaseAccounts = $this->getItemPurchaseAccountsForInvoiceQuantityGreaterThanRemainingItemQuantity($invoice_items, $organizationId,$initialQuantityOnHand,$itemHavingPurchase,$latestBillAmount,$itemInitialQuantityValue);
            foreach ($inventoryAccounts as $invKey=>$inventoryAccount){
                if($invKey == 'for_Journal_entry'){
                    $inventoryAccountForJournalEntry = $inventoryAccount;
                }else{
                    $inventoryAccountForJournalDetails = $inventoryAccount;
                }
            }
            foreach ($saleAccounts as $saleKey=>$saleAccount){
                if($saleKey == 'for_Journal_entry'){
                    $saleAccountForJournalEntry = $saleAccount;
                }else{
                    $saleAccountForJournalDetails = $saleAccount;
                }
            }
            foreach ($purchaseAccounts as $purchaseKey=>$purchaseAccount){
                if($purchaseKey == 'for_Journal_entry'){
                    $purchaseAccountForJournalEntry = $purchaseAccount;
                }else{
                    $purchaseAccountForJournalDetails = $purchaseAccount;
                }
            }
            $accountsForJournalDetails = array_merge($inventoryAccountForJournalDetails, $saleAccountForJournalDetails, $purchaseAccountForJournalDetails);
            $accountsForJournalEntry = array_merge($inventoryAccountForJournalEntry, $saleAccountForJournalEntry, $purchaseAccountForJournalEntry);
        }
        return ['for_Journal_entry' => $accountsForJournalEntry, 'for_journal_details' => $accountsForJournalDetails];
    }

    function InvoiceUpdateJournal($invoiceId, $organizationId, $invoice_details, $invoice_items, $customerId, $createdBy, $time_zone){
        DB::beginTransaction();
        $this->InvoiceDeletejournal($invoiceId,'invoice',$organizationId);
        $journalDetails = $this->InvoiceStoreJournal($invoiceId, $organizationId, $invoice_details, $invoice_items, $customerId, $createdBy, $time_zone);
        DB::commit();
        return $journalDetails;
    }

    function  InvoiceDeletejournal($invoiceId,$moduleType,$organizationId){
        Journal::deleteJournal($invoiceId,$moduleType,$organizationId);
    }
}
