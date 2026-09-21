<?php

namespace Database\Seeders;

use App\Models\Account\Account;
use App\Models\Account\ImsBmsAccountsPivot;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;
use App\Models\Item\Item;
use App\Models\Item\ItemAdjustment;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Bill\BillItemDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrganizationPivotAccountsUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::beginTransaction();
        // For IMS organization
        $imsOrganizations = Organization::where('platform_type','["ims"]')->get();
        if(count($imsOrganizations) > 0){
            foreach ($imsOrganizations as $imsOrganization){
                $orgAccountwithNullPlatformTypess = Account::where('organization_id',$imsOrganization->id)->get();

                if(count($orgAccountwithNullPlatformTypess) >0 ){
                    foreach ($orgAccountwithNullPlatformTypess as $accountwithNullPlatformTypesss){
                        $accountwithNullPlatformTypesss->update(['platform_type' => '["ims"]']);
                    }
                    echo "account platform updated ".$imsOrganization->id." \r\n ";
                }

                $orgOldAccountsWithCategory = Account::whereNotNull('account_group_id')
                    ->whereNotNull('account_category_id')
                    ->whereNotNull('account_type_id')
                    ->whereNotNull('account_subtype_id')
                    ->whereNull('deleted_at')
                    ->where('organization_id',$imsOrganization->id)
                    ->get();
                if(count($orgOldAccountsWithCategory) > 0){
                    foreach ($orgOldAccountsWithCategory as $accountWithCategory){
                        $accountWithCategory->update([
                            'account_category_id'=>null,
                            'account_type_id'=>null,
                            'account_subtype_id'=>null
                        ]);
                    }
                    echo "Accounts with accounts group_id category ,type and subtype value set to null against organizations id ".$imsOrganization->id.". \r\n";
                }else{
                    echo "No accounts with accounts group_id with having category, type and subtype value against organizations id ".$imsOrganization->id.". \r\n";
                }
                $organizationOldAccounts = Account::withTrashed()->whereNotNull('account_group_id')
                    ->where('organization_id',$imsOrganization->id)->get();
                $ims_bms_pivot_table = ImsBmsAccountsPivot::where('organization_id',$imsOrganization->id)->get();
                if(count($ims_bms_pivot_table)>0){
                    foreach ($ims_bms_pivot_table as $imsBmsPivotTable){
                        //updating item table account if old account is used
                        $itemPurchaseAccount = Item::where('organization_id', $imsOrganization->id)
                            ->where('purchase_account_id', $imsBmsPivotTable->bms_account_id)->get();
                        if(count($itemPurchaseAccount) > 0){
                            foreach ($itemPurchaseAccount as $purchaseAccount){
                                $purchaseAccount->update(['purchase_account_id' => $imsBmsPivotTable->ims_account_id]);
                            }
                        }
                        $itemSaleAccount = Item::where('organization_id', $imsOrganization->id)
                            ->where('sales_account_id', $imsBmsPivotTable->bms_account_id)->get();
                        if(count($itemSaleAccount) > 0){
                            foreach ($itemSaleAccount as $saleAccount){
                                $saleAccount->update(['sales_account_id' => $imsBmsPivotTable->ims_account_id]);
                            }
                        }
                        $itemInventoryAccount = Item::where('organization_id', $imsOrganization->id)
                            ->where('inventory_account_id', $imsBmsPivotTable->bms_account_id)->get();
                        if(count($itemInventoryAccount) > 0){
                            foreach ($itemInventoryAccount as $inventoryAccount){
                                $inventoryAccount->update(['inventory_account_id' =>$imsBmsPivotTable->ims_account_id]);
                            }
                        }

                        //updating item adjustment table account if old account is used
                        $itemAdjustmentAccount = ItemAdjustment::where('organization_id', $imsOrganization->id)
                            ->where('account_id', $imsBmsPivotTable->bms_account_id)->get();
                        if(count($itemAdjustmentAccount) > 0){
                            foreach ($itemAdjustmentAccount as $adjustmentAccount){
                                $adjustmentAccount->update(['account_id' => $imsBmsPivotTable->ims_account_id]);
                            }
                        }

                        //updating PurchaseOrderItem table account if old account is used
                        $purchaseOrderItemAccount = DB::table('purchase_order_item_details')->where('organization_id', $imsOrganization->id)
                            ->where('account_id', $imsBmsPivotTable->bms_account_id)->get();
                        if(count($purchaseOrderItemAccount) > 0){
                            foreach ($purchaseOrderItemAccount as $purchaseItemAccount){
                                DB::table('purchase_order_item_details')->where('organization_id', $imsOrganization->id)
                                    ->where('id', $purchaseItemAccount->id)->update(['account_id' => $imsBmsPivotTable->ims_account_id]);
                            }
                        }

                        //updating Bill Item table account if old account is used
                        $billItemAccount = DB::table('bill_item_details')->where('organization_id', $imsOrganization->id)
                            ->where('account_id', $imsBmsPivotTable->bms_account_id)->get();
                        if(count($billItemAccount) > 0){
                            foreach ($billItemAccount as $billAccount){
                                DB::table('bill_item_details')->where('organization_id', $imsOrganization->id)
                                    ->where('id', $billAccount->id)->update(['account_id' => $imsBmsPivotTable->ims_account_id]);
                            }
                        }
                        $imsOrganization->update(['skip_mapping'=>false,'mapped_account_status' => 0]);
                        $imsBmsPivotTable->forceDelete();
                    }
                    echo "pivot table entries against organizations id ".$imsOrganization->id." deleted.\r\n";
                }else{
                    echo "No pivot table entries against organizations id ".$imsOrganization->id." found.\r\n";
                }
                Schema::disableForeignKeyConstraints();
                $journals = Journal::where('organization_id',$imsOrganization->id)->get();
                $journalEntries = JournalEntries::where('organization_id',$imsOrganization->id)->get();
                $journalDetails = JournalDetails::where('organization_id',$imsOrganization->id)->get();
                if(count($journalDetails) > 0){
                    foreach ($journalDetails as $journalDetail){
                        $journalDetail->forceDelete();
                    }
                    echo "Journal Details against organizations id ".$imsOrganization->id." deleted.\r\n";
                }else{
                    echo "Journal Details against organizations id ".$imsOrganization->id." not found.\r\n";
                }
                if(count($journalEntries) > 0){
                    foreach ($journalEntries as $journalEntry){
                        $journalEntry->forceDelete();
                    }
                    echo "Journal entries against organizations id ".$imsOrganization->id." deleted.\r\n";
                }else{
                    echo "Journal entries against organizations id ".$imsOrganization->id." not found.\r\n";
                }
                if(count($journals) > 0){
                    foreach ($journals as $journal){
                        $journal->forceDelete();
                    }
                    echo "Journal against organizations id ".$imsOrganization->id." deleted\r\n";
                }else{
                    echo "Journal against organizations id ".$imsOrganization->id." not found.\r\n";
                }
                Schema::enableForeignKeyConstraints();
                if(count($organizationOldAccounts)>0){

                    foreach ($organizationOldAccounts as $organizationOldAccount){
                        $organizationOldAccount->update(['deleted_at' => null]);
                    }

                    foreach ($organizationOldAccounts as $organizationOldAccount){
                        $organizationOldAccount->update(['deleted_at' => null]);
                        ImsBmsAccountsPivot::create([
                            'ims_account_id' => $organizationOldAccount->id,
                            'ims_account_title' => $organizationOldAccount->title,
                            'organization_id' => $imsOrganization->id
                        ]);
                    }
                    echo "Organization old accounts against organizations id ".$imsOrganization->id." added in pivot table\r\n";
                    echo "\r\n";
                }else{
                    echo "No Old Account Found against organizations id ".$imsOrganization->id." \r\n";
                    echo "\r\n";
                }
            }
        }

        // For BMS organization
        $bmsOrganizations = Organization::where('platform_type','["books"]')->get();
        if(count($bmsOrganizations) > 0){
            foreach ($bmsOrganizations as $bmsOrganization){
                $orgAccountwithNullPlatformTypess = Account::where('organization_id',$bmsOrganization->id)->get();

                if(count($orgAccountwithNullPlatformTypess) > 0 ){
                    foreach ($orgAccountwithNullPlatformTypess as $accountwithNullPlatformTypesss){
                        $accountwithNullPlatformTypesss->update(['platform_type' => '["books"]']);
                    }
                    echo "account platform updated ".$bmsOrganization->id." \r\n ";
                }

                $orgOldAccountsWithCategory = Account::whereNotNull('account_group_id')
                    ->whereNotNull('account_category_id')
                    ->whereNotNull('account_type_id')
                    ->whereNotNull('account_subtype_id')
                    ->whereNull('deleted_at')
                    ->where('organization_id',$bmsOrganization->id)
                    ->get();
                if(count($orgOldAccountsWithCategory) > 0){
                    foreach ($orgOldAccountsWithCategory as $accountWithCategory){
                        $accountWithCategory->update([
                            'account_group_id'=>null
                        ]);
                    }
                    echo "Accounts with accounts group_id category ,type and subtype value of account group id set to null against organizations id ".$bmsOrganization->id.". \r\n";
                }else{
                    echo "No accounts with accounts group_id with having category, type and subtype value against organizations id ".$bmsOrganization->id.". \r\n";
                }
                $organizationOldAccounts = Account::withTrashed()->whereNotNull('account_group_id')
                    ->where('organization_id',$bmsOrganization->id)->get();
                $ims_bms_pivot_table = ImsBmsAccountsPivot::where('organization_id',$bmsOrganization->id)->get();
                if(count($ims_bms_pivot_table)>0){
                    foreach ($ims_bms_pivot_table as $imsBmsPivotTable){
                        //updating item table account if old account is used
                        $itemPurchaseAccount = Item::where('organization_id', $bmsOrganization->id)
                            ->where('purchase_account_id', $imsBmsPivotTable->ims_account_id)->get();
                        if(count($itemPurchaseAccount) > 0){
                            foreach ($itemPurchaseAccount as $purchaseAccount){
                                $purchaseAccount->update(['purchase_account_id' => $imsBmsPivotTable->bms_account_id]);
                            }
                        }
                        $itemSaleAccount = Item::where('organization_id', $bmsOrganization->id)
                            ->where('sales_account_id', $imsBmsPivotTable->ims_account_id)->get();
                        if(count($itemSaleAccount) > 0){
                            foreach ($itemSaleAccount as $saleAccount){
                                $saleAccount->update(['sales_account_id' => $imsBmsPivotTable->bms_account_id]);
                            }
                        }
                        $itemInventoryAccount = Item::where('organization_id', $bmsOrganization->id)
                            ->where('inventory_account_id', $imsBmsPivotTable->ims_account_id)->get();
                        if(count($itemInventoryAccount) > 0){
                            foreach ($itemInventoryAccount as $inventoryAccount){
                                $inventoryAccount->update(['inventory_account_id' =>$imsBmsPivotTable->bms_account_id]);
                            }
                        }

                        //updating item adjustment table account if old account is used
                        $itemAdjustmentAccount = ItemAdjustment::where('organization_id', $bmsOrganization->id)
                            ->where('account_id', $imsBmsPivotTable->ims_account_id)->get();
                        if(count($itemAdjustmentAccount) > 0){
                            foreach ($itemAdjustmentAccount as $adjustmentAccount){
                                $adjustmentAccount->update(['account_id' => $imsBmsPivotTable->bms_account_id]);
                            }
                        }

                        //updating PurchaseOrderItem table account if old account is used
                        $purchaseOrderItemAccount = DB::table('purchase_order_item_details')->where('organization_id', $bmsOrganization->id)
                            ->where('account_id', $imsBmsPivotTable->ims_account_id)->get();
                        if(count($purchaseOrderItemAccount) > 0){
                            foreach ($purchaseOrderItemAccount as $purchaseItemAccount){
                                DB::table('purchase_order_item_details')->where('organization_id', $imsOrganization->id)
                                    ->where('id', $purchaseItemAccount->id)->update(['account_id' => $imsBmsPivotTable->bms_account_id]);
                            }
                        }

                        //updating Bill Item table account if old account is used
                        $billItemAccount = DB::table('bill_item_details')->where('organization_id', $bmsOrganization->id)
                            ->where('account_id', $imsBmsPivotTable->ims_account_id)->get();
                        if(count($billItemAccount) > 0){
                            foreach ($billItemAccount as $billAccount){
                                DB::table('bill_item_details')->where('organization_id', $imsOrganization->id)
                                    ->where('id', $billAccount->id)->update(['account_id' => $imsBmsPivotTable->bms_account_id]);
                            }
                        }
                        $bmsOrganization->update(['skip_mapping'=>false,'mapped_account_status' => 0]);
                        $imsBmsPivotTable->forceDelete();
                    }
                    echo "pivot table entries against organizations id ".$bmsOrganization->id." deleted.\r\n";
                }else{
                    echo "No pivot table entries against organizations id ".$bmsOrganization->id." found.\r\n";
                }
                Schema::disableForeignKeyConstraints();
                $journals = Journal::where('organization_id',$bmsOrganization->id)->get();
                $journalEntries = JournalEntries::where('organization_id',$bmsOrganization->id)->get();
                $journalDetails = JournalDetails::where('organization_id',$bmsOrganization->id)->get();
                if(count($journalDetails) > 0){
                    foreach ($journalDetails as $journalDetail){
                        $journalDetail->forceDelete();
                    }
                    echo "Journal Details against organizations id ".$bmsOrganization->id." deleted.\r\n";
                }else{
                    echo "Journal Details against organizations id ".$bmsOrganization->id." not found.\r\n";
                }
                if(count($journalEntries) > 0){
                    foreach ($journalEntries as $journalEntry){
                        $journalEntry->forceDelete();
                    }
                    echo "Journal entries against organizations id ".$bmsOrganization->id." deleted.\r\n";
                }else{
                    echo "Journal entries against organizations id ".$bmsOrganization->id." not found.\r\n";
                }
                if(count($journals) > 0){
                    foreach ($journals as $journal){
                        $journal->forceDelete();
                    }
                    echo "Journal against organizations id ".$bmsOrganization->id." deleted\r\n";
                }else{
                    echo "Journal against organizations id ".$bmsOrganization->id." not found.\r\n";
                }
                Schema::enableForeignKeyConstraints();
                if(count($organizationOldAccounts)>0){

                    foreach ($organizationOldAccounts as $organizationOldAccount){
                        $organizationOldAccount->update(['deleted_at' => null]);
                    }

                    foreach ($organizationOldAccounts as $organizationOldAccount){
                        $organizationOldAccount->update(['deleted_at' => null]);
                        ImsBmsAccountsPivot::create([
                            'bms_account_id' => $organizationOldAccount->id,
                            'bms_account_title' => $organizationOldAccount->title,
                            'organization_id' => $bmsOrganization->id
                        ]);
                    }
                    echo "Organization old accounts against organizations id ".$bmsOrganization->id." added in pivot table\r\n";
                    echo "\r\n";
                }else{
                    echo "No Old Account Found against organizations id ".$bmsOrganization->id." \r\n";
                    echo "\r\n";
                }
            }
        }

        // For SHARED Organization
        $sharedOrganizations = Organization::where('platform_type','["ims","books"]')->get();
        if(count($sharedOrganizations) > 0){
            foreach ($sharedOrganizations as $sharedOrganization){
                $orgAccountwithNullPlatformTypes = Account::where('organization_id',$sharedOrganization->id)->get();

                if(count($orgAccountwithNullPlatformTypes) >0 ){
                    foreach ($orgAccountwithNullPlatformTypes as $accountwithNullPlatformType){
                        $accountwithNullPlatformType->update(['platform_type' => '["ims","books"]']);
                    }
                    echo "account platform updated ".$sharedOrganization->id." \r\n ";
                }
                $orgOldAccountsWithCategory = Account::whereNotNull('account_group_id')
                    ->whereNotNull('account_category_id')
                    ->whereNotNull('account_type_id')
                    ->whereNotNull('account_subtype_id')
                    ->whereNull('deleted_at')
                    ->where('organization_id',$sharedOrganization->id)
                    ->get();

                if(count($orgOldAccountsWithCategory) > 0){
                    foreach ($orgOldAccountsWithCategory as $accountWithCategory){
                        $accountWithCategory->update([
                            'account_category_id'=>null,
                            'account_type_id'=>null,
                            'account_subtype_id'=>null
                        ]);
                    }
                    echo "Accounts with accounts group_id category ,type and subtype value set to null against organizations id ".$sharedOrganization->id.". \r\n";
                }else{
                    echo "No accounts with accounts group_id with having category, type and subtype value against organizations id ".$sharedOrganization->id.". \r\n";
                }
                $organizationOldAccounts = Account::withTrashed()->whereNotNull('account_group_id')->where('organization_id',$sharedOrganization->id)->get();
                $ims_bms_pivot_table = ImsBmsAccountsPivot::where('organization_id',$sharedOrganization->id)->get();
                if(count($ims_bms_pivot_table)>0){
                    foreach ($ims_bms_pivot_table as $imsBmsPivotTable){
                        if($sharedOrganization->created_by_platform == 'ims'){
                            $oldAccountID=$imsBmsPivotTable->ims_account_id;
                            $newAccountID=$imsBmsPivotTable->bms_account_id;
                        }else{
                            $oldAccountID=$imsBmsPivotTable->bms_account_id;
                            $newAccountID=$imsBmsPivotTable->ims_account_id;
                        }
                        //updating item table account if old account is used
                        $itemPurchaseAccount = Item::where('organization_id', $imsOrganization->id)
                            ->where('purchase_account_id', $newAccountID)->get();
                        if(count($itemPurchaseAccount) > 0){
                            foreach ($itemPurchaseAccount as $purchaseAccount){
                                $purchaseAccount->update(['purchase_account_id' => $oldAccountID]);
                            }
                        }
                        $itemSaleAccount = Item::where('organization_id', $imsOrganization->id)
                            ->where('sales_account_id', $newAccountID)->get();
                        if(count($itemSaleAccount) > 0){
                            foreach ($itemSaleAccount as $saleAccount){
                                $saleAccount->update(['sales_account_id' => $oldAccountID]);
                            }
                        }
                        $itemInventoryAccount = Item::where('organization_id', $imsOrganization->id)
                            ->where('inventory_account_id', $newAccountID)->get();
                        if(count($itemInventoryAccount) > 0){
                            foreach ($itemInventoryAccount as $inventoryAccount){
                                $inventoryAccount->update(['inventory_account_id' =>$oldAccountID]);
                            }
                        }

                        //updating item adjustment table account if old account is used
                        $itemAdjustmentAccount = ItemAdjustment::where('organization_id', $imsOrganization->id)
                            ->where('account_id', $newAccountID)->get();
                        if(count($itemAdjustmentAccount) > 0){
                            foreach ($itemAdjustmentAccount as $adjustmentAccount){
                                $adjustmentAccount->update(['account_id' => $oldAccountID]);
                            }
                        }

                        //updating PurchaseOrderItem table account if old account is used
                        $purchaseOrderItemAccount = DB::table('purchase_order_item_details')->where('organization_id', $imsOrganization->id)
                            ->where('account_id', $newAccountID)->get();
                        if(count($purchaseOrderItemAccount) > 0){
                            foreach ($purchaseOrderItemAccount as $purchaseItemAccount){
                                DB::table('purchase_order_item_details')->where('organization_id', $imsOrganization->id)
                                    ->where('id', $purchaseItemAccount->id)->update(['account_id' => $oldAccountID]);
                            }
                        }

                        //updating Bill Item table account if old account is used
                        $billItemAccount = DB::table('bill_item_details')->where('organization_id', $imsOrganization->id)
                            ->where('account_id', $newAccountID)->get();
                        if(count($billItemAccount) > 0){
                            foreach ($billItemAccount as $billAccount){
                                DB::table('bill_item_details')->where('organization_id', $imsOrganization->id)
                                    ->where('id', $billAccount->id)->update(['account_id' => $oldAccountID]);
                            }
                        }
                        $sharedOrganization->update(['skip_mapping'=>false,'mapped_account_status' => 0]);
                        $imsBmsPivotTable->forceDelete();
                    }
                    echo "pivot table entries against organizations id ".$sharedOrganization->id." deleted.\r\n";
                }else{
                    echo "No pivot table entries against organizations id ".$sharedOrganization->id." found.\r\n";
                }
                Schema::disableForeignKeyConstraints();
                $journals = Journal::where('organization_id',$sharedOrganization->id)->get();
                $journalEntries = JournalEntries::where('organization_id',$sharedOrganization->id)->get();
                $journalDetails = JournalDetails::where('organization_id',$sharedOrganization->id)->get();
                if(count($journalDetails) > 0){
                    foreach ($journalDetails as $journalDetail){
                        $journalDetail->forceDelete();
                    }
                    echo "Journal Details against organizations id ".$sharedOrganization->id." deleted.\r\n";
                }else{
                    echo "Journal Details against organizations id ".$sharedOrganization->id." not found.\r\n";
                }
                if(count($journalEntries) > 0){
                    foreach ($journalEntries as $journalEntry){
                        $journalEntry->forceDelete();
                    }
                    echo "Journal entries against organizations id ".$sharedOrganization->id." deleted.\r\n";
                }else{
                    echo "Journal entries against organizations id ".$sharedOrganization->id." not found.\r\n";
                }
                if(count($journals) > 0){
                    foreach ($journals as $journal){
                        $journal->forceDelete();
                    }
                    echo "Journal against organizations id ".$sharedOrganization->id." deleted\r\n";
                }else{
                    echo "Journal against organizations id ".$sharedOrganization->id." not found.\r\n";
                }
                Schema::enableForeignKeyConstraints();
                if(count($organizationOldAccounts)>0){
                    foreach ($organizationOldAccounts as $organizationOldAccount){
                        $organizationOldAccount->update(['deleted_at' => null]);
                    }
                    foreach ($organizationOldAccounts as $organizationOldAccount){
                        if($sharedOrganization->created_by_platform == 'books') {
                            ImsBmsAccountsPivot::create([
                                'bms_account_id' => $organizationOldAccount->id,
                                'bms_account_title' => $organizationOldAccount->title,
                                'organization_id' => $sharedOrganization->id
                            ]);
                        }else {
                            ImsBmsAccountsPivot::create([
                                'ims_account_id' => $organizationOldAccount->id,
                                'ims_account_title' => $organizationOldAccount->title,
                                'organization_id' => $sharedOrganization->id
                            ]);
                        }
                    }
                    echo "Organization old accounts against organizations id ".$sharedOrganization->id." added in pivot table\r\n";
                    echo "\r\n";
                }else{
                    echo "No Old Account Found against organizations id ".$sharedOrganization->id." \r\n";
                    echo "\r\n";
                }
            }
        }
        DB::commit();
    }
}
