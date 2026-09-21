<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;

use App\Models\Account\TypeForAccountMapping;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\AccountCategory;

class TypeForAccountMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */

    public function run(){
        $accountTypes = [
            [
                'name' => 'Tips account',
                'slug' => 'tips-account',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 0
            ],[
                'name' => 'Discount account',
                'admin_name' => 'Sales Discount account',
                'slug' => 'sales-discount',
                'is_active' => 1,
                'drop_building_subtype' => 'Discounts/Refunds Given',
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 1
            ],[
                'name' => 'Sales return',
                'slug' => 'sales-return',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 0
            ],[
                'name' => 'Sales shipping',
                'slug' => 'sales-shipping',
                'is_active' => 1,
                'drop_building_subtype' => 'Other Primary Income',
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 1
            ],[
                'name' => 'Unearned revenue',
                'slug' => 'unearned-revenue',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 0
            ],[
                'name' => 'Unbilled sales',
                'slug' => 'unbilled-sales',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 0
            ],[
                'name' => 'Unbilled receivables',
                'slug' => 'unbilled-receivables',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 0
            ],[
                'name' => 'Unbilled payable',
                'slug' => 'unbilled-payable',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'purchases',
                'for_organization' => 0
            ],[
                'name' => 'Purchase shipping',
                'slug' => 'purchase-shipping',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'purchases',
                'for_organization' => 0
            ],[
                'name' => 'Prepayment',
                'slug' => 'prepayment',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'purchases',
                'for_organization' => 0
            ],[
                'name' => 'Accounts Receivable',
                'admin_name' => 'Accounts Receivable control account',
                'slug' => 'accounts-receivable',
                'is_active' => 1,
                'drop_building_subtype' => 'Accounts Receivable (A/R)',
                'created_by' => null,
                'type' => 'ar/ap',
                'for_organization' => 1,
                'disabled_for_organization' => 1,
            ],[
                'name' => 'Accounts Payable',
                'admin_name' => 'Accounts Payable control account',
                'slug' => 'accounts-payable',
                'drop_building_subtype' => 'Accounts Payable (A/P)',
                'is_active' => 1,
                'created_by' => null,
                'type' => 'ar/ap',
                'for_organization' => 1,
                'disabled_for_organization' => 1,
            ],[
                'name' => 'Inventory adjustment',
                'slug' => 'inventory-adjustment',
                'is_active' => 0,
                'created_by' => null,
                'type' => 'inventory',
                'for_organization' => 0
            ],[
                'name' => 'Opening Balance Equity account',
                'slug' => 'opening-balance-equity-account',
                'is_active' => 1,
                'drop_building_subtype' => 'Opening Balance Equity',
                'created_by' => null,
                'type' => 'opening balance',
                'for_organization' => 1
            ],[
                'name' => 'Purchase return',
                'slug' => 'purchase-return',
                'is_active' => 0,
                'created_by' => null,
                'type' => '',
                'for_organization' => 0
            ],[
                'name' => 'Inventory Product Asset account',
                'slug' => 'inventory-product-asset-account',
                'is_active' => 1,
                'drop_building_subtype' => 'Inventory',
                'created_by' => null,
            ],[
                'name' => 'Inventory Product Sales account',
                'slug' => 'inventory-product-sales-account',
                'is_active' => 1,
                'drop_building_subtype' => 'Sales of Product Income',
                'created_by' => null,
            ],[
                'name' => 'Inventory Product Expense account',
                'slug' => 'inventory-product-expense-account',
                'is_active' => 1,
                'drop_building_subtype' => 'Supplies & Materials - COGS',
                'created_by' => null,
            ],[
                'name' => 'Deposit account',
                'slug' => 'deposit-account',
                'is_active' => 1,
                'drop_building_subtype' => 'Undeposited Funds',
                'created_by' => null,
            ],[
                'name' => 'Fixed Assets',
                'slug' => 'fixed-assets',
                'is_active' => 1,
                'drop_building_subtype' => '',
                'created_by' => null,
                'type' => 'fixed assets',
                'for_organization' => 0
            ],[
                'name' => 'Rounding & adjustment',
                'admin_name' => 'Purchase rounding & adjustment',
                'slug' => 'purchase-adjustment',
                'is_active' => 1,
                'drop_building_subtype' => 'Other Miscellaneous Expense',
                'created_by' => null,
                'type' => 'purchases',
                'for_organization' => 1
            ],[
                'name' => 'Rounding & adjustment',
                'admin_name' => 'Sales rounding & adjustment',
                'slug' => 'sales-adjustment',
                'is_active' => 1,
                'drop_building_subtype' => 'Other Miscellaneous Income',
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 1
            ],[
                'name' => 'Sales Tax',
                'slug' => 'sales-tax',
                'is_active' => 1,
                'drop_building_subtype' => 'Sales Tax Payable',
                'created_by' => null,
                'type' => 'sales',
                'for_organization' => 1
            ],[
                'name' => 'Purchase Tax',
                'slug' => 'purchase-tax',
                'is_active' => 1,
                'drop_building_subtype' => 'Purchase/Input tax',
                'created_by' => null,
                'type' => 'purchases',
                'for_organization' => 1
            ],[
                'name' => 'Discount account',
                'admin_name' => 'Purchase Discount account',
                'slug' => 'purchase-discount',
                'is_active' => 1,
                'drop_building_subtype' => 'Discounts Received',
                'created_by' => null,
                'type' => 'purchases',
                'for_organization' => 1
            ],[
                'name' => 'Bill Payments account',
                'slug' => 'bill-payments-account',
                'is_active' => 1,
                'drop_building_category' => 'Assets',
                'drop_building_type' => 'Banks',
                'created_by' => null,
                'type' => 'bill payments',
                'for_organization' => 1
            ],[
                'name' => 'Payment Receipt account',
                'slug' => 'payment-receipt-account',
                'is_active' => 1,
                'drop_building_category' => 'Assets',
                'drop_building_type' => 'Banks',
                'created_by' => null,
                'type' => 'payment receipt',
                'for_organization' => 1
            ]
        ];
        $i = 0;
        foreach($accountTypes as $accountType){
            $i++;
            $accountType_available = TypeForAccountMapping::where(['slug' => $accountType['slug']])->first();
            if(!$accountType_available) {
                if(isset($accountType['drop_building_category']) && $accountType['drop_building_category']){
                    $dropBuildingId = AccountCategory::where('name', $accountType['drop_building_category'])->first();
                    if($dropBuildingId){
                        $accountType['drop_building_category_id'] = $dropBuildingId->id;
                    }
                }
                if(isset($accountType['drop_building_type']) && $accountType['drop_building_type']) {
                    $dropBuildingId = AccountType::where('name', $accountType['drop_building_type'])->first();
                    if ($dropBuildingId) {
                        $accountType['drop_building_type_id'] = $dropBuildingId->id;

                    }
                }
                if(isset($accountType['drop_building_subtype']) && $accountType['drop_building_subtype']) {
                    $dropBuildingId = AccountSubType::where('name', $accountType['drop_building_subtype'])->first();
                    if ($dropBuildingId) {
                        $accountType['drop_building_subtype_id'] = $dropBuildingId->id;
                    }
                }
                TypeForAccountMapping::create([
                    'name' => $accountType['name'],
                    'slug' => $accountType['slug'],
                    'type' => isset($accountType['type']) ? $accountType['type'] : null,
                    'for_organization' => isset($accountType['for_organization']) ? $accountType['for_organization'] : 0,
                    'drop_building_category_id' => isset($accountType['drop_building_category_id']) ? $accountType['drop_building_category_id'] : null,
                    'drop_building_type_id' => isset($accountType['drop_building_type_id']) ? $accountType['drop_building_type_id'] : null,
                    'drop_building_subtype_id' => isset($accountType['drop_building_subtype_id']) ? $accountType['drop_building_subtype_id'] : null,
                    'disabled_for_organization' => isset($accountType['disabled_for_organization']) ? $accountType['disabled_for_organization'] : 0,
                    'is_active' => $accountType['is_active'],
                    'created_by' => $accountType['created_by']
                ]);
                echo $accountType['name']." Account Type for mapping created. \r\n";
            }else{
                $accountType_available->update([
                    'name' => $accountType['name'],
                    'type' => isset($accountType['type']) ? $accountType['type'] : null,
                    'for_organization' => isset($accountType['for_organization']) ? $accountType['for_organization'] : 0,
                    'disabled_for_organization' => isset($accountType['disabled_for_organization']) ? $accountType['disabled_for_organization'] : 0,
                ]);
                echo $accountType['name']." Account Type for mapping found. \r\n";
            }
        }
    }
}
