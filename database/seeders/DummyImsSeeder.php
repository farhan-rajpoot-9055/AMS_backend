<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Account\Account;
use DB;

class DummyImsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('items')->insert([
            [

            'name' => 'iphone X',
            'sku' => 'a12',
            'unit' => 'kg',
            'upc' => '01234567890',
            'mpn' => '7PK1781',
            'ean' => '4011200296908',
            'isbn' => 'B00005N5PF',
            'type' => 'goods',
            'opening_stock_value' => 700,
            'purchase_unit_price' => 700,
            'purchase_description' => 'iPhone 8 introduces an all‑new glass design.',
            'sales_unit_price' => 799,
            'sales_description' => 'iPhone 8 introduces an all‑new glass design. The world’s most popular camera, now even better.',
            'manufacturer' => null,
            'images' => json_encode(['item-image/1/$2y$10$x9ZMlcobJxaG9zDwiPOPtOE8JN1GsnpYJX5UjWIgA0ZVuCNFX8ENa.jpeg']),
            'reorder_level' => null,
            'is_active' => 1,
            'inventory_type' => 'inventory',
            'purchase_account_id' => 3,
            'sales_account_id' => 1,
            'tax_id' => null,
            'platform_type' => 'ims',
            'vendor_id' => 1,
            'created_by' => 1,
            'organization_id' => 1,
        ],[

            'name' => 'Nexus 5X',
            'sku' => 'a13',
            'unit' => 'lit',
            'upc' => '01634567875',
            'mpn' => '9NX1781',
            'ean' => '2011200296785',
            'isbn' => 'C50005N5PF',
            'type' => 'goods',
            'opening_stock_value' => 700,
            'purchase_unit_price' => 170,
            'purchase_description' => 'Your Nexus is quicker and more secure with a fingerprint sensor. ',
            'sales_unit_price' => 200,
            'sales_description' => 'Your Nexus is quicker and more secure with a fingerprint sensor. ',
            'manufacturer' => null,
            'images' => json_encode(['item-image/1/$2y$10$3NLRvZ3ysSWSWJX/2V9tOBdk6YYxDEYHwr2h/qm039fA2EE7rLx2.jpeg']),
            'reorder_level' => null,
            'is_active' => 1,
            'inventory_type' => 'inventory',
            'purchase_account_id' => 4,
            'sales_account_id' => 2,
            'tax_id' => null,
            'platform_type' => 'ims',
            'vendor_id' => 1,
            'created_by' => 1,
            'organization_id' => 1,
        ],[

            'name' => 'iPad Pro',
            'sku' => 'a14',
            'unit' => 'pound',
            'upc' => '156534567875',
            'mpn' => '6JX1781',
            'ean' => '5511200296723',
            'isbn' => 'B80005N5SX',
            'type' => 'goods',
            'opening_stock_value' => 700,
            'purchase_unit_price' => 650,
            'purchase_description' => 'No matter the task, the new iPad Pro is up to it — and then some.',
            'sales_unit_price' => 700,
            'sales_description' => 'No matter the task, the new iPad Pro is up to it — and then some.',
            'manufacturer' => null,
            'images' => '[]',
            'reorder_level' => null,
            'is_active' => 1,
            'inventory_type' => 'inventory',
            'purchase_account_id' => 4,
            'sales_account_id' => 1,
            'tax_id' => null,
            'platform_type' => 'ims',
            'vendor_id' => 1,
            'created_by' => 1,
            'organization_id' => 1,
                ]
        ]);

        DB::table('contacts')->insert([
            [

            'salutation' => 'Mr.',
            'first_name' => 'T',
            'last_name' => 'J Group',
            'display_name' => 'T J Group',
            'company_name' => 'T J Group',
            'email' => 'tanjil.ahsan@see.biz',
            'tax_payable' => 1,
            'is_active' => 1,
            'currency_id' => 1,
            'contact_type_id' => 1,
            'platform_type' => 'ims',
            'created_by' => 1,
            'organization_id' => 1
        ],[

            'salutation' => 'Mr.',
            'first_name' => 'Mahmood',
            'last_name' => 'Inc',
            'display_name' => 'Mahmood Inc.',
            'company_name' => 'Mahmood Inc.',
            'email' => 'anik@seebiz.com',
            'tax_payable' => 1,
            'is_active' => 1,
            'currency_id' => 1,
            'contact_type_id' => 1,
            'platform_type' => 'ims',
            'created_by' => 1,
            'organization_id' => 1
        ]
        ]);
    }
}
