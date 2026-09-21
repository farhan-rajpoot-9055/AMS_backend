<?php

namespace Database\Seeders;

use App\Models\TableSettings\GeneralTableSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeneralTableSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $itemGTS = GeneralTableSettings::where(['slug' => 'item'])->first();
        if(!$itemGTS){
            GeneralTableSettings::create([
                'module_name' => 'Item',
                'slug' => 'item',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Product name","width": "23%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "name","show_status": true,"default": true,"is_lockable": true},{ "name": "Action", "width": "2%", "sort_order": 2, "slug": "action" },{"name": "SKU","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 3,"slug": "sku","show_status": true,"default": false,"is_lockable": true},{"name": "Type","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "inventory_type","show_status": true,"default": false,"is_lockable": true},{"name": "Sales Price","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "sales_unit_price","show_status": true,"default": false,"is_lockable": false},{"name": "Cost","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 6,"slug": "purchase_unit_price","show_status": true,"default": false,"is_lockable": false},{"name": "Category","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 7,"slug": "category","show_status": true,"default": false,"is_lockable": false},{"name": "Quantity on Hand (QOH)","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 8,"slug": "quantity_on_hand","show_status": true,"default": false,"is_lockable": false},{"name": "Reorder Point / Reorder","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 9,"slug": "reorder_level","show_status": true,"default": false,"is_lockable": false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        //For Future Use
        $customerGTS = GeneralTableSettings::where(['slug' => 'customer'])->first();
        if(!$customerGTS) {
            GeneralTableSettings::create([
                'module_name' => 'Customer',
                'slug' => 'customer',
                'status' => 1,
                'preferences' => '[{ "name": "Selection", "width": "2%", "sort_order": 0, "slug": "selection" },{"name": "Display/Company name","width": "28.5%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "display_name","show_status": true,"default": true,"is_lockable": true},{ "name": "Action", "width": "2%", "sort_order": 2, "slug": "action" },{"name": "Phone","width": "25%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 3,"slug": "work_phone","show_status": true,"default": false,"is_lockable": true},{"name": "Email","width": "25%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "email","show_status": true,"default": false,"is_lockable": true},{"name": "Current Balance","width": "18%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "receivable","show_status": true,"default": false,"is_lockable": false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }

        $supplierGTS = GeneralTableSettings::where(['slug' => 'supplier'])->first();
        if(!$supplierGTS) {
            GeneralTableSettings::create([
                'module_name' => 'Supplier',
                'slug' => 'supplier',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Display/Company name","width": "28.5%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": true,"sort_order": 1,"slug": "display_name","show_status": true,"default": true,"is_lockable" : true},{"name": "Action","width": "2%","sort_order": 2,"slug": "action"},{"name": "Phone","width": "25%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": true,"sort_order": 3,"slug": "work_phone","show_status": true,"default": false,"is_lockable" : true},{"name": "Email","width": "25%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 4,"slug": "email","show_status": true,"default": false,"is_lockable" : true},{"name": "Current Balance","width": "18%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 5,"slug": "payable","show_status": true,"default": false,"is_lockable" : false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $estGTS = GeneralTableSettings::where(['slug' => 'estimates'])->first();
        if(!$estGTS) {
            GeneralTableSettings::create([
                'module_name' => 'Estimates',
                'slug' => 'estimates',
                'status' => 1,
                'preferences' => '[{"name": "Selection", "width": "2%", "sort_order": 0, "slug": "selection" },{"name": "Date","width": "33.5%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": true,"sort_order": 1,"slug": "estimate_date","show_status": true,"default": true,"is_lockable" : true},{"name": "Action", "width": "2%", "sort_order": 2, "slug": "action" },{"name": "Estimate number","width": "10%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": true,"sort_order": 3,"slug": "estimate_no","show_status": true,"default": false,"is_lockable" : true},{"name": "Customer","width": "10%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 4,"slug": "display_name","show_status": true,"default": false,"is_lockable" : true},{"name": "Expiry date","width": "10%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 5,"slug": "expiry_date","show_status": true,"default": false,"is_lockable" : false},{"name": "Sending date","width": "10%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 6,"slug": "sending_date","show_status": true,"default": false,"is_lockable" : false},{"name": "Amount","width": "10%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 7,"slug": "total","show_status": true,"default": false,"is_lockable" : false},{"name": "Status","width": "10%","user_updated": false,"used_by_user_name":[],"used_by":[],"locked": false,"sort_order": 8,"slug": "status","show_status": true,"default": false,"is_lockable" : false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $invGTS = GeneralTableSettings::where(['slug' => 'invoices'])->first();
        if(!$invGTS){
            GeneralTableSettings::create([
                'module_name' => 'Invoices',
                'slug' => 'invoices',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Date","width": "33.5%","user_updated": true,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "invoice_date","show_status": true,"default": true,"is_lockable": true},{"name": "Action","width": "2%","sort_order": 2,"slug": "action"},{"name": "Invoice number","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 3,"slug": "invoice_no","show_status": true,"default": false,"is_lockable": true},{"name": "Customer","width": "10%","user_updated": true,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "display_name","show_status": true,"default": false,"is_lockable": true},{"name": "Amount","width": "10%","user_updated": true,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "total","show_status": true,"default": false,"is_lockable": false},{"name": "Balance","width": "10%","user_updated": true,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 6,"slug": "payment_due","show_status": true,"default": false,"is_lockable": false},{"name": "Status","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 7,"slug": "status","show_status": true,"default": false,"is_lockable": false},{"name": "Due date","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 8,"slug": "due_date","show_status": true,"default": false,"is_lockable": false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $prGTS = GeneralTableSettings::where(['slug' => 'payment-received'])->first();
        if(!$prGTS){
            GeneralTableSettings::create([
                'module_name' => 'Payment Received',
                'slug' => 'payment-received',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Date","width": "22.3%","user_updated": true,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "payment_date","show_status": true,"default": true,"is_lockable": true},{"name": "Action","width": "2%","sort_order": 2,"slug": "action"},{"name": "Customer","width": "10%","user_updated": true,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 3,"slug": "display_name","show_status": true,"default": false,"is_lockable": true},{"name": "Payment number","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "payment_no","show_status": true,"default": false,"is_lockable": true},{"name": "Reference No","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "reference","show_status": true,"default": false,"is_lockable": false},{"name": "Invoice No","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 6,"slug": "invoice_no","show_status": true,"default": false,"is_lockable": false},{"name": "Amount","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 7,"slug": "payment_made","show_status": true,"default": false,"is_lockable": false},{"name": "Credit","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 8,"slug": "unused_amount","show_status": true,"default": false,"is_lockable": false},{"name": "Status","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 9,"slug": "status","show_status": true,"default": false,"is_lockable": false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $cnGTS = GeneralTableSettings::where(['slug' => 'credit-notes'])->first();
        if(!$cnGTS) {
            GeneralTableSettings::create([
                'module_name' => 'Credit Notes',
                'slug' => 'credit-notes',
                'status' => 1,
                'preferences' => '[{"name":"Selection","width":"2%","sort_order":0,"slug":"selection"},{"name":"Date","width":"33.5%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":true,"sort_order":1,"slug":"credit_note_date","show_status":true,"default":true,"is_lockable":true},{"name":"Action","width":"2%","sort_order":2,"slug":"action"},{"name":"Credit note number","width":"10%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":true,"sort_order":3,"slug":"credit_note_no","show_status":true,"default":false,"is_lockable":true},{"name":"Customer","width":"10%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":false,"sort_order":4,"slug":"display_name","show_status":true,"default":false,"is_lockable":true},{"name":"Amount","width":"10%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":false,"sort_order":5,"slug":"issued_credits","show_status":true,"default":false,"is_lockable":false},{"name":"Invoice number","width":"10%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":false,"sort_order":6,"slug":"invoice_no","show_status":true,"default":false,"is_lockable":false},{"name":"Balance","width":"10%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":false,"sort_order":7,"slug":"balance","show_status":true,"default":false,"is_lockable":false},{"name":"Status","width":"10%","user_updated":true,"used_by_user_name":[],"used_by":[],"locked":false,"sort_order":8,"slug":"status","show_status":true,"default":false,"is_lockable":false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $billsGTS = GeneralTableSettings::where(['slug' => 'bills'])->first();
        if(!$billsGTS) {
            GeneralTableSettings::create([
                'module_name' => 'Bills',
                'slug' => 'bills',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Date","width": "23.2%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "bill_date","show_status": true,"default": true,"is_lockable": true},{"name": "Action","width": "2%","sort_order": 2,"slug": "action"},{"name": "Bill number","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 3,"slug": "bill_no","show_status": true,"default": false,"is_lockable": true},{"name": "Supplier","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "display_name","show_status": true,"default": false,"is_lockable": true},{"name": "Amount","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "total","show_status": true,"default": false,"is_lockable": false},{"name": "Balance","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 6,"slug": "balance_due","show_status": true,"default": false,"is_lockable": false},{"name": "Status","width": "13%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 7,"slug": "status","show_status": true,"default": false,"is_lockable": false},{"name": "Order No","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 8,"slug": "order_no","show_status": false,"default": false,"is_lockable": false},{"name": "Due date","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 9,"slug": "due_date","show_status": false,"default": false,"is_lockable": false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $bprGTS = GeneralTableSettings::where(['slug' => 'bill-payment-received'])->first();
        if(!$bprGTS){
            GeneralTableSettings::create([
                'module_name' => 'Bill Payment Received',
                'slug' => 'bill-payment-received',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Date","width": "33.3%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "payment_date","show_status": true,"default": true,"is_lockable": true},{ "name": "Action", "width": "2%", "sort_order": 2, "slug": "action" },{"name": "Supplier","width": "18%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 3,"slug": "display_name","show_status": true,"default": false,"is_lockable": true},{"name": "Payment number","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "id","show_status": true,"default": false,"is_lockable": true},{"name": "Balance","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "unused_amount","show_status": true,"default": false,"is_lockable": false},{"name": "Amount","width": "15%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 6,"slug": "payment_made","show_status": true,"default": false,"is_lockable": false},{"name": "Reference","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 7,"slug": "reference","show_status": false,"default": false,"is_lockable": false},{"name": "Bill number","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 8,"slug": "bill_no","show_status": false,"default": false,"is_lockable": false}]',
                'freez_table_width' => '50%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $accountGTS = GeneralTableSettings::where(['slug' => 'accounts'])->first();
        if(!$accountGTS){
            GeneralTableSettings::create([
                'module_name' => 'Accounts',
                'slug' => 'accounts',
                'status' => 1,
                'preferences' => '[{"name": "Selection","width": "2%","sort_order": 0,"slug": "selection"},{"name": "Name","width": "33.5%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": true,"sort_order": 1,"slug": "title","show_status": true,"default": true,"is_lockable": true},{ "name": "Action", "width": "2%", "sort_order": 2, "slug": "action" },{"name": "Category","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 3,"slug": "account_category_name","show_status": true,"default": false,"is_lockable": true},{"name": "Type","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 4,"slug": "account_type_name","show_status": true,"default": false,"is_lockable": true},{"name": "Sub type","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 5,"slug": "account_subtype_name","show_status": true,"default": false,"is_lockable": false},{"name": "Account No.","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 6,"slug": "account_no","show_status": true,"default": false,"is_lockable": false},{"name": "Balance","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 7,"slug": "account_current_balance","show_status": true,"default": false,"is_lockable": false},{"name": "Parent account","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 8,"slug": "parent_account_name","show_status": false,"default": false,"is_lockable": false},{"name": "Currency","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 9,"slug": "currency","show_status": true,"default": false,"is_lockable": false},{"name": "Bank account number","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 10,"slug": "bank_account_no","show_status": false,"default": false,"is_lockable": false},{"name": "Default tax","width": "10%","user_updated": false,"used_by_user_name": [],"used_by": [],"locked": false,"sort_order": 11,"slug": "tax_name","show_status": false,"default": false,"is_lockable": false}]',
                'freez_table_width' => '70%',
                'unfreez_table_width' => '50%',
                'action_preference' => '1',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        /* $rinvGTS = GeneralTableSettings::where(['slug' => 'recurring-invoices'])->first();
          if(!$rinvGTS) {
              GeneralTableSettings::create([
                  'module_name' => 'Recurring Invoices',
                  'slug' => 'recurring-invoices',
                  'status' => 1,
                  'preferences' => '[{"name":"Customer Name","width":"80%","locked":true,"sort_order":0,"slug":"customer-name","show_status":true,"default":true},{"name":"Profile Name","width":"80%","locked":true,"sort_order":1,"slug":"profile-name","show_status":true,"default":true},{"name":"Frequency","width":"80%","locked":false,"sort_order":2,"slug":"frequency","show_status":true,"default":false},{"name":"Last Invoice","width":"80%","locked":false,"sort_order":3,"slug":"last-invoice","show_status":true,"default":false},{"name":"Next Invoice","width":"80%","locked":false,"sort_order":4,"slug":"next-invoice","show_status":true,"default":false},{"name":"Status","width":"80%","locked":false,"sort_order":5,"slug":"status","show_status":true,"default":false},{"name":"Amount","width":"80%","locked":false,"sort_order":6,"slug":"amount","show_status":true,"default":false}]',
                  'created_by' => null,
                  'platform_type' => config('app.platform_type'),
              ]);
          }
          $rbGTS = GeneralTableSettings::where(['slug' => 'recurring-bills'])->first();
          if(!$rbGTS) {
              GeneralTableSettings::create([
                  'module_name' => 'Recurring Bills',
                  'slug' => 'recurring-bills',
                  'status' => 1,
                  'preferences' => '[{"name":"Vendor Name","width":"80%","locked":true,"sort_order":0,"slug":"vendor-name","show_status":true,"default":true},{"name":"Profile Name","width":"80%","locked":true,"sort_order":1,"slug":"profile-name","show_status":true,"default":true},{"name":"Frequency","width":"80%","locked":false,"sort_order":2,"slug":"frequency","show_status":true,"default":false},{"name":"Last Bill","width":"80%","locked":false,"sort_order":3,"slug":"last-bill","show_status":true,"default":false},{"name":"Next Bill","width":"80%","locked":false,"sort_order":4,"slug":"next-bill","show_status":true,"default":false},{"name":"Status","width":"80%","locked":false,"sort_order":5,"slug":"status","show_status":true,"default":false},{"name":"Amount","width":"80%","locked":false,"sort_order":6,"slug":"amount","show_status":true,"default":false}]',
                  'created_by' => null,
                  'platform_type' => config('app.platform_type'),
              ]);
          }
         $soGTS = GeneralTableSettings::where(['slug' => 'sales-order'])->first();
          if(!$soGTS) {
              GeneralTableSettings::create([
                  'module_name' => 'Sales Order',
                  'slug' => 'sales-order',
                  'status' => 1,
                  'preferences' => '[{"name":"Selection", "width":"2%", "sort_order":0, "slug":"selection" },{"name":"Date", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":true, "sort_order":1, "slug":"order_date", "show_status":true, "default":true, "is_lockable":true},{"name":"Action", "width":"2%", "sort_order": 2, "slug":"action" },{"name":"Sales Order No.", "width":"25%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":true, "sort_order":3, "slug":"sales_order_no", "show_status":true, "default":false, "is_lockable":true},{"name":"Reference No.", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":4, "slug":"reference", "show_status":true, "default":false, "is_lockable":false},{"name":"Customer", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":5, "slug":"display_name", "show_status":true, "default":false, "is_lockable":true},{"name":"Status", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":6, "slug":"status", "show_status":true, "default":false, "is_lockable":false},{"name":"Amount", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":7, "slug":"total", "show_status":true, "default":false, "is_lockable":false},{"name":"Shipment Date", "width":"15%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":8, "slug":"expected_shipment_date", "show_status":true, "default":false, "is_lockable":false}]',
                  'freez_table_width' => '50%',
                  'unfreez_table_width' => '50%',
                  'action_preference' => '1',
                  'created_by' => null,
                  'platform_type' => config('app.platform_type'),
              ]);
          }
                  $poGTS = GeneralTableSettings::where(['slug' => 'purchase-order'])->first();
          if(!$poGTS) {
              GeneralTableSettings::create([
                  'module_name' => 'Purchase Order',
                  'slug' => 'purchase-order',
                  'status' => 1,
                  'preferences' => '[{"name":"Selection", "width":"2%", "sort_order":0, "slug":"selection" },{"name":"Date", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":true, "sort_order":1, "slug":"order_date", "show_status":true, "default":true, "is_lockable":true},{"name":"Action", "width":"2%", "sort_order": 2, "slug":"action" },{"name":"Purchase Order No.", "width":"25%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":true, "sort_order":3, "slug":"purchase_order_no", "show_status":true, "default":false, "is_lockable":true},{"name":"Reference No.", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":4, "slug":"reference", "show_status":true, "default":false, "is_lockable":false},{"name":"Vendor", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":5, "slug":"display_name", "show_status":true, "default":false, "is_lockable":true},{"name":"Status", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":6, "slug":"status", "show_status":true, "default":false, "is_lockable":false},{"name":"Amount", "width":"20%", "user_updated":false,"used_by_user_name":[],"used_by":[], "locked":false, "sort_order":7, "slug":"total", "show_status":true, "default":false, "is_lockable":false}]',
                  'freez_table_width' => '50%',
                  'unfreez_table_width' => '50%',
                  'action_preference' => '1',
                  'created_by' => null,
                  'platform_type' => config('app.platform_type'),
              ]);
          }*/
    }

}
