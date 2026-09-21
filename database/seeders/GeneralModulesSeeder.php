<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use Illuminate\Database\Seeder;
use DB;

class
GeneralModulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $itemGM = GeneralModules::where(['slug' => 'item'])->first();
        if(!$itemGM){
            DB::table('general_modules')->insert([
                'name' => 'Item',
                'slug' => 'item',
                'status' => 1,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $contactGM = GeneralModules::where(['slug' => 'contact'])->first();
        if(!$contactGM) {
            DB::table('general_modules')->insert([
                'name' => 'Contact',
                'slug' => 'contact',
                'status' => 1,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $estGM = GeneralModules::where(['slug' => 'estimates'])->first();
        if(!$estGM) {
            DB::table('general_modules')->insert([
                'name' => 'Estimates',
                'slug' => 'estimates',
                'status' => 1,
                'active' => 1,
                'module_type' => 'books',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
//        $expGM = GeneralModules::where(['slug' => 'expense'])->first();
//        if(!$expGM) {
//            DB::table('general_modules')->insert([
//                'name' => 'Expense',
//                'slug' => 'expense',
//                'status' => 0,
//                'active' => 0,
//                'module_type' => 'expense',
//                'created_by' => null,
//                'platform_type' => config('app.platform_type'),
//            ]);
//        }
        $invGM = GeneralModules::where(['slug' => 'invoices'])->first();
        if(!$invGM){
        DB::table('general_modules')->insert([
            'name' => 'Invoices',
            'slug' => 'invoices',
            'status' => 0,
            'active' => 1,
            'module_type' => 'shared',
            'created_by' => null,
            'platform_type' => config('app.platform_type'),
        ]);
        }
//        $soGM = GeneralModules::where(['slug' => 'sales-order'])->first();
//        if(!$soGM) {
//            DB::table('general_modules')->insert([
//                'name' => 'Sales Order',
//                'slug' => 'sales-order',
//                'status' => 0,
//                'active' => 1,
//                'module_type' => 'shared',
//                'created_by' => null,
//                'platform_type' => config('app.platform_type'),
//            ]);
//        }
        $prGM = GeneralModules::where(['slug' => 'payment-received'])->first();
        if(!$prGM){
            DB::table('general_modules')->insert([
                'name' => 'Payment Received',
                'slug' => 'payment-received',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
//        $poGM = GeneralModules::where(['slug' => 'purchase-order'])->first();
//        if(!$poGM) {
//            DB::table('general_modules')->insert([
//                'name' => 'Purchase Order',
//                'slug' => 'purchase-order',
//                'status' => 0,
//                'active' => 1,
//                'module_type' => 'shared',
//                'created_by' => null,
//                'platform_type' => config('app.platform_type'),
//            ]);
//        }
        $billsGM = GeneralModules::where(['slug' => 'bills'])->first();
        if(!$billsGM) {
            DB::table('general_modules')->insert([
                'name' => 'Bills',
                'slug' => 'bills',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
//        $pkgGM = GeneralModules::where(['slug' => 'package'])->first();
//        if(!$pkgGM){
//            DB::table('general_modules')->insert([
//                'name' => 'Package',
//                'slug' => 'package',
//                'status' => 0,
//                'active' => 0,
//                'module_type' => 'shared',
//                'created_by' => null,
//                'platform_type' => config('app.platform_type'),
//            ]);
//        }
        $cnGM = GeneralModules::where(['slug' => 'credit-notes'])->first();
        if(!$cnGM) {
            DB::table('general_modules')->insert([
                'name' => 'Credit Notes',
                'slug' => 'credit-notes',
                'status' => 0,
                'active' => 0,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
//        $rinvGM = GeneralModules::where(['slug' => 'recurring-invoices'])->first();
//        if(!$rinvGM) {
//            DB::table('general_modules')->insert([
//                'name' => 'Recurring Invoices',
//                'slug' => 'recurring-invoices',
//                'status' => 0,
//                'active' => 1,
//                'module_type' => 'books',
//                'created_by' => null,
//                'platform_type' => config('app.platform_type'),
//            ]);
//        }
//        $rbGM = GeneralModules::where(['slug' => 'recurring-bills'])->first();
//        if(!$rbGM) {
//            DB::table('general_modules')->insert([
//                'name' => 'Recurring Bills',
//                'slug' => 'recurring-bills',
//                'status' => 0,
//                'active' => 1,
//                'module_type' => 'books',
//                'created_by' => null,
//                'platform_type' => config('app.platform_type'),
//            ]);
//        }
        $bpGM = GeneralModules::where(['slug' => 'bill-payments'])->first();
        if(!$bpGM) {
            DB::table('general_modules')->insert([
                'name' => 'Bill Payments',
                'slug' => 'bill-payments',
                'status' => 0,
                'active' => 1,
                'module_type' => 'books',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $accountGM = GeneralModules::where(['slug' => 'accounts'])->first();
        if(!$accountGM) {
            DB::table('general_modules')->insert([
                'name' => 'Chart of accounts ',
                'slug' => 'accounts',
                'status' => 1,
                'active' => 1,
                'module_type' => 'books',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }else{
            $accountGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
    }
}
