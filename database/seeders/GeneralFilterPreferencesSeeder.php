<?php
namespace Database\Seeders;
use App\Models\Account\AccountCategory;
use App\Models\FilterPreferences\GeneralFilterPreferences;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeneralFilterPreferencesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $itemGFP = GeneralFilterPreferences::where(['slug' => 'item'])->first();
        if(!$itemGFP){
            GeneralFilterPreferences::create([
                'module_name' => 'Item',
                'slug' => 'item',
                'status' => 1,
                'preferences' => '[{"label": "Category","slug": "category_id","id": ""}, {"label": "Stock status","slug": "stock_status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Low Stock", "value": "lowstock" }, { "key": 3, "label": "Out of Stock", "value": "outofstock" }]}, { "label": "Type","slug": "type","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Inventory", "value": "inventory" }, { "key": 3, "label": "Non Inventory", "value": "noninventory" }]}, {"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Active", "value": "active" }, { "key": 3, "label": "Inactive", "value": "inactive" }]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        //For Future Use
        $customerGFP = GeneralFilterPreferences::where(['slug' => 'customer'])->first();
        if(!$customerGFP){
            GeneralFilterPreferences::create([
                'module_name' => 'Customer',
                'slug' => 'customer',
                'status' => 1,
                'preferences' => '[{"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Active", "value": "active" }, { "key": 3, "label": "Inactive", "value": "inactive" }]}, {"label": "Current balance","slug": "current_balance","id": "all", "start_range": "", "end_range": "", "options": [{"key": 1,"label": "All","value": "all"},{"key": 2,"label": "Is equal to","value": "is_equal_to"},{"key": 3,"label": "Is greater than","value": "is_greater_than"},{"key": 4,"label": "Is less than","value": "is_less_than"},{"key": 5,"label": "Is greater than or equal to","value": "is_greater_than_or_equal_to"},{"key": 6,"label": "Is less than or equal to","value": "is_less_than_or_equal_to"},{"key": 7,"label": "Is Between","value": "in_between"}]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $suppliersGFP = GeneralFilterPreferences::where(['slug' => 'supplier'])->first();
        if(!$suppliersGFP){
            GeneralFilterPreferences::create([
                'module_name' => 'Supplier',
                'slug' => 'supplier',
                'status' => 1,
                'preferences' => '[{"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Active", "value": "active" }, { "key": 3, "label": "Inactive", "value": "inactive" }]}, {"label": "Current balance","slug": "current_balance","id": "all", "start_range": "", "end_range": "", "options": [{"key": 1,"label": "All","value": "all"},{"key": 2,"label": "Is equal to","value": "is_equal_to"},{"key": 3,"label": "Is greater than","value": "is_greater_than"},{"key": 4,"label": "Is less than","value": "is_less_than"},{"key": 5,"label": "Is greater than or equal to","value": "is_greater_than_or_equal_to"},{"key": 6,"label": "Is less than or equal to","value": "is_less_than_or_equal_to"},{"key": 7,"label": "Is Between","value": "in_between"}]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $estimatesGFP = GeneralFilterPreferences::where(['slug' => 'estimates'])->first();
        if(!$estimatesGFP) {
            GeneralFilterPreferences::create([
                'module_name' => 'Estimates',
                'slug' => 'estimates',
                'status' => 1,
                'preferences' => '[{"label": "Date","slug": "date_range","id": "", "start": "", "end": "", "options": [{ "key": 1, "label": "Custom", "value": "custom" }, { "key": 2, "label": "Today", "value": "today" }, { "key": 3, "label": "Yesterday", "value": "yesterday" }, { "key": 4, "label": "This Week", "value": "this_week" }, { "key": 5, "label": "This Month", "value": "this_month" }, { "key": 6, "label": "This Quarter", "value": "this_quarter" }, { "key": 7, "label": "This Year", "value": "this_year" }, { "key": 8, "label": "Last Week", "value": "last_week" }, { "key": 9, "label": "Last Month", "value": "last_month" }, { "key": 10, "label": "Last Quarter", "value": "last_quarter" }, { "key": 11, "label": "Last Year", "value": "last_year" }, { "key": 12, "label": "Last 365 Days", "value": "last_365_days" }]}, {"label": "Customer","slug": "customer_id","id": ""}, {"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Draft", "value": "draft" }, { "key": 3, "label": "Sent", "value": "sent" }, { "key": 4, "label": "Accepted", "value": "accepted" }, { "key": 5, "label": "Rejected", "value": "rejected" }, { "key": 6, "label": "Expired", "value": "expired" }, { "key": 7, "label": "Closed", "value": "closed" }]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $invoicesGFP = GeneralFilterPreferences::where(['slug' => 'invoices'])->first();
        if(!$invoicesGFP) {
            GeneralFilterPreferences::create([
                'module_name' => 'Invoices',
                'slug' => 'invoices',
                'status' => 1,
                'preferences' => '[{"label": "Date","slug": "date_range","id": "", "start": "", "end": "", "options": [{ "key": 1, "label": "Custom", "value": "custom" }, { "key": 2, "label": "Today", "value": "today" }, { "key": 3, "label": "Yesterday", "value": "yesterday" }, { "key": 4, "label": "This Week", "value": "this_week" }, { "key": 5, "label": "This Month", "value": "this_month" }, { "key": 6, "label": "This Quarter", "value": "this_quarter" }, { "key": 7, "label": "This Year", "value": "this_year" }, { "key": 8, "label": "Last Week", "value": "last_week" }, { "key": 9, "label": "Last Month", "value": "last_month" }, { "key": 10, "label": "Last Quarter", "value": "last_quarter" }, { "key": 11, "label": "Last Year", "value": "last_year" }, { "key": 12, "label": "Last 365 Days", "value": "last_365_days" }]}, {"label": "Customer","slug": "customer_id","id": ""}, {"label": "Status","slug": "status","id": "all", "options": [{"key": 1,"label": "All","value": "all"},{"key": 2,"label": "Draft","value": "draft"},{"key": 3,"label": "Sent","value": "sent"},{"key": 4,"label": "PRTL Paid","value": "partially paid"},{"key": 5,"label": "Paid","value": "paid"},{"key": 6,"label": "Over Due","value": "overdue"}]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $paymentRecieptsGFP = GeneralFilterPreferences::where(['slug' => 'payment_reciepts'])->first();
        if(!$paymentRecieptsGFP) {
            GeneralFilterPreferences::create([
                'module_name' => 'Payment Reciepts',
                'slug' => 'payment_reciepts',
                'status' => 1,
                'preferences' => '[{"label": "Date","slug": "date_range","id": "", "start": "", "end": "", "options": [{ "key": 1, "label": "Custom", "value": "custom" }, { "key": 2, "label": "Today", "value": "today" }, { "key": 3, "label": "Yesterday", "value": "yesterday" }, { "key": 4, "label": "This Week", "value": "this_week" }, { "key": 5, "label": "This Month", "value": "this_month" }, { "key": 6, "label": "This Quarter", "value": "this_quarter" }, { "key": 7, "label": "This Year", "value": "this_year" }, { "key": 8, "label": "Last Week", "value": "last_week" }, { "key": 9, "label": "Last Month", "value": "last_month" }, { "key": 10, "label": "Last Quarter", "value": "last_quarter" }, { "key": 11, "label": "Last Year", "value": "last_year" }, { "key": 12, "label": "Last 365 Days", "value": "last_365_days" }]}, {"label": "Customer","slug": "customer_id","id": ""}, {"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Applied", "value": "applied" }, { "key": 3, "label": "Unapplied", "value": "unapplied" },{ "key": 4, "label": "Partially applied", "value": "prtl-applied" } ]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $creditNotesGFP = GeneralFilterPreferences::where(['slug' => 'credit_notes'])->first();
        if(!$creditNotesGFP) {
            GeneralFilterPreferences::create([
                'module_name' => 'Credit Notes',
                'slug' => 'credit_notes',
                'status' => 1,
                'preferences' => '[{"label": "Date","slug": "date_range","id": "", "start": "", "end": "", "options": [{ "key": 1, "label": "Custom", "value": "custom" }, { "key": 2, "label": "Today", "value": "today" }, { "key": 3, "label": "Yesterday", "value": "yesterday" }, { "key": 4, "label": "This Week", "value": "this_week" }, { "key": 5, "label": "This Month", "value": "this_month" }, { "key": 6, "label": "This Quarter", "value": "this_quarter" }, { "key": 7, "label": "This Year", "value": "this_year" }, { "key": 8, "label": "Last Week", "value": "last_week" }, { "key": 9, "label": "Last Month", "value": "last_month" }, { "key": 10, "label": "Last Quarter", "value": "last_quarter" }, { "key": 11, "label": "Last Year", "value": "last_year" }, { "key": 12, "label": "Last 365 Days", "value": "last_365_days" }]}, {"label": "Customer","slug": "customer_id","id": ""}, {"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Consumed", "value": "consumed" }, { "key": 3, "label": "Draft", "value": "draft" }, { "key": 4, "label": "Open", "value": "open" }, { "key": 5, "label": "PRTL Applied", "value": "partially applied" }]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $billsGFP = GeneralFilterPreferences::where(['slug' => 'bills'])->first();
        if(!$billsGFP) {
            GeneralFilterPreferences::create([
                'module_name' => 'Bills',
                'slug' => 'bills',
                'status' => 1,
                'preferences' => '[{"label": "Date","slug": "date_range","id": "", "start": "", "end": "", "options": [{ "key": 1, "label": "Custom", "value": "custom" }, { "key": 2, "label": "Today", "value": "today" }, { "key": 3, "label": "Yesterday", "value": "yesterday" }, { "key": 4, "label": "This Week", "value": "this_week" }, { "key": 5, "label": "This Month", "value": "this_month" }, { "key": 6, "label": "This Quarter", "value": "this_quarter" }, { "key": 7, "label": "This Year", "value": "this_year" }, { "key": 8, "label": "Last Week", "value": "last_week" }, { "key": 9, "label": "Last Month", "value": "last_month" }, { "key": 10, "label": "Last Quarter", "value": "last_quarter" }, { "key": 11, "label": "Last Year", "value": "last_year" }, { "key": 12, "label": "Last 365 Days", "value": "last_365_days" }]}, {"label": "Supplier","slug": "supplier_id","id": ""}, {"label": "Status","slug": "status","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Draft", "value": "draft" }, { "key": 3, "label": "Open", "value": "open" }, { "key": 4, "label": "Overdue", "value": "overdue" }, { "key": 5, "label": "Paid", "value": "paid" }, { "key": 6, "label": "PRTL Paid", "value": "partially paid" }]}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
     $billsPaymentsGFP = GeneralFilterPreferences::where(['slug' => 'bill_payments'])->first();
        if(!$billsPaymentsGFP) {
            GeneralFilterPreferences::create([
                'module_name' => 'Bill Payments',
                'slug' => 'bill_payments',
                'status' => 1,
                'preferences' => '[{"label": "Date","slug": "date_range","id": "", "start": "", "end": "", "options": [{ "key": 1, "label": "Custom", "value": "custom" }, { "key": 2, "label": "Today", "value": "today" }, { "key": 3, "label": "Yesterday", "value": "yesterday" }, { "key": 4, "label": "This Week", "value": "this_week" }, { "key": 5, "label": "This Month", "value": "this_month" }, { "key": 6, "label": "This Quarter", "value": "this_quarter" }, { "key": 7, "label": "This Year", "value": "this_year" }, { "key": 8, "label": "Last Week", "value": "last_week" }, { "key": 9, "label": "Last Month", "value": "last_month" }, { "key": 10, "label": "Last Quarter", "value": "last_quarter" }, { "key": 11, "label": "Last Year", "value": "last_year" }, { "key": 12, "label": "Last 365 Days", "value": "last_365_days" }]},{"label": "Supplier","slug": "supplier_id","id": ""}]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $accountGFP = GeneralFilterPreferences::where(['slug' => 'accounts'])->first();
        if(!$accountGFP){
            $accountCategories = AccountCategory::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->where('is_active',1)->get();
            GeneralFilterPreferences::create([
                'module_name' => 'Account',
                'slug' => 'accounts',
                'status' => 1,
                'preferences' => '[{"label": "Categories","slug": "account_category_id","id": "","options": '.$accountCategories.'},{"label": "Types","slug": "account_type_id","id": ""},{"label": "Subtypes","slug": "account_subtype_id","id": ""},{"label": "Accounts","slug": "added_by","id": "all", "options": [{ "key": 1, "label": "All", "value": "all" }, { "key": 2, "label": "Created by you", "value": "user" }, { "key": 3, "label": "System default", "value": "system" }]} ]',
                'created_by' => null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
    }
}
