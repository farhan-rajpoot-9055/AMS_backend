<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use Illuminate\Database\Seeder;
use DB;

class CreateGeneralModulesForBooks3OnlySeeder extends Seeder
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
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }
        $itemGroupGM = GeneralModules::where(['slug' => 'item-group'])->first();
        if(!$itemGroupGM) {
            DB::table('general_modules')->insert([
                'name' => 'Item Group',
                'slug' => 'item-group',
                'status' => 1,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $itemGroupGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $itemAdjGM = GeneralModules::where(['slug' => 'item-adjustment'])->first();
        if(!$itemAdjGM) {
            DB::table('general_modules')->insert([
                'name' => 'Item Adjustment',
                'slug' => 'item-adjustment',
                'status' => 1,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $itemAdjGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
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
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }
        $estGM = GeneralModules::where(['slug' => 'estimates'])->first();
        if(!$estGM) {
            DB::table('general_modules')->insert([
                'name' => 'Estimates',
                'slug' => 'estimates',
                'status' => 1,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $estGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $expGM = GeneralModules::where(['slug' => 'expense'])->first();
        if(!$expGM) {
            DB::table('general_modules')->insert([
                'name' => 'Expense',
                'slug' => 'expense',
                'status' => 0,
                'active' => 1,
                'module_type' => 'expense',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $expGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $invGM = GeneralModules::where(['slug' => 'invoices'])->first();
        if(!$invGM){
            DB::table('general_modules')->insert([
                'name' => 'Invoices',
                'slug' => 'invoices',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $invGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $soGM = GeneralModules::where(['slug' => 'sales-order'])->first();
        if(!$soGM) {
            DB::table('general_modules')->insert([
                'name' => 'Sales Order',
                'slug' => 'sales-order',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $soGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $prGM = GeneralModules::where(['slug' => 'payment-received'])->first();
        if(!$prGM){
            DB::table('general_modules')->insert([
                'name' => 'Payment Received',
                'slug' => 'payment-received',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $prGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $poGM = GeneralModules::where(['slug' => 'purchase-order'])->first();
        if(!$poGM) {
            DB::table('general_modules')->insert([
                'name' => 'Purchase Order',
                'slug' => 'purchase-order',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $poGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $billsGM = GeneralModules::where(['slug' => 'bills'])->first();
        if(!$billsGM) {
            DB::table('general_modules')->insert([
                'name' => 'Bills',
                'slug' => 'bills',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $billsGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $pkgGM = GeneralModules::where(['slug' => 'package'])->first();
        if(!$pkgGM){
            DB::table('general_modules')->insert([
                'name' => 'Package',
                'slug' => 'package',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $pkgGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $cnGM = GeneralModules::where(['slug' => 'credit-notes'])->first();
        if(!$cnGM) {
            DB::table('general_modules')->insert([
                'name' => 'Credit Notes',
                'slug' => 'credit-notes',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $cnGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $srGM = GeneralModules::where(['slug' => 'sales-return'])->first();
        if(!$srGM) {
            DB::table('general_modules')->insert([
                'name' => 'Sales Return',
                'slug' => 'sales-return',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $srGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $rbGM = GeneralModules::where(['slug' => 'return-receive'])->first();
        if(!$rbGM) {
            DB::table('general_modules')->insert([
                'name' => 'Return Receive',
                'slug' => 'return-receive',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $rbGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $bpGM = GeneralModules::where(['slug' => 'bill-payments'])->first();
        if(!$bpGM) {
            DB::table('general_modules')->insert([
                'name' => 'Bill Payments',
                'slug' => 'bill-payments',
                'status' => 0,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $bpGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
        $accountGM = GeneralModules::where(['slug' => 'accounts'])->first();
        if(!$accountGM) {
            DB::table('general_modules')->insert([
                'name' => 'Chart of accounts ',
                'slug' => 'accounts',
                'status' => 1,
                'active' => 1,
                'module_type' => 'shared',
                'created_by' => null,
                'platform_type' =>config('app.sharedImsBooks'),
            ]);
        }else{
            $accountGM->update([
                'module_type' => 'shared',
                'platform_type' => config('app.sharedImsBooks'),
            ]);
        }
    }
}
