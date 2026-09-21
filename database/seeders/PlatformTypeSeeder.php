<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use Illuminate\Support\Carbon;

class PlatformTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $platformType_all =["ims","books"];
        $platformType = config('app.jsonIms');
        $accounts = DB::table('accounts')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Accounts Added :)');
        
        $accountGroups = DB::table('account_groups')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Account Groups Added :)');
        
        $advancePayments = DB::table('advance_payments')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Advance Payments Added :)');
        
        $backorderDropships = DB::table('backorder_dropship')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Backorder Dropship Added :)');
       
        $bills = DB::table('bills')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Bills Added :)');
        
        $billItemDetails = DB::table('bill_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Bill Item Details Added :)');

        $billPaymentRecords = DB::table('bill_payment_records')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Bill Payment Records Added :)');
       
        $billReceives = DB::table('bill_receive')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Bill Receive Added :)');
        
        $contacts = DB::table('contacts')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Contacts Added :)');
        
        $contactAddresss = DB::table('contact_addresses')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Contact Addresses Added :)');
     
        $contactCustomFields = DB::table('contact_custom_fields')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Contact Custom Fields Added :)');

        $contactPersons = DB::table('contact_persons')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Contact Persons Added :)');
       
        $contactPreferenceCustomFields = DB::table('contact_preference_custom_fields')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in contact_preference_custom_fields Added :)');
        
        $creditNotess = DB::table('credit_notes')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Credit Notes Added :)');

        $creditNoteDetailss = DB::table('credit_note_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Credit Note Details Added :)');
       
        $creditRefunds = DB::table('credit_refunds')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Credit Refunds Added :)');

        $creditUtilizes = DB::table('credit_utilize')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Credit Utilize Added :)');
        
        $Currencies = DB::table('currencies')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Currencies Added :)');

        $defaultUserOrganizations= DB::table('default_user_organizations')
        // ->where('platform_type',NULL)->orwhere('platform_type',config('app.sharedImsBooks'))  //["ims","books"]
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Default User Organizations Added :)');

        $deliveryMethods = DB::table('delivery_methods')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Delivery Methods Added :)');

        $estimates = DB::table('estimates')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Estimates Added :)');

        $estimatesItemDetails = DB::table('estimate_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Estimate Item Details Added :)');
       
        $expenses = DB::table('expenses')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Expenses Added :)');
        
        $expenseCategories = DB::table('expense_categories')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Expense Categories Added :)');
        
        $expenseTypes = DB::table('expense_types')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Expense Types Added :)');
        
        $invites = DB::table('invites')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Invites Added :)');
       
        $invoices = DB::table('invoices')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Invoices Added :)');
        
        $invoiceItemDetails = DB::table('invoice_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Invoice Item Details Added :)');
        
        $invoicePaymentRecords = DB::table('invoice_payment_records')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Invoice Payment Records Added :)');
       
        $invoiceTerms = DB::table('invoice_terms')
        ->where('organization_id', null)->where('created_by', null)
        ->update(['platform_type'=>  config('app.platform_type')]);// ["books"]
        
        $invoiceTerms = DB::table('invoice_terms')
        ->whereNotNull('organization_id')->whereNotNull('created_by')
        ->update(['platform_type'=> $platformType]);
        $this->command->warn('Platform Type in Invoice Term Added :)'); 

        $items = DB::table('items')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Items Added :)');
        
        $itemAdjustments = DB::table('item_adjustments')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Item Adjustments Added :)');
        
        $itemAdjustmentDetails = DB::table('item_adjustment_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Item Adjustment Details Added :)');
        
        $itemGroupTaxes = DB::table('item_group_tax')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Item Group Tax Added :)');
       
        $itemPrimaryImages = DB::table('item_primary_images')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Item Primary Images Added :)');
       
        $itemUnits = DB::table('item_units')
        ->where('organization_id', null)->where('created_by', null)
        ->update(['platform_type'=> config('app.platform_type')]); //["books"]
        
        $itemUnits = DB::table('item_units')
        ->where('platform_type',null) 
        ->update(['platform_type'=> $platformType]);
        $this->command->warn('Platform Type in Item Units Added :)');
       
        $lastSkuRecords = DB::table('last_sku_records')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Last Sku Records Added :)');
        
        $numberPreferences = DB::table('number_preferences')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Number Preferences Added :)');
       
//        $organizations = DB::table('organizations')
//        ->where('created_by_platform','ims')
//        ->update(
//            [
//                'created_by_platform' => $platformType
//            ]);

        $organizations = DB::table('organizations')
        // ->whereJsonContains('platform_type','ims')
        ->update(
            [
                'platform_type'=>$platformType,
            ]);
        
        $this->command->warn('Platform Type in Organizations Added :)');
        
        $organizationUsers = DB::table('organization_user')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Organization User Added :)');
       
        $organizationPlatforms = DB::table('organizations_platform')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Organizations Platform Added :)');
        
        $packages = DB::table('packages')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Packages Added :)');
       
        $preferences = DB::table('preferences')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Preferences Added :)');
        
        $packageItemDetails = DB::table('package_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Package Item Details Added :)');

        $packagePlans = DB::table('package_plans')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Package Plans Added :)');
        
        $paymentModes = DB::table('payment_modes')
        ->where('organization_id', null)->where('created_by', null)
        ->update(['platform_type'=>  config('app.platform_type')]); // ["books"]
      
        $paymentModes = DB::table('payment_modes')
        ->where('platform_type',null) 
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Payment Modes Added :)');
       
        $purchaseOrders = DB::table('purchase_orders')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Purchase Orders Added :)');
       
        $purchaseOrderItemDetails = DB::table('purchase_order_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Purchase Order Item Details Added :)');
       
        $receives = DB::table('receives')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Receives Added :)');
       
        $receiveItemDetails = DB::table('receive_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Receive Item Details Added :)');

        $paymentRefunds = DB::table('refunds')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Refunds Added :)');

        $returnReceivess = DB::table('return_receives')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Return Receives Added :)');

        $returnReceiveDetailss = DB::table('return_receive_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Return Receive Details Added :)');

        $roles = DB::table('roles')
            // ->where('platform_type',NULL)
            ->where('type','=','super admin')
            ->update(['platform_type'=>$platformType_all]);
        $this->command->warn('Platform Type in Super Admin Roles Added :)');
        
        $roles = DB::table('roles')
        // ->where('platform_type',NULL)
          ->where('type','!=','super admin')
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Roles Added :)');
            
        $salesOrders = DB::table('sales_orders')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Sales Orders Added :)');
        
        $salesOrderItemDetails = DB::table('sales_order_item_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Sales Order Item Details Added :)');
        
        $saleReturns = DB::table('sales_returns')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Sales Returns Added :)');
       
        $salesReturnDetailss = DB::table('sales_return_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Sales Return Details Added :)');
       
        $shipments = DB::table('shipments')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Shipments Added :)');
        
        $stocks = DB::table('stocks')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Stocks Added :)');
       
        $taxes = DB::table('taxes')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Taxes Added :)');
       
        $taxGroups = DB::table('tax_group')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Tax Group Added :)');
        
        $taxGroupDetailss = DB::table('tax_group_details')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Tax Group Details Added :)');
       
        $users = DB::table('users')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Users Added :)');
        
        $Warehouses = DB::table('warehouses')
        // ->where('platform_type',NULL)
        ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type Added :)');
    }
}
