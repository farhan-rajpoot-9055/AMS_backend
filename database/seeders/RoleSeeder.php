<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use Illuminate\Support\Carbon;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       
       
        $admin= DB::table('roles')->where('name','Admin')->get();
        $user= DB::table('roles')->where('name','User')->get();
        $role = $admin->merge($user);
        $length = count($role);
        if($length == 0){
        
        DB::table('roles')->insert([
            [
                'name' => 'Admin',
                'type' => 'admin',
                'permissions' => '{"superAccess": true}',
                'platform_type' => config('app.platform_type'),
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'User',
                'type' => 'user',
                'permissions' => '{"TaxEdit":false,"TaxView":false,"BillEdit":false,"BillView":true,"ItemEdit":false,"ItemView":true,"RoleEdit":false,"RoleView":false,"UserEdit":false,"UserView":false,"TaxCreate":false,"TaxDelete":false,"BillCreate":true,"BillDelete":false,"InviteEdit":false,"InviteView":false,"ItemCreate":true,"ItemDelete":false,"RoleCreate":false,"RoleDelete":false,"UserDelete":false,"AccountEdit":false,"AccountView":false,"ContactEdit":false,"ContactView":true,"InvoiceEdit":false,"InvoiceView":true,"PackageEdit":false,"PackageView":false,"ReceiveEdit":false,"ReceiveView":false,"CurrencyEdit":false,"CurrencyView":false,"InviteCreate":false,"InviteDelete":false,"ShipmentEdit":false,"ShipmentView":false,"AccountCreate":false,"AccountDelete":false,"ContactCreate":false,"ContactDelete":false,"InvoiceCreate":true,"InvoiceDelete":false,"PackageCreate":false,"PackageDelete":false,"ReceiveCreate":false,"ReceiveDelete":false,"WarehouseEdit":false,"WarehouseView":false,"CurrencyCreate":false,"CurrencyDelete":false,"PreferenceEdit":false,"PreferenceView":false,"SalesOrderEdit":false,"SalesOrderView":false,"ShipmentCreate":false,"ShipmentDelete":false,"WarehouseCreate":false,"WarehouseDelete":false,"OrganizationEdit":false,"OrganizationView":true,"SalesOrderCreate":false,"SalesOrderDelete":false,"DashboardBillView":false,"PaymentRecordEdit":false,"PaymentRecordView":false,"PurchaseOrderEdit":false,"PurchaseOrderView":true,"ItemAdjustmentEdit":false,"ItemAdjustmentView":false,"OrganizationCreate":true,"OrganizationDelete":false,"InventoryReportView":false,"PaymentRecordCreate":false,"PaymentRecordDelete":false,"PurchaseOrderCreate":true,"PurchaseOrderDelete":false,"DashboardInvoiceView":false,"ItemAdjustmentCreate":false,"ItemAdjustmentDelete":false,"SalesOrderReportView":false,"DashboardOverviewView":false,"DashboardInventoryView":false,"PurchaseOrderReportView":true,"DashboardSalesOrdersView":false,"InvoicePaymentRecordEdit":false,"InvoicePaymentRecordView":true,"InvoicePaymentRecordCreate":true,"InvoicePaymentRecordDelete":false,"DashboardPurchaseOrdersView":false,"DashboardTopSellingItemsView":false,"DashboardSalesOrderSummaryView":false,"PaymentMethodCreate":false,"PaymentMethodView":false,"PaymentMethodEdit":false,"PaymentMethodDelete":false,"PaymentModeView":false,"PaymentModeCreate":false,"PaymentModeEdit":false,"PaymentModeDelete":false,"ItemGroupView":true,"ItemGroupCreate":true,"ItemGroupEdit":true,"ItemGroupDelete":true}',
                'platform_type' => config('app.platform_type'),
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ]

        ]);
    }
}
}
