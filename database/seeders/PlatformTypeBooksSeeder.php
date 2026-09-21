<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use Illuminate\Support\Carbon;

class PlatformTypeBooksSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $platformType = config('app.platform_type');
        $isSharedDb = CheckSharedDatabase('\App\Models\Account\Account');
        if ($isSharedDb == false) {
            $accounts = DB::table('accounts')
                // ->where('platform_type',NULL)
                ->update(['platform_type' => $platformType]);
            $this->command->warn('Platform Type in Accounts Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Account\AccountGroup');
        if ($isSharedDb == false) {
            $accountGroups = DB::table('account_groups')
                // ->where('platform_type',NULL)
                ->update(['platform_type' => $platformType]);
            $this->command->warn('Platform Type in Account Groups Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\AdvancePayment\AdvancePayment');
        if ($isSharedDb == false) {
            $advancePayments = DB::table('advance_payments')
                // ->where('platform_type',NULL)
                ->update(['platform_type' => $platformType]);
            $this->command->warn('Platform Type in Advance Payments Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\BackorderDropship');
        if ($isSharedDb == false) {
            $backorderDropships = DB::table('backorder_dropship')
                // ->where('platform_type',NULL)
                ->update(['platform_type' => $platformType]);
            $this->command->warn('Platform Type in Backorder Dropship Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Bill\Bill');
        if ($isSharedDb == false) {
            $bills = DB::table('bills')
                // ->where('platform_type',NULL)
                ->update(['platform_type' => $platformType]);
            $this->command->warn('Platform Type in Bills Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Bill\BillItemDetail');
        if ($isSharedDb == false) {
            $billItemDetails = DB::table('bill_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Bill Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Bill\BillPaymentRecord');
        if ($isSharedDb == false) {
            $billPaymentRecords = DB::table('bill_payment_records')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Bill Payment Records Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Bill\BillReceive');
        if ($isSharedDb == false) {
            $billReceives = DB::table('bill_receive')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Bill Receive Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Contact\Contact');
        if ($isSharedDb == false) {
            $contacts = DB::table('contacts')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Contacts Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Contact\ContactAddress');
        if ($isSharedDb == false) {
            $contactAddresss = DB::table('contact_addresses')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Contact Addresses Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Contact\ContactCustomField');
        if ($isSharedDb == false) {
            $contactCustomFields = DB::table('contact_custom_fields')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Contact Custom Fields Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Contact\ContactPerson');
        if ($isSharedDb == false) {
            $contactPersons = DB::table('contact_persons')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Contact Persons Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Contact\ContactPreferenceCustomField');
        if ($isSharedDb == false) {
            $contactPreferenceCustomFields = DB::table('contact_preference_custom_fields')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in contact_preference_custom_fields Added :)');
        }

        $isSharedDb = CheckSharedDatabase('App\Models\SalesReturn\CreditNotes');
        if ($isSharedDb == false) {
            $creditNotess = DB::table('credit_notes')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Credit Notes Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\CreditNoteDetails');
        if ($isSharedDb == false) {
            $creditNoteDetailss = DB::table('credit_note_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Credit Note Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\CreditRefund');
        if ($isSharedDb == false) {
            $creditRefunds = DB::table('credit_refunds')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Credit Refunds Added :)');
        }
        
        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\CreditUtilize');
        if ($isSharedDb == false) {
            $creditUtilizes = DB::table('credit_utilize')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Credit Utilize Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Currency\Currency');
        if ($isSharedDb == false) {
            $Currencies = DB::table('currencies')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Currencies Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Organization\DefaultUserOrganization');
        if ($isSharedDb == false) {
            $defaultUserOrganizations= DB::table('default_user_organizations')
                // ->where('platform_type',NULL)->orwhere('platform_type',config('app.sharedImsBooks'))  //["ims","books"]
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Default User Organizations Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\DeliveryMethod');
        if ($isSharedDb == false) {
            $deliveryMethods = DB::table('delivery_methods')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Delivery Methods Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Estimates\Estimates');
        if ($isSharedDb == false) {
            $estimates = DB::table('estimates')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Estimates Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Estimates\EstimatesItemDetail');
        if ($isSharedDb == false) {
            $estimatesItemDetails = DB::table('estimate_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Estimate Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Expense\Expense');
        if ($isSharedDb == false) {
            $expenses = DB::table('expenses')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Expenses Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\ExpenseCategory');
        if ($isSharedDb == false) {
            $expenseCategories = DB::table('expense_categories')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Expense Categories Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\ExpenseType');
        if ($isSharedDb == false) {
            $expenseTypes = DB::table('expense_types')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Expense Types Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Invite');
        if ($isSharedDb == false) {
            $invites = DB::table('invites')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Invites Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Invoice\Invoice');
        if ($isSharedDb == false) {
            $invoices = DB::table('invoices')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Invoices Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Invoice\InvoiceItemDetail');
        if ($isSharedDb == false) {
            $invoiceItemDetails = DB::table('invoice_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Invoice Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Invoice\InvoicePaymentRecord');
        if ($isSharedDb == false) {
            $invoicePaymentRecords = DB::table('invoice_payment_records')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Invoice Payment Records Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Item\Item');
        if ($isSharedDb == false) {
            $items = DB::table('items')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Items Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Item\ItemAdjustment');
        if ($isSharedDb == false) {
            $itemAdjustments = DB::table('item_adjustments')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Item Adjustments Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Item\ItemAdjustmentDetail');
        if ($isSharedDb == false) {
            $itemAdjustmentDetails = DB::table('item_adjustment_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Item Adjustment Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Item\ItemGroupTax');
        if ($isSharedDb == false) {
            $itemGroupTaxes = DB::table('item_group_tax')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Item Group Tax Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Item\ItemPrimaryImage');
        if ($isSharedDb == false) {
            $itemPrimaryImages = DB::table('item_primary_images')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Item Primary Images Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Item\ItemUnit');
        if ($isSharedDb == false) {
            $itemUnits = DB::table('item_units')
                // ->where('platform_type',null)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Item Units Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\LastSkuRecord');
        if ($isSharedDb == false) {
            $lastSkuRecords = DB::table('last_sku_records')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Last Sku Records Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\NumberPreference');
        if ($isSharedDb == false) {
            $numberPreferences = DB::table('number_preferences')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Number Preferences Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Organization\Organization');
        if ($isSharedDb == false) {
            $organizations = DB::table('organizations')
                // ->where('platform_type',null)
                ->update(
                    ['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Organizations Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Organization\OrganizationUser');
        if ($isSharedDb == false) {
            $organizationUsers = DB::table('organization_user')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Organization User Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Organization\OrganizationPlatform');
        if ($isSharedDb == false) {
            $organizationPlatforms = DB::table('organizations_platform')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Organizations Platform Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Package\Package');
        if ($isSharedDb == false) {
            $packages = DB::table('packages')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Packages Added :)');
        }
        $isSharedDb = CheckSharedDatabase('\App\Models\Package\PackageItemDetail');
        if ($isSharedDb == false) {
            $packageItemDetails = DB::table('package_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Package Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\PackagePlan\PackagePlan');
        if ($isSharedDb == false) {
            $packagePlans = DB::table('package_plans')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Package Plans Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\PaymentMode');
        if ($isSharedDb == false) {
            $paymentModes = DB::table('payment_modes')
                // ->where('platform_type',null)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Payment Modes Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\PurchaseOrder\PurchaseOrder');
        if ($isSharedDb == false) {
            $purchaseOrders = DB::table('purchase_orders')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Purchase Orders Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\PurchaseOrder\PurchaseOrderItemDetail');
        if ($isSharedDb == false) {
            $purchaseOrderItemDetails = DB::table('purchase_order_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Purchase Order Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Receive\Receive');
        if ($isSharedDb == false) {
            $receives = DB::table('receives')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Receives Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Receive\ReceiveItemDetail');
        if ($isSharedDb == false) {
            $receiveItemDetails = DB::table('receive_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Receive Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\AdvancePayment\PaymentRefund');
        if ($isSharedDb == false) {
            $paymentRefunds = DB::table('refunds')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Refunds Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\ReturnReceives');
        if ($isSharedDb == false) {
            $returnReceivess = DB::table('return_receives')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Return Receives Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\ReturnReceiveDetails');
        if ($isSharedDb == false) {
            $returnReceiveDetailss = DB::table('return_receive_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Return Receive Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Role');
        if ($isSharedDb == false) {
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
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesOrder\SalesOrder');
        if ($isSharedDb == false) {
            $salesOrders = DB::table('sales_orders')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Sales Orders Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesOrder\SalesOrderItemDetail');
        if ($isSharedDb == false) {
            $salesOrderItemDetails = DB::table('sales_order_item_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Sales Order Item Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\SaleReturn');
        if ($isSharedDb == false) {
            $saleReturns = DB::table('sales_returns')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Sales Returns Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\SalesReturn\SalesReturnDetails');
        if ($isSharedDb == false) {
            $salesReturnDetailss = DB::table('sales_return_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Sales Return Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Package\Shipment');
        if ($isSharedDb == false) {
            $shipments = DB::table('shipments')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Shipments Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Stock');
        if ($isSharedDb == false) {
            $stocks = DB::table('stocks')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Stocks Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Tax');
        if ($isSharedDb == false) {
            $taxes = DB::table('taxes')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Taxes Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\TaxGroup');
        if ($isSharedDb == false) {
            $taxGroups = DB::table('tax_group')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Tax Group Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\TaxGroupDetails');
        if ($isSharedDb == false) {
            $taxGroupDetailss = DB::table('tax_group_details')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Tax Group Details Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\User');
        if ($isSharedDb == false) {
            $users = DB::table('users')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type in Users Added :)');
        }

        $isSharedDb = CheckSharedDatabase('\App\Models\Warehouse');
        if ($isSharedDb == false) {
            $Warehouses = DB::table('warehouses')
                // ->where('platform_type',NULL)
                ->update(['platform_type'=>$platformType]);
            $this->command->warn('Platform Type Added :)');
        }
    }
}
