<?php

namespace App\Services\Invoice;

use App\Mail\MailWithPdfAndFiles;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Attachment;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactPerson;
use App\Models\DeliveryMethod;
use App\Models\JournalExecution;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\PDFTemplate\OrganizationPdfTemplate;
use App\Models\Preference;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Services\ContactService;
use App\Services\CurrencyService;
use App\Services\EmailCheckService;
use App\Services\Estimates\EstimatesService;
use App\Services\NumberPreferenceService;
use App\Services\Role\RoleService;
use App\Services\TableSetting\TableSettingService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Traits\GetTaxAmountTrait;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Invoice\Invoice;
use App\Models\Estimates\Estimates;
use App\Models\Estimates\EstimatesItemDetail;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Tax;
use App\Models\Invoice\InvoiceItemDetail;
use App\Services\PreferenceService;
use App\Services\SalesOrder\SalesOrderService;
use App\Models\Contact\ContactAddress;
use App\Services\Tax\TaxService;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\ActivityLog;
use App\Traits\JournalTrait\InvoiceJournalTrait;
use Illuminate\Support\Facades\Mail;
use App\Models\Item\Item;
use App\Models\TaxGroup;
use App\Traits\TaxCalculations;
use App\Services\Stock\StockService;
use App\Services\OrganizationService;
use App\Services\WarehouseService;

use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditUtilize;

class InvoiceService
{
    /**
     * @var invoice
     */
    use TaxCalculations;
    use InvoiceJournalTrait;
    use SearchContactTrait;
    use SearchItemsTrait;
    use GetTaxAmountTrait;

    private $invoice;
    private $activityLogService;
    private $checkEmailService;
    private $preferenceService;
    private $salesOrderService;
    private $taxService;
    private $warehouseService;
    private $stockService;
    private $invoiceTermService;
    private $estimateService;

    /**
     * invoiceService constractor
     */
    public function __construct()
    {
        $this->invoice = new Invoice;
        $this->preferenceService = new PreferenceService;
        $this->salesOrderService = new SalesOrderService;
        $this->invoiceTermService = new InvoiceTermService;
        $this->taxService = new TaxService;
        $this->stockService = new StockService;
        $this->activityLogService = new ActivityLogService();
        // $this->itemService = new ItemService;
        $this->checkEmailService = new EmailCheckService();
        $this->warehouseService = new WarehouseService;
        $this->estimateService = new EstimatesService();
    }

    /**
     * logs the activity of invoice
     *
     * @param Invoice $invoice
     * @param string $type
     * @param string $description
     */
    public function logActivity(Invoice $invoice, $type, $description)
    {
        $title = "Invoice " . $type;
        $subject_id = $invoice->id;
        $subject = 'invoice';
        $model_name = "Invoice";
        $model_key = $invoice->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

    /**
     * logs the activity of Recurring invoice
     *
     * @param Invoice $invoice
     * @param string $type
     * @param string $description
     */
    public function recurringlogActivity(Invoice $invoice, $type, $description)
    {
        $title = "Recurring Invoice " . $type;
        $subject_id = $invoice->id;
        $subject = 'recurring_invoice';
        $model_name = "Invoice";
        $model_key = $invoice->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

    /**
     * handle invoice item deatil create event
     *
     * @param InvoiceItemDetail $invoiceItemDetail
     *
     */
    public function handleInvoiceItemDetailCreated(InvoiceItemDetail $invoiceItemDetail)
    {
        if(isset($invoiceItemDetail['estimate_item_detail_id']) && $invoiceItemDetail['estimate_item_detail_id'] != null) {
            $estimateItemsItemDetail = EstimatesItemDetail::where('id', $invoiceItemDetail['estimate_item_detail_id'])->first();
            $estimateItemsItemDetail->update([
                'invoiced' => $estimateItemsItemDetail->invoiced + $invoiceItemDetail['quantity']
            ]);
        }
        if ($invoiceItemDetail->item->inventory_type != 'inventory') {
            return;
        }

        $invoice = Invoice::where('id', $invoiceItemDetail->invoice_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if ($invoice->getOriginal('status') == 'sent' || ($invoice->status == 'paid' && $invoice->total == 0)) {
            if (!StockService::doesStockExist($invoiceItemDetail->item_id, $invoiceItemDetail->warehouse_id)) {
                StockService::createEmptyStock($invoiceItemDetail->item_id, $invoiceItemDetail->warehouse_id);
            }
            StockService::updateStockQuantity(
                $invoiceItemDetail->item_id,
                $invoiceItemDetail->warehouse_id,
                'decrement',
                'accounting',
                $invoiceItemDetail->quantity
            );
            if (!isset($invoiceItemDetail->sales_order_item_detail_id)) {
                StockService::updateStockQuantity(
                    $invoiceItemDetail->item_id,
                    $invoiceItemDetail->warehouse_id,
                    'decrement',
                    'physical',
                    $invoiceItemDetail->quantity
                );
            }
        }
    }

    /**
     * handle invoice item detail updating event
     *
     * @param InvoiceItemDetail $invoiceItemDetail
     *
     */
    public function handleInvoiceItemDetailUpdating(InvoiceItemDetail $invoiceItemDetail)
    {
        $previousInvoiceItemDetail = InvoiceItemDetail::where('id', $invoiceItemDetail->id)->first();
        if (isset($invoiceItemDetail['estimate_item_detail_id']) && $invoiceItemDetail['estimate_item_detail_id'] != null) {
            $estimateItemDetail = EstimatesItemDetail::where('id', $invoiceItemDetail['estimate_item_detail_id'])->first();
            if ($invoiceItemDetail->quantity - $previousInvoiceItemDetail->quantity != 0) {
                $estimateItemDetail->update([
                    'invoiced' => $estimateItemDetail->invoiced + ($invoiceItemDetail->quantity - $previousInvoiceItemDetail->quantity)
                ]);
            }
        }
        if ($invoiceItemDetail->item->inventory_type != 'inventory') {
            return;
        }

        $invoice = Invoice::where('id', $invoiceItemDetail->invoice_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if ($invoice->getOriginal('status') == 'sent' || ($invoice->status == 'paid' && $invoice->total == 0)) {
            if (!StockService::doesStockExist($invoiceItemDetail['item_id'], $invoiceItemDetail->warehouse_id)) {
                StockService::createEmptyStock($invoiceItemDetail['item_id'], $invoiceItemDetail->warehouse_id);
            }
            StockService::updateStockQuantity(
                $invoiceItemDetail->item_id,
                $invoiceItemDetail->warehouse_id,
                'decrement',
                'accounting',
                $invoiceItemDetail->quantity - $previousInvoiceItemDetail->quantity
            );
            if (!$invoiceItemDetail->sales_order_item_detail_id) {
                StockService::updateStockQuantity(
                    $invoiceItemDetail->item_id,
                    $invoiceItemDetail->warehouse_id,
                    'decrement',
                    'physical',
                    $invoiceItemDetail->quantity - $previousInvoiceItemDetail->quantity
                );
            }
        }
    }

    /**
     * handle invoice item detail delete event
     *
     * @param InvoiceItemDetail $invoiceItemDetail
     *
     */
    public function handleInvoiceItemDetailDeleted(InvoiceItemDetail $invoiceItemDetail)
    {
        if (isset($invoiceItemDetail['estimate_item_detail_id']) && $invoiceItemDetail['estimate_item_detail_id'] != null) {
            $estimateItemDetail = EstimatesItemDetail::where('id', $invoiceItemDetail['estimate_item_detail_id'])->first();
            if($estimateItemDetail){
                $estimateItemDetail->update([
                    'invoiced' => $estimateItemDetail->invoiced - $invoiceItemDetail['quantity']
                ]);
            }
        }
        if (isset($invoiceItemDetail['estimate_id']) && $invoiceItemDetail['estimate_id'] != null) {
            $estimate = Estimates::where('id', $invoiceItemDetail['estimate_id'])->first();
            if($estimate) {
                $estimate->update([
                    'status' => 'accepted'
                ]);
            }
        }
        $invoice = Invoice::where('id', $invoiceItemDetail['invoice_id'])->first();
        if ($invoice->getOriginal('status') == 'sent' || ($invoice->status == 'paid' && $invoice->total == 0)) {
            if ($invoiceItemDetail->item['inventory_type'] == 'inventory') {
                if (!StockService::doesStockExist($invoiceItemDetail['item_id'], $invoiceItemDetail['warehouse_id'])) {
                    StockService::createEmptyStock($invoiceItemDetail['item_id'], $invoiceItemDetail['warehouse_id']);
                }
                $this->stockService->updateStockQuantity(
                    $invoiceItemDetail['item_id'],
                    $invoiceItemDetail['warehouse_id'],
                    'increment',
                    'accounting',
                    $invoiceItemDetail['quantity']
                );
                if (!isset($invoiceItemDetail->sales_order_item_detail_id)) {
                    Item::updateItemAvailableForSaleStock($invoiceItemDetail['item_id'],$invoiceItemDetail['quantity'],'increment');
                    $this->stockService->updateStockQuantity(
                        $invoiceItemDetail['item_id'],
                        $invoiceItemDetail['warehouse_id'],
                        'increment',
                        'physical',
                        $invoiceItemDetail['quantity']
                    );
                }
            }
        }
    }

    /**
     * Get contacts for drop-down
     *
     * @param string $module
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $contactId
     * @return mixed
     */
    public function getDropDownContacts($module,$view,$page,$search,$contactId){
        $orgId = request()->_current_user->current_organization_id;
        $contacts = $this->getContacts($view,$search,$contactId,2,$orgId,$module);
        $contacts = Contact::getPendingInvoices($contacts, $orgId);
        return $contacts;
    }

    /**
     * Get items for drop-down
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $itemId
     * @return mixed
     */
    public function getDropDownItems($view,$page,$search,$itemId){
        $orgId = request()->_current_user->current_organization_id;
        return $this->getItems($view,$page,$search,$itemId,$orgId);
    }

    /**
     * Returns invoice number for next invoice
     *
     * @return string
     */
    private function getNextInvoiceNo()
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $nextInvoiceNo = Invoice::withTrashed()
                ->where('organization_id', $orgId)
                ->count() + 1;
        $nextInvoiceNo = str_pad($nextInvoiceNo, 6, '0', STR_PAD_LEFT);
//        $finalInvoiceNo = request()->get('_current_organization_prefix_preference')['invoice']->invFormat.'-'.$nextInvoiceNo;
        $finalInvoiceNo = with(new NumberPreferenceService())->getInvoicePreference($orgId)->preferences->invFormat.'-'.$nextInvoiceNo;
        //return 'INV-' . $nextInvoiceNo;
        return $finalInvoiceNo;
    }

    /**
     * Returns list of invoiceable items with stock information required for invoice create
     *
     * @return mixed
     */
    private function getInvoiceableItemList()
    {
        return Item::select(DB::raw('(name) AS label'),'id', 'name', 'sku', 'unit', 'type', 'sales_unit_price', 'images', 'is_active',
            'inventory_type', 'sales_account_id', 'tax_id', 'organization_id', 'upc', 'mpn', 'ean', 'isbn')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('is_active', 1)
            ->with(['tax', 'stocks' => function ($query) {
                $query->setEagerLoads(['warehouse' => function ($query) {
                    $query->setEagerLoads([]);
                }]);
            }])
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();
    }

    /**
     * Returns list of customers
     *
     * @param null $customerId
     * @return mixed
     */
    private function getCustomerList($customerId = null)
    {
        if(!$customerId) {
            return Contact::select('id', 'company_name', 'display_name', 'contact_type_id', 'invoice_term_id')->with('invoiceTerms')
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->where('contact_type_id', 2) // for customers
                ->where('is_active', 1)
                //->orderBy('display_name', 'asc')
                ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
                ->get();
        }
        return Contact::select('id', 'company_name', 'display_name', 'contact_type_id', 'invoice_term_id')->with('invoiceTerms')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $customerId)
            //->orderBy('display_name', 'asc')
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
            ->get();
    }

    /**
     * Returns organization's warehouse list
     *
     * @return mixed
     */
    private function getWarehouseList()
    {
        return Warehouse::select(DB::raw('(name) AS label'),'id', 'name', 'is_active')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();
    }

    /**
     * Returns sales order invoice create data
     *
     * @param $salesOrderId
     * @return array
     */
    public function getSalesOrderInvoiceCreateData($salesOrderId)
    {

        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$salesOrder) {
            abort(422, 'Sales order not found.');
        }
        if ($salesOrder->status == 'onhold') {
            abort(422, "Can not create invoice for on hold sales orders.");
        }
        if ($salesOrder->status == 'void') {
            abort(422, "Can not create invoice for void sales orders.");
        }

        $addedInvoices = null;
        $addedShipCharges = 0;

        $addedInvoices = $this->salesOrderService->salesOrderInvoiceList($salesOrder->id);

        if($addedInvoices != null){
            foreach($addedInvoices as $addedInvoice){
                if($addedInvoice->shipping_charge > 0){
                    $addedShipCharges = $addedShipCharges + $addedInvoice->shipping_charge;
                }
            }
        }
        if($addedShipCharges >= $salesOrder->shipping_charge){
            $salesOrder->shipping_charge = 0;
        }else if($addedShipCharges < $salesOrder->shipping_charge){
            $salesOrder->shipping_charge = $salesOrder->shipping_charge - $addedShipCharges;
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select(
            'id as sales_order_item_detail_id',
            'quantity as ordered_quantity',
            'invoiced as invoiced_quantity',
            DB::raw('(sales_order_item_details.quantity - sales_order_item_details.invoiced) AS remaining_quantity'),
            DB::raw('(item_name) AS label'),
            'item_id',
            'item_name',
            'tax_id',
            'rate',
            'discount_item_level',
            'discount_type',
            'warehouse_id',
            'extra_description'
        )
            ->where('sales_order_id', $salesOrderId)
            ->whereRaw('sales_order_item_details.quantity > sales_order_item_details.invoiced')
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads(['stocks' => function ($query) {
                            $query->setEagerLoads(['warehouse' => function ($query) {
                                $query->setEagerLoads([]);
                            }]);
                        }]);
                        $query->select(['id', 'name', 'sku', 'unit', 'type', 'images', 'upc', 'mpn', 'ean', 'isbn']);
                    },
                'tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority']);
                }
            ])
            ->orderBy('sort_order','asc')
            ->get()->each(function ($value) {
                return formatNumber($value->remaining_quantity, 'quantity');
            });

        $salesOrder->sales_order_item_details = $salesOrderItemDetails;
        return [
//            'invoice_no' => $this->getNextInvoiceNo(),
            'invoice_no' =>  Invoice::getNextInvoiceNo(request()->get('_current_organization')->id),
            'order_no' => $salesOrder->sales_order_no,
            'customers' => $this->getCustomerList($salesOrder->customer_id),
            'sales_order' => $salesOrder,
            'invoiceable_items' => $this->getInvoiceableItemList(),
            'invoice_terms' => $this->invoiceTermService->list(),
            'discount_preference' => $this->preferenceService->getDiscountPreference(),
            'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
            'invoice_preference' => $this->preferenceService->getInvoicePreference(),
            'taxes' => $this->taxService->listByName(),
            'base_currency' => with(new CurrencyService())->getOrganizationBaseCurrency(),
            'warehouses' => $this->getWarehouseList(),
            'sales_person' =>  $this->salesOrderService->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
        ];
    }

    /**
     * Returns estimates invoice create data
     *
     * @param $estimateId
     * @return array
     */
    public function getEstimateInvoiceCreateData($estimateId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        //check module permission if modeule has permission to convert
        $userId = request()->get('_current_user')->id;
        $moduleName = 'invoices';
        //check Estimate Module Permission
        $checkEstimateModulePermission = CheckEstimateModulePermission($userId, $organizationId, $moduleName);
        if ($checkEstimateModulePermission == false) {
            abort(401, 'Module Permission Access Denied');
        }
        $estimate = Estimates::where('id', $estimateId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['contact' => function ($query) {
                $query->setEagerLoads([]);
            },])
            ->first();
        if ($estimate->status !== 'accepted') {
            abort(401, 'Estimates with '.$estimate->status.' status cannot be Converted to Invoice');
        }
        $addedInvoices = null;
        $addedShipCharges = 0;

        $addedInvoices = $this->estimateService->estimateInvoiceList($estimate->id);
        if($addedInvoices != null){
            foreach($addedInvoices as $addedInvoice){
                if($addedInvoice->shipping_charge > 0){
                    $addedShipCharges = $addedShipCharges + $addedInvoice->shipping_charge;
                }
            }
        }
        if($addedShipCharges >= $estimate->shipping_charge){
            $estimate->shipping_charge = 0;
        }else if($addedShipCharges < $estimate->shipping_charge){
            $estimate->shipping_charge = $estimate->shipping_charge - $addedShipCharges;
        }

        $estimateItemDetails = EstimatesItemDetail::where('estimate_id', $estimateId)
            ->whereRaw('estimate_item_details.quantity > estimate_item_details.invoiced')
            ->with([
                'item' =>
                    function ($query) {
                        $query->setEagerLoads(['stocks' => function ($query) {
                            $query->setEagerLoads(['warehouse' => function ($query) {
                                $query->setEagerLoads([]);
                            }]);
                        }]);
                        $query->select(['id', 'name', 'sku', 'unit', 'type', 'images', 'upc', 'mpn', 'ean', 'isbn'
                            ,'tax_per_measurement', 'pack_quantity', 'volume_per_piece']);
                    },
                'tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority','type']);
                }
            ])
            ->orderBy('sort_order','asc')
            ->get()->each(function ($value) {
                return formatNumber($value->remaining_quantity, 'quantity');
            });
        $estimate->estimates_details = $estimateItemDetails;
        $estimate->billing_address = json_decode($estimate->billing_address);
        return [
            'invoice_no' =>  Invoice::getNextInvoiceNo(request()->get('_current_organization')->id),
//            'invoice_no' => $this->getNextInvoiceNo(),
            'sales_person' => with(new SalesOrderService())->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
            'estimates' => $estimate,
            'customer_id' => $estimate->customer_id,
            'customers' => with(new ContactService())->show($estimate->customer_id),
            'invoice_terms' => $this->invoiceTermService->list(),
            'base_currency' => with(new CurrencyService())->getOrganizationBaseCurrency(),
            'tax_list' => $this->taxService->listByName(),
//            'preference_list' => [
//                'estimate_preference' => $this->preferenceService->getEstimatePreference(),
//                'discount_preference' => $this->preferenceService->getDiscountPreference(),
//                'stock_preference'    => $this->preferenceService->getStockPreference(),
//                'invoice_preference'  => $this->preferenceService->getInvoicePreference(),
//            ],
            'discount_level' => $estimate->discount_level,
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => [],
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
        ];
    }

    /**
     * Returns independent invoice create data
     *
     * @return mixed
     */
    public function getCreateData()
    {
        $discount_pref = $this->preferenceService->getDiscountPreference();
        if($discount_pref->preferences->at_individual_item_level == true) {
            $discount_level = 'item';
        }
        else if ($discount_pref->preferences->at_transaction_level == true) {
            $discount_level = 'transaction';
        }
        else {
            $discount_level = null;
        }
        $invoicePreference = $this->preferenceService->getInvoicePreference();

//        $data['invoice_no'] = $this->getNextInvoiceNo();
        $data['invoice_no'] =  Invoice::getNextInvoiceNo(request()->get('_current_organization')->id);
        $data['order_no'] = null;
        $data['customers'] = [];
//        $data['customers'] = $this->getCustomerList();
//        $data['invoiceable_items'] = $this->getInvoiceableItemList();
        $data['invoiceable_items'] = [];
        $data['invoice_terms'] = $this->invoiceTermService->list();
        $data['discount_level'] = $discount_level;
        $data['sales_order_preference'] = $this->preferenceService->getSalesOrderPreference();
        $data['invoice_preference'] = $invoicePreference;
        $data['taxes'] = $this->taxService->listByName();
//        $data['base_currency'] = with(new CurrencyService())->getOrganizationBaseCurrency();
        $data['base_currency'] = Currency::getOrganizationAllBaseCurrency();
        $data['warehouses'] = $this->getWarehouseList();
        $data['sales_person'] = $this->salesOrderService->salesPerson('invoice');
        $data['sales_person_user'] = CheckUserRole(request()->_current_user);
        $data['current_user_id'] = request()->_current_user->id;
        $data['show_sales_person_all_records'] = $invoicePreference->preferences->show_sales_rep_record ;
        return $data;
    }

    /**
     * Returns list of invoiceable confirmed sales orders required for invoice create
     *
     * @param $customerId
     * @return mixed
     */
    public function getInvoiceableConfirmedSalesOrders($customerId)
    {
        if (!Contact::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $customerId)
            ->where('contact_type_id', 2)
            ->exists()) {
            abort(422, 'Invalid customer id.');
        }
        $salesPerson = CheckUserRole(request()->_current_user);
        $salesOrderItemList = SalesOrder::getInvoiceableConfirmedSalesOrderItemStat($customerId);
        $salesOrderIds = array_values(array_unique($salesOrderItemList->pluck('sales_order_id')->toArray()));
        $salesOrders = SalesOrder::whereIn('id', $salesOrderIds);
        if($salesPerson){
            $salesOrders = $salesOrders->where('sales_person_id',request()->_current_user->id);
        }
        $salesOrders = $salesOrders->orderBy('created_at', 'desc')->get();

        if(count($salesOrders) > 0){
            $addedInvoices = null;
            $addedShipCharges = 0;
            foreach ($salesOrders as $salesOrder){
                $addedInvoices = $this->salesOrderService->salesOrderInvoiceList($salesOrder->id);

                if($addedInvoices != null){
                    foreach($addedInvoices as $addedInvoice){
                        if($addedInvoice->shipping_charge > 0){
                            $addedShipCharges = $addedShipCharges + $addedInvoice->shipping_charge;
                        }
                    }
                }
                if($addedShipCharges >= $salesOrder->shipping_charge){
                    $salesOrder->shipping_charge = 0;
                }else if($addedShipCharges < $salesOrder->shipping_charge){
                    $salesOrder->shipping_charge = $salesOrder->shipping_charge - $addedShipCharges;
                }
            }
        }

        $salesOrderItemList = $salesOrderItemList->groupBy('sales_order_id');
        $currencySymbol = request()->get('_current_organization')->baseCurrency->symbol;
        foreach($salesOrders as $salesOrder) {
            $salesOrder['currency_symbol'] = $currencySymbol;
            $salesOrder['sales_order_item_details'] =
                isset($salesOrderItemList[$salesOrder->id]) ? $salesOrderItemList[$salesOrder->id] : [];
        }
        return ['sale_orders' => $salesOrders, 'customer' => $this->getCustomerList($customerId)];
    }
    /**
     * Returns Estimate invoice create data
     *
     * @param $estimateId
     * @return array
     */
    public function convertEstimateToInvoice($estimateId)
    {

        $organizationId = request()->_current_user->current_organization_id;
        //check module permission if modeule has permission to convert
        $userId = request()->get('_current_user')->id;
        $moduleName = 'invoices';
        //check Estimate Module Permission
        $checkEstimateModulePermission = CheckEstimateModulePermission( $userId , $organizationId , $moduleName);
        if($checkEstimateModulePermission == false){
            abort(401, 'Module Permission Access Denied');
        }

        $estimate = with(new EstimatesService())->show($estimateId);
        if($estimate->status !== 'accepted'){
            abort(401, 'Estimates with '.$estimate->status.' status cannot be Converted to Invoice');
        }
        $data = [
            "adjustment" => isset($estimate->adjustment) ? $estimate->adjustment : null,
            "customer_id" => isset($estimate->customer_id) ? $estimate->customer_id: null,
            "discount_type" => isset($estimate->discount_type) ? $estimate->discount_type : null,
            "due_date" => isset($estimate->estimate_date) ? $estimate->estimate_date : null,
            "invoice_date" => isset($estimate->estimate_date) ? $estimate->estimate_date : null,
            "invoice_no" =>  Invoice::getNextInvoiceNo(request()->get('_current_organization')->id),
//            "invoice_no" => $this->getNextInvoiceNo(),
            "invoice_terms" => [
                "id" => null,
                "name" => null,
                "label" => null,
                "value" => null,
                "org_id" => null
            ],
            "customer_note" => isset($estimate->customer_note) ? $estimate->customer_note : null,
            "order_no" => null,
            "sales_person_id" => isset($estimate->sales_person_id) ? $estimate->sales_person_id : null,
            "shipping_charge" => isset($estimate->shipping_charge) ? $estimate->shipping_charge : null,
            "terms_and_condition" => isset($estimate->terms_and_condition) ? $estimate->terms_and_condition : null,
            "billing_address_id" => isset($estimate->billing_address_id) ? $estimate->billing_address_id : null,
            "shipping_address_id" => isset($estimate->shipping_address_id) ? $estimate->shipping_address_id : null,
            "discount_level" => isset($estimate->discount_level) ? $estimate->discount_level : null,
            "discount_transaction_level" => isset($estimate->discount_transaction_level) ? $estimate->discount_transaction_level : 0,
            "status" => "sent",
        ];

        foreach ($estimate->estimatesDetails as $estimatesItems) {
            $item = $estimatesItems->items;
            $invoiceItemDetails[] = [
                'id' => $item->id,
                'item_name' => $item->name,
                'warehouse_id' => $estimatesItems->warehouse_id,
                'quantity' => $estimatesItems->quantity,
                'discount_item_level' =>  $estimatesItems->discount_item_level,
                'discount_type' => $estimatesItems->discount_type,
                'extra_description' => $estimatesItems->extra_description,
                'sort_order' => $estimatesItems->sort_order,
                'rate' => $estimatesItems->rate,
                'tax_id' => $estimatesItems->tax_id,
                'tax_name' => $estimatesItems->tax_name,
                'tax_rate' => $estimatesItems->tax_rate,
                'tax_amount' => $estimatesItems->tax_amount,
                'amount' => $estimatesItems->amount
            ];
        }
        $data["items"] = $invoiceItemDetails;
        $invoice = $this->store($data);

        $estimates= Estimates::find($estimateId);
        $estimates->status='closed';
        $estimates->invoice_status='invoiced';
        $estimates->invoice_id=$invoice->id;
        $estimates->convert_status = 'invoiced';
        $estimates->update();
        DB::commit();
        return $invoice;

    }

    /**
     * store invoice
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $useBaseCurrency = (isset($data['currency_id']) && $data['currency_id'] == request()->get('_current_organization')->base_currency_id) ? true : false;
        //$preProcessedData = $this->preProcessItems($data);
        $preProcessedData = $this->preProcessBaseCurrencyItems($data, $useBaseCurrency);
        $invoiceItems = $preProcessedData['invoiceItems'];
        $exchangeRate = isset($data['exchange_rate']) ? $data['exchange_rate'] : 1;
        $total = $preProcessedData['total'];
        $exchangedTotal = $preProcessedData['exchanged_total'];
        if(isset($data['total']) && ($total != $data['total'])){
            abort(403, __('common.total_not_equal'));
        }

        $addedInvoices = null;
        $addedShipCharges = 0;
        $saleOrderShipCharges = 0;
        $addShipChargesAllowed = true;

        $removeChecks = false;
        checkInventoryDate($organizationId, date('Y-m-d H:i:s', strtotime($data['invoice_date'])), 'Invoice' );
        foreach($invoiceItems as $item){
            if($removeChecks == true){
                continue;
            }
            if($item['sales_order_id'] == null){
                $removeChecks = true;
            }
        }

        if($removeChecks === false) {
            $saleOrderId = array_unique(array_filter(collect($invoiceItems)->pluck('sales_order_id')->toArray()));

            if (count($saleOrderId) > 0) {
                foreach ($saleOrderId as $id) {
                    $salesOrder = SalesOrder::where('id', $id)
                        ->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->first();

                    if ($salesOrder->shipping_charge > 0) {
                        $saleOrderShipCharges = $saleOrderShipCharges + $salesOrder->shipping_charge;
                    }

                    $addedInvoices = $this->salesOrderService->salesOrderInvoiceList($id);



                    if ($addedInvoices != null) {
                        foreach ($addedInvoices as $addedInvoice) {
                            if ($addedInvoice->shipping_charge > 0) {
                                $addedShipCharges = $addedShipCharges + $addedInvoice->shipping_charge;
                            }
                        }
                    }
                }
            }

            if ($addedShipCharges >= $saleOrderShipCharges && $data['shipping_charge'] > 0) {
                $addShipChargesAllowed = false;
                abort(422, 'Entered shipment charges is greater than actual remaining shipment charges');
            } else if ($addedShipCharges < $saleOrderShipCharges && (($saleOrderShipCharges - $addedShipCharges) < $data['shipping_charge']) && $data['shipping_charge'] > 0) {
                $addShipChargesAllowed = false;
                abort(422, 'shipment charges cannot be added, larger than actual shipment charges');
            }
        }

        $dueDate = null;
        if(isset($data['due_date']) && $data['due_date']) {
            $dueDate = Carbon::parse($data['due_date'])->endOfDay();
        }

        if(isset($data['billing_address_id'])&& $data['billing_address_id'] != null)
        {
            $billingAddress = $this->processContactAddress($data['billing_address_id'])['contactAddress'];
        }else{
            $billingAddress = $this->processContactAddressByTypeAndCutomerId('billing', $data['customer_id']);
        }
        if(isset($data['shipping_address_id']) && $data['shipping_address_id'] != null)
        {
            $shippingAddress = $this->processContactAddress($data['shipping_address_id'])['contactAddress'];
        }else{
            $shippingAddress = $this->processContactAddressByTypeAndCutomerId('shipping', $data['customer_id']);
        }
        $contact = null;
        if(isset($data['customer_id']) && $data['customer_id']) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }
        if(!$contact){
            abort(422,'Cannot create an invoice with an inactive customer');
        }

        $invNo = $data['invoice_no'];
        $count = Invoice::withTrashed()->where(["invoice_no"=>$invNo,"organization_id"=>$organizationId])->exists();
        if($count){
            // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
            //abort(422, 'Blocked due to some Illegal Operation');
            $invNo = Invoice::getNextInvoiceNo($organizationId);
        }
        $newInvoiceStatus = 'draft';
   /*     if(isset($data['estimate_id'])){
            $estimate_pref = $this->preferenceService->getEstimatePreference();
        if($estimate_pref->preferences->estimate_to_invoice_status == 'draft') {
            $newInvoiceStatus = 'draft';
        }elseif($estimate_pref->preferences->estimate_to_invoice_status == 'send' && $total == 0){
            $newInvoiceStatus = 'paid';
        }elseif($estimate_pref->preferences->estimate_to_invoice_status == 'send'){
            $newInvoiceStatus = 'sent';
        }
        }else{*/
            if (isset($data['status']) && $data['status'] == 'sent' && $total == 0) {
                $newInvoiceStatus = 'paid';
            }elseif(isset($data['status']) && $data['status'] == 'sent'){
                $newInvoiceStatus = 'sent';
            }
//        }

        DB::beginTransaction();
        $invoice = Invoice::create([
            'customer_id' => $data['customer_id'],
            'order_no' => isset($data['order_no']) ? $data['order_no'] : null,
            'display_name' => isset($data['customer_id']) ? $contact->display_name : null,
            'billing_address_id' => isset($data['billing_address_id'])?$data['billing_address_id'] : null,
            'shipping_address_id' => isset($data['shipping_address_id'])?$data['shipping_address_id'] : null,
            'billing_address' => isset($billingAddress) ? json_encode($billingAddress) : null,
            'shipping_address' => isset($shippingAddress) ? json_encode($shippingAddress) : null,
            'invoice_no' => $invNo,
            'invoice_date' => date('Y-m-d', strtotime($data['invoice_date'])). ' 00:00:00',
            'estimate_id' => isset($data['estimate_id']) ? $data['estimate_id'] : null,
            'due_date' => date('Y-m-d', strtotime($data['due_date'])). ' 23:59:59',
            'note' => isset($data['note']) ? $data['note'] : null,
            'discount_level' => isset($data['discount_level']) ? $data['discount_level'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] / $exchangeRate : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            //'adjustment' => ($addAdjustmentAllowed) ? $data['adjustment'] : 0,
            'adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] / $exchangeRate : 0,
            'shipping_charge' => ($addShipChargesAllowed) ? $data['shipping_charge'] / $exchangeRate : 0,
            'total' => $total,
            'payment_due' => $total,
            'status' => $newInvoiceStatus,
            'platform_type' => config('app.platform_type'),
            'exchange_rate' => isset($data['exchange_rate']) ? $data['exchange_rate'] : 1,
            'exchanged_total' => $exchangedTotal,
            'exchanged_payment_due' => $exchangedTotal,
            'exchanged_discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'exchanged_adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] : 0,
            'exchanged_shipping_charge' => ($addShipChargesAllowed) ? $data['shipping_charge'] : 0,
            'base_currency_id' => request()->get('_current_organization')->base_currency_id,
            'currency_id' => isset($data['currency_id']) ? $data['currency_id'] :request()->get('_current_organization')->base_currency_id,
            'invoice_term_name' => isset($data['invoice_terms']['name']) ? $data['invoice_terms']['name'] : null,
            'invoice_term_value' => isset($data['invoice_terms']['value']) ? $data['invoice_terms']['value'] : null,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
        ]);

        if($invoice){
            $count = Invoice::where(["invoice_no" => $invoice->invoice_no, "organization_id" => $invoice->organization_id])->count();
            if($count > 1){
                $nextInvoiceNo = Invoice::getNextInvoiceNo(request()->get('_current_organization')->id);
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $invoice->update(['invoice_no' => $nextInvoiceNo]);
//                $invoice->update(['invoice_no' => $this->getNextInvoiceNo()]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }

        foreach ($invoiceItems as $value) {

            $item = Item::where('id',$value['item_id'])->where('is_active',1)->first();
            if(!$item){
                abort(422,'Cannot create invoice against an inactive product');
            }

            InvoiceItemDetail::create([
                'invoice_id' => $invoice->id,
                'item_id' => $value['item_id'],
                'sales_order_id' => $value['sales_order_id'],
                'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                'warehouse_id' => $value['warehouse_id'],
                'item_name' => $value['item_name'],
                'quantity' => $value['quantity'],
                'discount_item_level' => $value['discount_item_level'],
                'discount_type' => $value['discount_type'],
                'extra_description' => $value['extra_description'],
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'rate' => $value['rate'],
                'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                'tax_name' => $value['tax_name'],
                'tax_rate' => $value['tax_rate'] ?
                    $value['tax_rate'] : 0,
                'tax_amount' => $value['tax_amount'] ?
                    $value['tax_amount'] : 0,
                'amount' => $value['amount'],
                'exchanged_rate' => $value['exchanged_rate'],
                'exchanged_tax_amount' => $value['exchanged_tax_amount'] ? $value['exchanged_tax_amount'] : null,
                'exchanged_amount' => $value['exchanged_amount'],
                'exchanged_discount_item_level' => $value['exchanged_discount_item_level'],
                'estimate_id' => $value['estimate_id'],
                'estimate_item_detail_id' => $value['estimate_item_detail_id'],
                'platform_type' => config('app.platform_type'),
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
            $saleOrderId=$value['sales_order_id'];
        }
        if($saleOrderId != null){
            $salesOrder = SalesOrder::where('id', $saleOrderId)->update(['status'=>'confirmed']);
        }

        $salesOrderuniqueIds = array_unique(array_filter(collect($invoiceItems)->pluck('sales_order_id')->toArray()));
        foreach ($salesOrderuniqueIds as $value) {
            $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($value);
            $this->salesOrderService->salesOrderConfirmStatusForInvoiceAndPackage($value);
        }

        $salesOrderNumbersMappedWithInvoices = SalesOrder::whereIn('id', $salesOrderuniqueIds)
            ->orderBy('created_at', 'asc')
            ->pluck('sales_order_no')
            ->toArray();

        if(isset($data['profile_name']) && $data['profile_name'] != null){
            $nextRecurringInvoiceDate =  $this->nextRecurringInvoiceDate($data['start_date'],$data['end_date'],$data['repeat_duration'])? : null;
            $recurrInvoice = [
                'profile_name' => isset($data['profile_name']) ? $data['profile_name'] : null,
                'order_no' => isset($data['order_no']) ? $data['order_no'] : null,
                'repeat_duration' => isset($data['repeat_duration']) ? $data['repeat_duration'] : null,
                'start_date' => isset($data['start_date']) ? $data['start_date'] : null,
                'end_date' => isset($data['end_date']) ? $data['end_date'] : null,
                'recurring_invoice' => isset($data['recurring_invoice']) ? $data['recurring_invoice'] : 1,
                'original_invoice_id' => isset($data['original_invoice_id']) ? $data['original_invoice_id'] : null,
                'next_recurring_inv_date' =>  $nextRecurringInvoiceDate,
                'recurring_status' => $nextRecurringInvoiceDate != null ? 'active':'expired',
            ];
            $invoice->update($recurrInvoice);
            $this->recurringlogActivity(
                $invoice,
                'created',
                'Recurring Invoice created'
            );
        }
        if(isset($data['estimate_id']) && $data['estimate_id'] != null){
            $model = "Estimate";
        }
        else{
            $model = "Sale Order";
        }
        $this->logActivity(
            $invoice,
            'created',
            'Invoice created for ' .$model.'(s)' . implode(', ', $salesOrderNumbersMappedWithInvoices) . '.'
        );
        if(isset($data['estimate_id'])  && $data['estimate_id'] != null){
            $estimateItemDetails = EstimatesItemDetail::where('estimate_id',$data['estimate_id'])->get();
            $checkRemainQuantity = [];
            foreach ($estimateItemDetails as $estimateItemDetail){
                if($estimateItemDetail->quantity === $estimateItemDetail->invoiced){
                    $checkRemainQuantity[] = true;
                }else{
                    $checkRemainQuantity[] = false;
                }
            }
            $estimates= Estimates::find($data['estimate_id']);
            $closedStatus = in_array(false,$checkRemainQuantity) ? $estimates->status : 'closed' ;
            $estimates->status = $closedStatus;
            $estimates->invoice_status = 'invoiced';
            $estimates->invoice_id = $invoice->id;
            $estimates->convert_status = 'invoiced';
            $estimates->update();
        }
        //check estimate is cloned and have attachments then store those attachments
        if(isset($data['is_cloned']) && $data['is_cloned'] == true) {
            if(!isset($data['cloned_id']) && $data['cloned_id'] == null){
                abort(403, "cloned id is required");
            }
            //this code is applied to prevent getting attachments while cloning an item after instruction by PM
            //storeClonedAttachments( $data['cloned_id'], $invoice->id, 'invoice', $organizationId, request()->get('_current_user')->id);
        }

        if($newInvoiceStatus == 'sent' || $newInvoiceStatus == 'paid'){
            $this->handleJournalEntry($invoice->id, request()->get('_current_user')->current_organization_id, $invoice,
                $invoice->customer_id, request()->get('_current_user')->id,'store',$invoice->status);
        }
        foreach ($invoiceItems as $invoiceItem) {
            if($newInvoiceStatus !== 'draft' && $newInvoiceStatus !==  'void' && $invoiceItem['sales_order_id'] == null){
                AddItemSoldQuantity($organizationId,$invoiceItem['item_id'],$invoiceItem['quantity'],'increment');
            }
        }

        DB::commit();
        return $invoice;
    }

    /**
     * Invoice List
     *
     * @param $status
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $start
     * @param $end
     * @param $contactId
     * @param $resolution
     * @param $date_range
     * @param $isApplied
     * @return Invoice[]|\Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public function list($status, $sortBy, $orderBy, $page, $view, $search = null, $start = null, $end = null, $contactId=null , $resolution, $date_range, $isApplied)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $preferences  = with(new PreferenceService())->getInvoicePreference();
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $salesPerson = CheckUserRole(request()->_current_user);
        $userId = request()->get('_current_user')->id;
        $moduleName = 'invoices';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($moduleName);
            $date_range = $userFilterPref['date_range'];
            $start = $userFilterPref['start'];
            $end = $userFilterPref['end'];
            $contactId = $userFilterPref['contact_id'];
            $status = $userFilterPref['status'];
        }
        $invoicePreference = $this->preferenceService->getInvoicePreference()->preferences;
        //check Module Permission
        $CheckModulesPermission = CheckModulesPermission( $userId , $organizationId , $moduleName);
        $baseCurrency = $organization->baseCurrency;

        $invoice = Invoice::with([
        //$invoice = Invoice::select('invoices.*', 'contacts.display_name')->with([
            /*'customer' => function ($query) {
                $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
            },*/
            'currency'
//            ,'creditNotes'
        ])
            //->leftJoin('contacts', 'invoices.customer_id', '=', 'contacts.id')
            //->where('contacts.deleted_at', null)
            ->where('invoices.organization_id', $organizationId);

        $tableSetting = with(new TableSettingService())->list('invoices',$resolution);
        $filterPreference = with(new FilterPreferenceService())->list('invoices');

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){  // books
            $invoice = $invoice->WhereJsonContains('invoices.platform_type',config('app.platformtype_name'));  // books
        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $invoice = $invoice->where(function($query){
                $query->WhereJsonContains('invoices.platform_type',config('app.ims'))  // ims
                ->orWhereJsonContains('invoices.platform_type',config('app.platformtype_name'));  // books
            });
        }
        if($salesPerson){
            if($salesPerson === true){
                if($invoicePreference->show_sales_rep_record == false){
                    $invoice->where('sales_person_id', request()->_current_user->id);
                }
            } else if($salesPerson != 'sales_person'){
                if(isset($invoicePreference->show_admin_records)){
                    $showAllRecords = $invoicePreference->show_admin_records;
                }else{
                    $showAllRecords = false;
                }
                if(!$showAllRecords){
                    $orgUsers = GetOrganizationSalesPersons($organizationId,request()->_current_user->id);
                    $invoice->whereIn('sales_person_id', $orgUsers);
                }

            }
        }
        $date = date("Y-m-d");
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);

            if ($dateRange['start'] === $dateRange['end']) {
                $invoice->whereDate('invoice_date', $dateRange['start'])->get()->toArray();
            } else {
                $invoice->whereBetween('invoice_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        $timeZoneOffset = "+00:01";
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($status) {
            case 'all':
                break;
            case 'overdue':
                if($start && $end){
                    $invoice->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)));
                }
                $invoice->where('due_date', '<', $today)
                    ->whereIn('status', ['sent', 'partially paid']);
                break;
            case 'partially paid':
            case 'due':
                if($start && $end){
                    $invoice->where('due_date', '>=', $today)->
                    where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)));
                }
                if($status == 'due'){
                    $invoice->whereIn('status', ['sent', 'partially paid']);
                }else{
                    $invoice->whereIn('status', ['partially paid']);
                }
                $invoice->where('due_date', '>=', $today);
                break;
            case 'sent':
                if($start && $end){
                    $invoice->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)));
                }
                $invoice->where('due_date', '>', $today)->whereIn('status', ['sent']);
                break;
            // case 'ims':
            //     $invoice->whereJsonContains('invoices.platform_type', 'ims');
            //     break;
            // case 'books':
            //     $invoice->whereJsonContains('invoices.platform_type', 'books');
            //     break;
            default:
                if ($status) {
                    $invoice->where('status', $status);
                }
        }
        $getInvoicesByTheirStatus = $this->getTotalStatusCount($organizationId, $date_range, $start, $end,
            $today, $baseCurrency,$salesPerson,$invoicePreference);
          /* if ($search) {
               $ids = Invoice::searchIds($search); // Ensure this returns the correct IDs
               $invoice->whereIn('invoices.id', $ids);
           }*/
        if($contactId){
            $invoice->where('customer_id', $contactId);
        }
        if ($sortBy != 'display_name' && $sortBy != 'status') {
            if($sortBy == 'invoice_date'){
                $sortBy = 'created_at';
            }
            if($search && $sortBy == "created_at") {
                 $searchStart = $search . '%';
                $searchContains = '%' . $search . '%';

                $invoice->where(function ($query) use ($searchStart, $searchContains) {
                    $query->where('invoice_no', 'like', $searchStart)
                        ->orWhere('invoice_no', 'like', $searchContains)
                        ->orWhere('display_name', 'like', $searchStart)
                        ->orWhere('display_name', 'like', $searchContains)
                        ->orWhere('order_no', 'like', $searchStart)
                        ->orWhere('order_no', 'like', $searchContains);
                });
            }
            $invoice->orderBy($sortBy, $orderBy);
            $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'invoice');
            return [
                'invoices' => $view ? $invoice->paginate($view) : $invoice->get(),
                'table_setting' =>$tableSetting,
                'total_paid_invoices' => $getInvoicesByTheirStatus['total_paid'],
                'total_paid_invoices_amount' => $getInvoicesByTheirStatus['total_paid_amount'],
                 'total_sent_invoices' => $getInvoicesByTheirStatus['total_sent'],
                'total_sent_invoices_amount' => $getInvoicesByTheirStatus['total_sent_amount'],
                 'total_over_due_invoices' => $getInvoicesByTheirStatus['total_over_due'],
                'total_over_due_invoices_amount' => $getInvoicesByTheirStatus['total_over_due_amount'],
                'filter_preference' => $filterPreference,
                "show_onboard_screen" => $showOnboardScreen

            ];
        }

        if($search) {
            $invoice->orderByRaw('CASE
                        WHEN invoices.invoice_no LIKE "'.$search.'%" THEN 1
                        WHEN invoices.invoice_no LIKE "%'.$search.'%" THEN 2
                        WHEN contacts.display_name LIKE "'.$search.'%" THEN 3
                        WHEN contacts.display_name LIKE "%'.$search.'%" THEN 4
                        WHEN invoices.order_no LIKE "'.$search.'%" THEN 5
                        WHEN invoices.order_no LIKE "%'.$search.'%" THEN 6
                        ELSE 7
                        END');
        }
        $invoice->orderBy($sortBy, $orderBy);

        $invoice = $invoice->get();
        $data = $invoice->toArray();
        if ($sortBy != 'display_name' && $sortBy == 'status') {
            $keys = array_column($data, $sortBy);
            ($orderBy == 'desc') ? array_multisort($keys, SORT_DESC, $data) : array_multisort($keys, SORT_ASC, $data);
        }
        if ($view) {
            return [
                'invoices' => GetCustomPagination($data,$page,$view),
                'table_setting' =>$tableSetting,
                'total_paid_invoices' => $getInvoicesByTheirStatus['total_paid'],
                'total_paid_invoices_amount' => $getInvoicesByTheirStatus['total_paid_amount'],
                'total_sent_invoices' => $getInvoicesByTheirStatus['total_sent'],
                'total_sent_invoices_amount' => $getInvoicesByTheirStatus['total_sent_amount'],
                'total_over_due_invoices' => $getInvoicesByTheirStatus['total_over_due'],
                'total_over_due_invoices_amount' => $getInvoicesByTheirStatus['total_over_due_amount'],
                'filter_preference' => $filterPreference
            ];
        }
        return [
            'invoices' => $data,
            'table_setting' =>$tableSetting,
            'total_paid_invoices' => $getInvoicesByTheirStatus['total_paid'],
            'total_paid_invoices_amount' => $getInvoicesByTheirStatus['total_paid_amount'],
            'total_sent_invoices' => $getInvoicesByTheirStatus['total_sent'],
            'total_sent_invoices_amount' => $getInvoicesByTheirStatus['total_sent_amount'],
            'total_over_due_invoices' => $getInvoicesByTheirStatus['total_over_due'],
            'total_over_due_invoices_amount' => $getInvoicesByTheirStatus['total_over_due_amount'],
            'filter_preference' => $filterPreference
        ];
    }

    /**
     * process item details before store and update
     *
     * @param array $data
     * @return mixed
     */
    private function preProcessItems($data)
    {
        $itemUniqueTaxIds = array_unique(array_filter(collect($data['items'])->pluck('tax_id')->toArray()));
        $itemIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $taxGroupListGroupedByTaxId = TaxGroup::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $itemListGroupedByItemId = Item::select('id','name')->whereIn('id', $itemIds)->get()->groupBy('id')->toArray();
        $salesOrderItemDetailUniqueIds = array_unique(array_filter(collect($data['items'])->pluck('sales_order_item_detail_id')->toArray()));
        $salesOrderItemDetailListGroupedBysalesOrderItemDetailId =
            SalesOrderItemDetail::whereIn('id', $salesOrderItemDetailUniqueIds)->get()->groupBy('id')->toArray();
        $invoiceItems = [];
        $invoiceSubTotal = 0;
        $invoiceSubtotalWithTaxAndDiscount = 0;

        foreach ($data['items'] as $value) {
            $temp = [];
            $temp['item_id'] = $value['id'];
            $temp['invoice_item_detail_id'] = isset($value['invoice_item_detail_id']) ? $value['invoice_item_detail_id'] : null;
            $temp['item_name'] = $itemListGroupedByItemId[$value['id']][0]['name'];
            $temp['quantity'] = $value['quantity'];
            $temp['rate'] = $value['rate'];
            $temp['tax_type'] = isset($value['tax_type']) ? $value['tax_type'] : null;
            if(isset($value['tax_type']) && $value['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($value['tax_id'] , $value['quantity'] , $value['rate']);
                $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                $temp['tax_name'] = isset($value['tax_id']) ? $taxGroupListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
                //  $temp['tax_amount'] = isset($value['tax_id']) ? ($value['rate'] * $value['quantity'] * $temp['tax_rate']) / 100 : null;
            }else{
                $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                $temp['tax_name'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
                $temp['tax_amount'] = isset($value['tax_id']) ? ($value['rate'] * $value['quantity'] * $temp['tax_rate']) / 100 : null;
            }
            // $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
            // $temp['tax_name'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
            // $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
            // $temp['tax_amount'] = isset($value['tax_id']) ? ($value['rate'] * $value['quantity'] * $temp['tax_rate']) / 100 : null;
            $temp['sales_order_item_detail_id'] = isset($value['sales_order_item_detail_id']) ? $value['sales_order_item_detail_id']: null;
            $temp['sales_order_id'] = isset($value['sales_order_item_detail_id']) ?
                $salesOrderItemDetailListGroupedBysalesOrderItemDetailId[$value['sales_order_item_detail_id']][0]['sales_order_id'] : null;
            $temp['estimate_id'] = isset($value['estimate_id']) ? $value['estimate_id'] : null;
            $temp['estimate_item_detail_id'] = isset($value['estimate_item_detail_id']) ? $value['estimate_item_detail_id'] : null;
            $temp['warehouse_id'] = isset($value['warehouse_id']) ? $value['warehouse_id'] : null ;

            $temp['discount_item_level'] = isset($value['discount_item_level']) ? $value['discount_item_level'] : null;
            $temp['discount_type'] = isset($value['discount_type']) ? $value['discount_type'] : null;

            $temp['extra_description'] = isset($value['extra_description']) ? $value['extra_description'] : null;
            $temp['sort_order'] = isset($value['sort_order']) ? $value['sort_order'] : 0;
            $itemDiscountType = isset($value['discount_type']) ? $value['discount_type'] : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($value['discount_item_level']) ? $value['discount_item_level'] : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($value['discount_item_level']) ? ($value['rate'] * $value['quantity'] * $value['discount_item_level']) / 100 : 0;
                    break;
            }
            $temp['amount_without_tax_and_discount'] = sprintf("%01.2f",$value['rate'] * $value['quantity']);
            $temp['amount'] = sprintf("%01.2f",$temp['amount_without_tax_and_discount'] + $temp['tax_amount'] - $itemDiscount);

            $invoiceItems[] = $temp;
            $invoiceSubTotal = sprintf("%01.2f",(float) $invoiceSubTotal + $temp['amount_without_tax_and_discount']);
            $invoiceSubtotalWithTaxAndDiscount = sprintf("%01.2f",(float) $invoiceSubtotalWithTaxAndDiscount + $temp['amount']);
        }
        $transactionDiscountType = isset($data['discount_type']) ? $data['discount_type'] : null;
        $transactionDiscount = 0;

        switch ($transactionDiscountType) {
            case 'amount':
                $transactionDiscount = isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0;
                break;
            case 'percent':
                $transactionDiscount = isset($data['discount_transaction_level']) ? ($invoiceSubTotal * $data['discount_transaction_level']) / 100 : 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ? $data['adjustment'] : 0;
        $shippingCharge = isset($data['shipping_charge']) ? $data['shipping_charge'] : 0;
        $discount = formatNumber($transactionDiscount,'price');
        $invoiceSubtotalWithTaxAndDiscount2 = formatNumber($invoiceSubtotalWithTaxAndDiscount,'price');
        $adjustment2 = formatNumber($adjustment,'price');
        $shippingCharge2 = formatNumber($shippingCharge,'price');
        $total = sprintf("%01.2f",$invoiceSubtotalWithTaxAndDiscount2 - $discount + $adjustment2 + $shippingCharge2);
        if($total < 0) {
            abort(422, "Total can not be negative.");
        }
        return [
            'invoiceItems' => $invoiceItems,
            'total' => $total,
        ];
    }

    /**
     * process item details before store and update
     *
     * @param array $data
     * @return mixed
     */
    private function preProcessBaseCurrencyItems($data, $useBaseCurrency)
    {
        $exchangeRate = $data['exchange_rate'] ?? 1;
        $itemUniqueTaxIds = array_unique(array_filter(collect($data['items'])->pluck('tax_id')->toArray()));
        $itemIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $taxGroupListGroupedByTaxId = TaxGroup::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $itemListGroupedByItemId = Item::select('id', 'name','tax_per_measurement','pack_quantity','volume_per_piece')->whereIn('id', $itemIds)->get()->groupBy('id')->toArray();
        $salesOrderItemDetailUniqueIds = array_unique(array_filter(collect($data['items'])->pluck('sales_order_item_detail_id')->toArray()));
        $salesOrderItemDetailListGroupedBysalesOrderItemDetailId =
            SalesOrderItemDetail::whereIn('id', $salesOrderItemDetailUniqueIds)->get()->groupBy('id')->toArray();

        $invoiceItems = [];
        $invoiceSubTotal = 0;
        $exchangedInvoiceSubTotal = 0;
        $invoiceSubtotalWithTaxAndDiscount = 0;
        $exchangesInvoiceSubtotalWithTaxAndDiscount = 0;

        foreach ($data['items'] as $value) {
            if (isset($value['discount_type']) && $value['discount_type'] == 'percent') {
                $exchanged_discount_item_level = $value['discount_item_level'];
                $discount_item_level = $value['discount_item_level'];
            } else {
                $exchanged_discount_item_level = $value['discount_item_level'];
                $discount_item_level = $value['discount_item_level'] / $exchangeRate;
            }

            $temp = [];
            $temp['item_id'] = $value['id'] ?? null;
            $temp['invoice_item_detail_id'] = $value['invoice_item_detail_id'] ?? null;
            $temp['item_name'] = $itemListGroupedByItemId[$value['id']][0]['name'] ?? $value['name'] ?? null;
            $temp['quantity'] = $value['quantity'];
            $temp['rate'] = $value['rate'] / $exchangeRate;
            $temp['exchanged_rate'] = $value['rate'];


            $temp['tax_type'] = $value['tax_type'] ?? null;
            if (isset($value['tax_type']) && $value['tax_type'] == 'group') {
                $taxGroup = $this->taxGroup($value['tax_id'], $value['quantity'], $value['rate']);
                $temp['tax_id'] = $value['tax_id'] ?? null;
                $temp['tax_name'] = $taxGroupListGroupedByTaxId[$value['tax_id']][0]['name'] ?? null;
                $temp['tax_rate'] = $taxGroup['rate'] ?? null;
                $temp['current_tax_type'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['type'] : 'percentage';
                $getTaxAmount = isset($value['tax_id']) ? $this->getTaxAmount($temp['rate'],$temp['exchanged_rate'],$temp['current_tax_type'],$temp['tax_rate'],
                    $itemListGroupedByItemId[$value['id']][0], $temp['quantity'],$value['tax_id'],$exchangeRate) : null;
                $temp['tax_amount'] = isset($value['tax_id']) ? $getTaxAmount['tax_amount'] : null;
                $temp['exchanged_tax_amount'] = isset($value['tax_id']) ? $getTaxAmount['exchanged_tax_amount'] : null;
            } else {
                $temp['tax_id'] = $value['tax_id'] ?? null;
                $temp['tax_name'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
                $temp['current_tax_type'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['type'] : 'percentage';
                $getTaxAmount = isset($value['tax_id']) ? $this->getTaxAmount($temp['rate'],$temp['exchanged_rate'],$temp['current_tax_type'],$temp['tax_rate'],
                    $itemListGroupedByItemId[$value['id']][0], $temp['quantity'],$value['tax_id'],$exchangeRate) : null;
                $temp['tax_amount'] = isset($value['tax_id']) ? $getTaxAmount['tax_amount'] : null;
                $temp['exchanged_tax_amount'] = isset($value['tax_id']) ? $getTaxAmount['exchanged_tax_amount'] : null;
            }
            $temp['sales_order_item_detail_id'] = $value['sales_order_item_detail_id'] ?? null;
            $temp['sales_order_id'] = isset($value['sales_order_item_detail_id'])
                ? $salesOrderItemDetailListGroupedBysalesOrderItemDetailId[$value['sales_order_item_detail_id']][0]['sales_order_id']
                : null;
            $temp['estimate_id'] = $value['estimate_id'] ?? null;
            $temp['estimate_item_detail_id'] = $value['estimate_item_detail_id'] ?? null;
            $temp['warehouse_id'] = $value['warehouse_id'] ?? null;

            $temp['discount_item_level'] = $discount_item_level;
            $temp['exchanged_discount_item_level'] = $exchanged_discount_item_level;
            $temp['discount_type'] = $value['discount_type'] ?? null;
            $temp['extra_description'] = $value['extra_description'] ?? null;
            $temp['sort_order'] = $value['sort_order'] ?? 0;

            $itemDiscountType = $value['discount_type'] ?? null;
            $itemDiscount = 0;
            $exchangedItemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($value['discount_item_level']) ? $value['discount_item_level'] / $exchangeRate : 0;
                    $exchangedItemDiscount = $value['discount_item_level'] ?? 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($value['discount_item_level']) ? ($temp['rate'] * $value['quantity'] * $value['discount_item_level']) / 100 : 0;
                    $exchangedItemDiscount = isset($value['discount_item_level']) ? ($temp['exchanged_rate'] * $value['quantity'] * $value['discount_item_level']) / 100 : 0;
                    break;
            }
            $temp['amount_without_tax_and_discount'] = sprintf("%01.2f", $temp['rate'] * $value['quantity']);
            $temp['exchanged_amount_without_tax_and_discount'] = sprintf("%01.2f", $temp['exchanged_rate'] * $value['quantity']);
            $temp['amount'] = sprintf("%01.2f", $temp['amount_without_tax_and_discount'] + $temp['tax_amount'] - $itemDiscount);
            $temp['exchanged_amount'] = sprintf("%01.2f", $temp['exchanged_amount_without_tax_and_discount'] + $temp['exchanged_tax_amount'] - $exchangedItemDiscount);
            $temp['exchange_rate'] = $exchangeRate;

            $invoiceItems[] = $temp;

            $invoiceSubTotal = sprintf("%01.2f", (float)$invoiceSubTotal + $temp['amount_without_tax_and_discount']);
            $exchangedInvoiceSubTotal = sprintf("%01.2f", (float)$exchangedInvoiceSubTotal + $temp['exchanged_amount_without_tax_and_discount']);
            $invoiceSubtotalWithTaxAndDiscount = sprintf("%01.2f", (float)$invoiceSubtotalWithTaxAndDiscount + $temp['amount']);
            $exchangesInvoiceSubtotalWithTaxAndDiscount = sprintf("%01.2f", (float)$exchangesInvoiceSubtotalWithTaxAndDiscount + $temp['exchanged_amount']);
        }

        $transactionDiscountType = $data['discount_type'] ?? null;
        $transactionDiscount = 0;
        $exchangeRateTransactionDiscount = 0;

        switch ($transactionDiscountType) {
            case 'amount':
                $transactionDiscount = $data['discount_transaction_level'] / $exchangeRate ?? 0;
                $exchangeRateTransactionDiscount = $data['discount_transaction_level'] ?? 0;
                break;
            case 'percent':
                $transactionDiscount = isset($data['discount_transaction_level']) ? ($invoiceSubTotal * $data['discount_transaction_level']) / 100 : 0;
                $exchangeRateTransactionDiscount = isset($data['discount_transaction_level']) ? ($exchangedInvoiceSubTotal * $data['discount_transaction_level']) / 100 : 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ? $data['adjustment'] / $exchangeRate : 0;
        $exchangedAdjustment = $data['adjustment'] ?? 0;
        $shippingCharge = isset($data['shipping_charge']) ? $data['shipping_charge'] / $exchangeRate : 0;
        $exchangedShippingCharge = $data['shipping_charge'] ?? 0;

        $discount = formatNumber($transactionDiscount, 'price');
        $exchangedDiscount = formatNumber($exchangeRateTransactionDiscount, 'price');
        $invoiceSubtotalWithTaxAndDiscount2 = formatNumber($invoiceSubtotalWithTaxAndDiscount, 'price');
        $exchangedInvoiceSubtotalWithTaxAndDiscount2 = formatNumber($exchangesInvoiceSubtotalWithTaxAndDiscount, 'price');
        $adjustment2 = formatNumber($adjustment, 'price');
        $exchangedAdjustment2 = formatNumber($exchangedAdjustment, 'price');
        $shippingCharge2 = formatNumber($shippingCharge, 'price');
        $exchangedShippingCharge2 = formatNumber($exchangedShippingCharge, 'price');

        $total = sprintf("%01.2f", $invoiceSubtotalWithTaxAndDiscount2 - $discount + $adjustment2 + $shippingCharge2);
        $exchangedTotal = sprintf("%01.2f", $exchangedInvoiceSubtotalWithTaxAndDiscount2 - $exchangedDiscount + $exchangedAdjustment2 + $exchangedShippingCharge2);
        if ($total < 0) {
            abort(422, "Total can not be negative.");
        }

        return [
            'invoiceItems' => $invoiceItems,
            'total' => $total,
            'exchanged_total' => $exchangedTotal,
        ];
    }

    /**
     * get invoice details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id ,$clone=false)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $data['invoice_info'] = Invoice::where('id', $id)
            ->where('organization_id', $organizationId)
            ->with([
                'invoiceDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' =>
                            function ($query) {
                                $query->select(['id', 'name', 'sku', 'unit', 'type', 'inventory_type', 'images', 'upc',
                                    'mpn', 'ean', 'isbn','tax_per_measurement', 'pack_quantity', 'volume_per_piece']);
                                $query->setEagerLoads(['stocks' => function ($query) {
                                    $query->setEagerLoads(['warehouse' => function ($query) {
                                        $query->setEagerLoads([]);
                                    }]);
                                }]);
                            },
                        'tax' => function ($query) {
                            $query->select(['id', 'name', 'rate', 'authority','type']);
                        },
                        'salesOrderItemDetail' => function ($query) {
                            $query->select([
                                'id', 'sales_order_id', 'item_id', 'item_name', 'quantity as ordered_quantity',
                                'invoiced as invoiced_quantity'
                            ]);
                        }
                    ]);
                },
//                'customer' => function ($query) {
//                    $query->select(['id', 'company_name', 'display_name', 'email']);
//                },
                'customer',
                'invoiceCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                },
//                'creditNotes',
                'salesPerson'
            ])
            ->first();

        if(!$data['invoice_info']) {
            abort(422, 'Invoice not found.');
        }
        $salesPerson = CheckUserRole(request()->_current_user);
        if($salesPerson == 'sales_person' && ($data['invoice_info']['sales_person_id'] != request()->_current_user->id)){
            $invoicePreference = $this->preferenceService->getInvoicePreference()->preferences;
            if($invoicePreference->show_sales_rep_record == false) {
                abort(403, "Access is not allowed.");
            }
        }
        if($data['invoice_info']['billing_address'] != null)
        {
            $data['invoice_info']['billing_address'] = json_decode($data['invoice_info']['billing_address']);
        }

        $discount = 0;
        $exchangedDiscount = 0;
        foreach ($data['invoice_info']['invoiceDetails'] as $detail){
            if($clone == true){
                $detail->sales_order_id =null;
                $detail->sales_order_item_detail = null;
                $detail->sales_order_item_detail_id =null;
            }
            $itemDiscountType = isset($detail->discount_type) ? $detail->discount_type : null;
            $itemDiscount = 0;
            $exchangedItemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($detail->discount_item_level) ? $detail->discount_item_level : 0;
                    $exchangedItemDiscount = isset($detail->exchanged_discount_item_level) ? $detail->exchanged_discount_item_level : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($detail->discount_item_level) ? ($detail->rate * $detail->quantity * $detail->discount_item_level) / 100 : 0;
                    $exchangedItemDiscount = isset($detail->exchanged_discount_item_level) ? ($detail->exchanged_rate * $detail->quantity * $detail->exchanged_discount_item_level) / 100 : 0;
                    break;
            }
            $discount = $discount + $itemDiscount;
            $exchangedDiscount = $exchangedDiscount + $exchangedItemDiscount;
        }
        $data['invoice_info']['discount'] =  round($discount, 2);
        $data['invoice_info']['exchanged_discount'] =  round($exchangedDiscount, 2);
//        $data['invoice_info']['attachments']  = Attachment::where(['model'=>'invoice', 'subject_id' => $id])->get();

        // $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $data['base_currency'] = ($clone) ? Currency::getOrganizationAllBaseCurrency() : Currency::getCurrency($data['invoice_info']['currency_id'],$organizationId);
        $uniqueSalesOrderIds = array_unique(array_filter($data['invoice_info']['invoiceDetails']->pluck('sales_order_id')->toArray()));
//        $data['invoice_info']['sales_orders'] = SalesOrder::select('id', 'sales_order_no', 'status', 'order_date', 'expected_shipment_date')->with('sync_order')
        $data['invoice_info']['sales_orders'] = SalesOrder::select('id', 'sales_order_no', 'status', 'order_date', 'expected_shipment_date')
            ->whereIn('id', $uniqueSalesOrderIds)
            ->get();
//        $data['invoice_info']['sync_order'] = (isset($data['invoice_info']['sales_orders'][0]) && $data['invoice_info']['sales_orders'][0]->sync_order) ? true : false;
        $data['warehouses'] = $this->getWarehouseList();
        $data['invoice_info']['payment_made'] = formatNumber(Invoice::paymentRecord($id,request()->_current_user->current_organization_id),'price');
        $data['invoice_info']['exchanged_payment_made'] = formatNumber(Invoice::exchangedPaymentRecord($id,$organizationId),'price');
        $data['invoice_info']['payment_via_credits'] = formatNumber(Invoice::paymentViaCredit($id,request()->_current_user->current_organization_id),'price');
        // $data['invoice_info']->base_currency = with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id);
        $data['invoice_info']->base_currency = Currency::getOrganizationAllBaseCurrency();
        $utilizeableCreditNotes = CreditNotes::AllUtilizeableCreditNotesExists($organizationId,$data['invoice_info']->customer_id);
        $excessPayments = AdvancePayment::AllCustomerExcessPayments($organizationId,$data['invoice_info']->customer_id);
        $data['utilizeableCredits'] = ($utilizeableCreditNotes || count($excessPayments) > 0) ? true : false;
        //$data['total_unusedcredits'] = with(new ContactService())->getCustomerCredits(2, $data['invoice_info']->customer_id, $organizationId);
        $total_unusedcredits = $this->getCustomerCredits($data['invoice_info']->customer_id, $organizationId);
        $data['total_unusedcredits'] = $total_unusedcredits;
        //this check is applied to prevent getting attachments while cloning an item after instruction by PM
        if($clone == true){
            $data['invoice_info']['attachments'] = [];
        }else{
            $data['invoice_info']['attachments'] = Attachment::getAttachments($organizationId,$id,'invoice');
        }

        $data['exchanged_currency'] = (isset($data['invoice_info']['currency_id']) && $data['invoice_info']['currency_id'] != request()->get('_current_organization')->base_currency_id) ? true : false;
        return $data;
    }

    private function getCustomerCredits($contactId, $organizationId)
    {
        $credit = 0;
        $all_credits = CreditNotes::where(['customer_id' => (int)$contactId, 'organization_id' => (int)$organizationId])->whereNotIn("status", array('draft'))->get();
        //$all_credits = CreditNotes::where(['customer_id' => (int)$contactId, 'organization_id' => (int)$organizationId])->get();
        foreach($all_credits as $cr)  {
            //$data = explode($symbol, $cr->total_credit);
            $credit = $credit + $cr->balance;
        }
        $advancePaymnets = AdvancePayment::where(['customer_id' => (int)$contactId, 'organization_id' => (int)$organizationId, 'type'=>'invoice'])->get();
        foreach ($advancePaymnets as $ap){
            $credit = $credit + $ap->unused_amount;
        }
        return formatNumber($credit,'price');
    }

    /**
     * get invoice details
     *
     * @param integer $invoiceId
     * @param string $type
     * @return mixed
     */
    public function getEditData($invoiceId,$type = null)
    {
        $estimates = null;
        $data = $this->show($invoiceId);
        if($data['exchanged_currency']){
            abort(409, 'Invoice have exchanged currency cannot be editable');
        }
        if($data['invoice_info']->estimate_id && $data['invoice_info']->estimate_id != null){
            $estimates = Estimates::where('id',$data['invoice_info']->estimate_id)->first();
        }
        if($type == null){
        if($data['invoice_info']->status != 'draft'){
            abort(422, 'Only draft invoices can be editable');
        }
        if($data['invoice_info']['sync_order'] == true){
            abort(422, "Invoice is created from ecom channel. Invoice cannot be editable.");
        }
        }
        $invoicePreference = $this->preferenceService->getInvoicePreference();
        $data['taxes'] = $this->taxService->listByName();
        //$data['customers'] = $this->getCustomerList();
        $data['customers'] = Contact::where('organization_id', request()->_current_user->current_organization_id)
            ->where('contact_type_id', 2)
            ->where('is_active', 1)
            ->where('id', $data['invoice_info']['customer_id'])
            ->get();
        $data['customers'] = Contact::getPendingInvoices($data['customers'], request()->_current_user->current_organization_id);
//        $data['discount_preference'] = $this->preferenceService->getDiscountPreference();
        $data['discount_level'] = $data['invoice_info']->discount_level;
        $data['invoice_preference'] = $invoicePreference;
        $data['invoice_terms'] = $this->invoiceTermService->list();
        //$data['invoiceable_items'] = $this->getinvoiceableItemList();
        $data['invoiceable_items'] = [];
        //$data['invoiceable_confirmed_sales_orders'] = $this->getInvoiceableConfirmedSalesOrders($data['invoice_info']['customer']['id']);
        $data['invoiceable_confirmed_sales_orders'] = [];
        $data['warehouses'] = $this->getWarehouseList();
        $data['sales_person'] =  $this->salesOrderService->salesPerson('invoice');
        $data['sales_person_user'] = CheckUserRole(request()->_current_user);
        $data['sales_person_platform'] = 'books';
        $data['show_sales_person_all_records'] = $invoicePreference->preferences->show_sales_rep_record;
        if($data['invoice_info']['sales_person_id']){
            $data['sales_person_platform'] = $data['invoice_info']['salesPerson']['platform_type'];
        }
        //dd($data['sales_person']);
        /*if(isset($data['invoice_info']->invoice_term_name) && $data['invoice_info']->invoice_term_value!= null){
            $data['invoice_info']->invoice_term_id = with(new InvoiceTermService())->getInvoiceTermByNameAndValue(
                $data['invoice_info']->invoice_term_name,
                $data['invoice_info']->invoice_term_value,
                $data['invoice_info']->organization_id
            );
        }else{
            $data['invoice_info']->invoice_term_id  = null;
        }*/
        //dd($data['invoice_info']);
        $data['current_user_id'] = request()->_current_user->id;
        $data['invoice_info']->customer->contact_addresses = $data['invoice_info']->customer->contactAddresses;
        $data['estimates'] = $estimates;
        return $data;
    }

    /**
     * get invoice details
     *
     * @param integer $id
     * @param array $data
     * @return mixed
     */
    public function update($data, $id)
    {
        $invoice = Invoice::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$invoice) {
            abort(422, "Invoice does not exist.");
        }

        $exchangedCurrency = (isset($invoice->currency_id) && $invoice->currency_id != request()->get('_current_organization')->base_currency_id) ? true : false;

        if($exchangedCurrency){
            abort(409, 'Invoice have exchanged currency cannot be updated');
        }
        if($invoice->status == 'sent'){
            abort(422, "Sent Invoices cannot be editable.");
        }
        if (($invoice->getOriginal('status') == 'paid' && $invoice->total != 0) || $invoice->getOriginal('status') == 'partially paid') {
            abort(422,'Invoices with record payments can not be edited.');
        }
        if ($invoice->getOriginal('status') == 'void') {
            abort(422, "You can not edit void invoices.");
        }
        checkInventoryDate(request()->get('_current_user')->current_organization_id, date('Y-m-d H:i:s', strtotime($data['invoice_date'])), 'Invoice' );
        $invoiceTotalBeforeUpdate = $invoice->total;
        $organizationId = request()->get('_current_user')->current_organization_id;
        //$preProcessedData = $this->preProcessItems($data);
        $preProcessedData = $this->preProcessBaseCurrencyItems($data, $exchangedCurrency);
        $invoiceItems = $preProcessedData['invoiceItems'];
        $exchangeRate = isset($data['exchange_rate']) ? $data['exchange_rate'] : 1;
        $total = $preProcessedData['total'];
        $exchangedTotal = $preProcessedData['exchanged_total'];
        if(isset($data['total']) && $total != $data['total']){
            abort(403, "Total not equal");
        }

        $addedInvoices = null;
        $addedShipCharges = 0;
        $saleOrderShipCharges = 0;
        $addShipChargesAllowed = true;

        $removeChecks = false;

        foreach($invoiceItems as $item){
            if($removeChecks == true){
                continue;
            }
            if($item['sales_order_id'] == null){
                $removeChecks = true;
            }
        }

        if($removeChecks === false) {

            $saleOrderId = array_unique(array_filter(collect($invoiceItems)->pluck('sales_order_id')->toArray()));

            if (count($saleOrderId) > 0) {
                foreach ($saleOrderId as $sid) {
                    $salesOrder = SalesOrder::where('id', $sid)
                        ->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->first();
                    if ($salesOrder->shipping_charge > 0) {
                        $saleOrderShipCharges = $saleOrderShipCharges + $salesOrder->shipping_charge;
                    }

                    $addedInvoices = $this->salesOrderService->salesOrderInvoiceList($sid);

                    if ($addedInvoices != null) {
                        foreach ($addedInvoices as $addedInvoice) {
                            if ($invoice->id == $addedInvoice->id) {
                                continue;
                            }
                            if ($addedInvoice->shipping_charge > 0) {
                                $addedShipCharges = $addedShipCharges + $addedInvoice->shipping_charge;
                            }
                        }
                    }
                }
            }

            if ($addedShipCharges >= $saleOrderShipCharges && $data['shipping_charge'] > 0) {
                $addShipChargesAllowed = false;
                abort(422, 'entered Shipment charges are larger than actual remaining shipment charges');
            } else if ($addedShipCharges < $saleOrderShipCharges && (($saleOrderShipCharges - $addedShipCharges) < $data['shipping_charge']) && $data['shipping_charge'] > 0) {
                $addShipChargesAllowed = false;
                abort(422, 'Shipment charges should not be more than non invoiced shipment charges $' . ($saleOrderShipCharges - $addedShipCharges) . '.');
            }
        }

        if(isset($data['billing_address_id'])&& $data['billing_address_id'] != null)
        {
            $billingAddress = $this->processContactAddress($data['billing_address_id'])['contactAddress'];
        }else{
            $billingAddress = $this->processContactAddressByTypeAndCutomerId('billing', $data['customer_id']);
        }
        if(isset($data['shipping_address_id']) && $data['shipping_address_id'] != null)
        {
            $shippingAddress = $this->processContactAddress($data['shipping_address_id'])['contactAddress'];
        }else{
            $shippingAddress = $this->processContactAddressByTypeAndCutomerId('shipping', $data['customer_id']);
        }

//        $newInvoiceStatus = $invoice->getOriginal('status');
        $newInvoiceStatus = 'draft';
        if (isset($data['status']) && $data['status'] == 'sent' && $total == 0) {
            $newInvoiceStatus = 'paid';
        }elseif(isset($data['status']) && $data['status'] == 'sent'){
            $newInvoiceStatus = 'sent';
        }
        if ($invoice->status == 'paid' && $total != 0) {
            $newInvoiceStatus = 'sent';
        }
        if(isset($data['customer_id']) && $data['customer_id']) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }

            // get items ids of payload .
        foreach ($invoiceItems as $key=>$item){
            if(isset($item['estimate_item_detail_id']) && $item['estimate_item_detail_id'] != null){
                //  get estimate items against estimate id ,organization_id and item id
                $estimateItems = EstimatesItemDetail::where(['id' => $item['estimate_item_detail_id'],
                    'item_id'=> $item['item_id'], 'organization_id'=>$organizationId])->first();
                //check if estimate item id and payload item id match or not ,if not matched then abort it here .
                if(!$estimateItems){
                    abort(422, 'Some items may not be matched with estimate items.');
                }
                //check if invoice item quantity is greater than invoice item quantity
                if($item['quantity'] > $estimateItems->quantity){
                    abort(422, 'Invoice item quantity cannot be greater than Estimate item quantity.');
                }
            }

        }

        DB::beginTransaction();
        $invoice->update([
            'customer_id' => $data['customer_id'],
            'order_no' => isset($data['order_no']) ? $data['order_no'] : null,
            'display_name' => isset($data['customer_id']) ? $contact->display_name : null,
            'billing_address_id' => isset($data['billing_address_id']) ? $data['billing_address_id'] : null,
            'shipping_address_id' => isset($data['shipping_address_id']) ? $data['shipping_address_id'] : null,
            'billing_address' => isset($billingAddress) ? json_encode($billingAddress) : null,
            'shipping_address' => isset($shippingAddress) ? json_encode($shippingAddress) : null,
            'invoice_no' => isset($data['invoice_no']) ? $data['invoice_no'] : null,
            'invoice_date' => date('Y-m-d', strtotime($data['invoice_date'])). ' 00:00:00',
            'due_date' => date('Y-m-d', strtotime($data['due_date'])). ' 23:59:59',
            'note' => isset($data['note']) ? $data['note'] : null,
            'discount_level' => isset($data['discount_level']) ? $data['discount_level'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] / $exchangeRate : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            //'adjustment' => ($addAdjustmentAllowed) ? $data['adjustment'] : 0,
            'adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] / $exchangeRate : 0,
            'shipping_charge' => ($addShipChargesAllowed) ? $data['shipping_charge'] / $exchangeRate : 0,
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'total' => $total,
            'payment_due' => $total,
            'status' => $newInvoiceStatus,
            'base_currency_id' => request()->get('_current_organization')->base_currency_id,
            'currency_id' => isset($data['currency_id']) ? $data['currency_id'] :request()->get('_current_organization')->base_currency_id,
            'invoice_term_name' => isset($data['invoice_terms']['name']) ? $data['invoice_terms']['name'] : null,
            'invoice_term_value' => isset($data['invoice_terms']['value']) ? $data['invoice_terms']['value'] : null,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'exchange_rate' => isset($data['exchange_rate']) ? $data['exchange_rate'] : 1,
            'exchanged_total' => $exchangedTotal,
            'exchanged_payment_due' => $exchangedTotal,
            'exchanged_discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'exchanged_adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] : 0,
            'exchanged_shipping_charge' => ($addShipChargesAllowed) ? $data['shipping_charge'] : 0,
        ]);
        $currentinvoiceItemDetailId = array_unique(array_filter(collect($data['items'])->pluck('invoice_item_detail_id')->toArray()));
        $previousInvoiceItemDetails = InvoiceItemDetail::where('invoice_id', $invoice->id)->get();
        $previousinvoiceItemDetailId = $previousInvoiceItemDetails->pluck('id')->toArray();
        $deleteableIds = array_diff($previousinvoiceItemDetailId, $currentinvoiceItemDetailId);
        foreach ($invoiceItems as $value) {
            if (isset($value['invoice_item_detail_id'])) {
                InvoiceItemDetail::where('id', $value['invoice_item_detail_id'])->first()->update([
                    'invoice_id' => $invoice->id,
                    'item_id' => $value['item_id'],
                    'sales_order_id' => $value['sales_order_id'],
                    'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                    'estimate_id' => $value['estimate_id'],
                    'estimate_item_detail_id' => $value['estimate_item_detail_id'],
                    'warehouse_id' => $value['warehouse_id'],
                    'item_name' => $value['item_name'],
                    'quantity' => $value['quantity'],
                    'discount_item_level' => $value['discount_item_level'],
                    'discount_type' => $value['discount_type'],
                    'rate' => $value['rate'],
                    'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                    'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                    'tax_name' => $value['tax_name'],
                    'tax_rate' => $value['tax_rate'] ?
                        $value['tax_rate'] : null,
                    'tax_amount' => $value['tax_amount'] ?
                        $value['tax_amount'] : null,
                    'amount' => $value['amount'],
                    'exchanged_rate' => $value['exchanged_rate'],
                    'exchanged_tax_amount' => $value['exchanged_tax_amount'] ? $value['exchanged_tax_amount'] : null,
                    'exchanged_amount' => $value['exchanged_amount'],
                    'exchanged_discount_item_level' => $value['exchanged_discount_item_level'],
                    'extra_description' => $value['extra_description'],
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id
                ]);
                continue;
            }
            InvoiceItemDetail::create([
                'invoice_id' => $invoice->id,
                'item_id' => $value['item_id'],
                'sales_order_id' => $value['sales_order_id'],
                'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                'estimate_id' => $value['estimate_id'],
                'estimate_item_detail_id' => $value['estimate_item_detail_id'],
                'warehouse_id' => $value['warehouse_id'],
                'item_name' => $value['item_name'],
                'quantity' => $value['quantity'],
                'discount_item_level' => $value['discount_item_level'],
                'discount_type' => $value['discount_type'],
                'extra_description' => $value['extra_description'],
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'rate' => $value['rate'],
                'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                'tax_name' => $value['tax_name'],
                'tax_rate' => $value['tax_rate'] ?
                    $value['tax_rate'] : null,
                'tax_amount' => $value['tax_amount'] ?
                    $value['tax_amount'] : null,
                'amount' => $value['amount'],
                'exchanged_rate' => $value['exchanged_rate'],
                'exchanged_tax_amount' => $value['exchanged_tax_amount'] ? $value['exchanged_tax_amount'] : null,
                'exchanged_amount' => $value['exchanged_amount'],
                'exchanged_discount_item_level' => $value['exchanged_discount_item_level'],
                'created_by' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
        }
        if($newInvoiceStatus == 'sent'){
            $this->handleJournalEntry($invoice->id, request()->get('_current_user')->current_organization_id, $invoice,
                $invoice->customer_id, request()->get('_current_user')->id,'update',$invoice->status);
        }
        foreach ($invoiceItems as $invoiceItem) {
            if($newInvoiceStatus !== 'draft' && $newInvoiceStatus !==  'void' && $invoiceItem['sales_order_id'] == null){
                AddItemSoldQuantity($organizationId,$invoiceItem['item_id'],$invoiceItem['quantity'],'increment');
            }
        }
        InvoiceItemDetail::whereIn('id', $deleteableIds)->get()->each(function ($invoiceItem) {
            $salesOrderId = isset($invoiceItem->sales_order_id) ? $invoiceItem->sales_order_id : null;
            $invoiceItem->delete();
            if($salesOrderId != null) {
                $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($salesOrderId);
                with(new SalesOrderService())->salesOrderConfirmStatusForInvoiceAndPackage($salesOrderId);
            }
        });
        $salesOrderuniqueIds = array_unique(array_filter(collect($invoiceItems)->pluck('sales_order_id')->toArray()));
        foreach ($salesOrderuniqueIds as $value) {
            $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($value);
            with(new SalesOrderService())->salesOrderConfirmStatusForInvoiceAndPackage($value);
        }
        $newSalesOrderIdsMappedWithInvoice = array_unique(array_filter(array_diff(collect($invoiceItems)->pluck('sales_order_id')->toArray(),
            $previousInvoiceItemDetails->pluck('sales_order_id')->toArray())));
        if (!$newSalesOrderIdsMappedWithInvoice) {
            if ($invoiceTotalBeforeUpdate == $invoice->total && $invoice->recurring_invoice == 0) {
                $this->logActivity(
                    $invoice,
                    'updated',
                    'Invoice updated.'
                );
                DB::commit();
                return $invoice;
            }
            if($invoice->recurring_invoice == 0){
                $this->logActivity(
                    $invoice,
                    'updated',
                    'Invoice updated from ' . Currency::find($invoice->currency_id)->symbol .
                    $invoiceTotalBeforeUpdate .
                    ' to ' .
                    Currency::find($invoice->currency_id)->symbol . $invoice->total . '.'
                );
            }
            DB::commit();
            return $invoice;
        }
        $salesOrderIdsToBeMappedWithInvoice = array_unique(array_filter(collect($invoiceItems)->pluck('sales_order_id')
            ->toArray()));
        $salesOrderNumbersMappedWithInvoice = SalesOrder::whereIn('id', $salesOrderIdsToBeMappedWithInvoice)
            ->orderBy('created_at', 'asc')
            ->pluck('sales_order_no')
            ->toArray();
        if($invoice->recurring_invoice == 0){
            $this->logActivity(
                $invoice,
                'updated',
                'Invoice is mapped with Sales Order(s) ' . implode(', ', $salesOrderNumbersMappedWithInvoice) . '.'
            );
        }
        DB::commit();
        return $invoice;
    }

    /**
     * invoice delete
     *
     * @param integer $id
     * @return void
     */
    public function destroy($id)
    {
        $this->invoice = Invoice::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->with('creditNotes')
            ->first();

        if (!$this->invoice) {
            abort(422, "Invoice does not exist.");
        }
        if (count($this->invoice->creditNotes) > 0 ) {
            abort(422, "Invoice has one or more credit notes. It cannot be deleted.");
        }
//        if ($this->invoice->status != 'draft') {
//            abort(422, $this->invoice->status." invoices cannot be deleted.");
//        }
//        return $this->invoice;
        if ($this->invoice->status != 'partially paid' && $this->invoice->status != 'paid' || $this->invoice->total == 0) {
            $invoiceItemDetails = InvoiceItemDetail::where('invoice_id', $id)->get();
            $salesOrderuniqueIds = array_unique(array_filter(collect($invoiceItemDetails)->pluck('sales_order_id')->toArray()));
            $estimateUniqueIds = array_unique(array_filter(collect($invoiceItemDetails)->pluck('estimate_id')->toArray()));
            /*$estimateItems= Estimates::where('invoice_id',$id)->first();
            if($estimateItems != null){
                $estimateItems->status = 'accepted';
                $estimateItems->invoice_id=null;
                $estimateItems->invoice_status=null;
                $estimateItems->convert_status=null;
                $estimateItems->update();


            }*/
            DB::beginTransaction();
            $this->handleJournalEntry($id,request()->get('_current_user')->current_organization_id,null,null,null,'delete',null);
            $invoiceItemDetails->each(function ($invoiceItem) {
                if ($this->invoice->status != 'draft' && $this->invoice->status != 'void') {
                    if ($invoiceItem->sales_order_id == null) {
                        AddItemSoldQuantity($invoiceItem->organization_id, $invoiceItem->item_id, $invoiceItem->quantity, 'decrement');
                    }
                }
                $invoiceItem->delete();
            });
            $this->invoice->delete();
            foreach ($salesOrderuniqueIds as $value) {
                $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($value);
            }
            foreach ($estimateUniqueIds as $estId) {
                $this->estimateService->handleEstimateStatus($estId);
            }
            DB::commit();
            return;
        }
        abort(422, "Invoices with record payments can not be deleted.");
    }

    /**
     * invoice bulk delete
     *
     * @param array $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        DB::beginTransaction();
        $count = 0;
        $salesOrderIdsToBeUpdated = [];
        foreach ($data['ids'] as $id) {
            $invoice = Invoice::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->WhereJsonContains('invoices.platform_type',config('app.platformtype_name'))->with('creditNotes')
                ->first();
            if($invoice){
                if (isset($invoice->creditNotes) && count($invoice->creditNotes) > 0 ) {
                    continue;
                }
                if (($invoice->getOriginal('status') != 'partially paid' &&  $invoice->getOriginal('status') != 'sent' && $invoice->getOriginal('status') != 'paid') || $invoice->total == 0) {
                    InvoiceItemDetail::where('invoice_id', $id)->get()->each(function ($invoiceItem) use (&$salesOrderIdsToBeUpdated, $invoice) {
                        $salesOrderIdsToBeUpdated[] = $invoiceItem->sales_order_id;

                        if ($invoice->getOriginal('status') != 'draft' && $invoice->getOriginal('status')!= 'void') {
                            if ($invoiceItem->sales_order_id == null) {
                                AddItemSoldQuantity($invoiceItem->organization_id, $invoiceItem->item_id, $invoiceItem->quantity, 'decrement');
                            }
                        }
                        $invoiceItem->delete();
                    });
                    $invoice->delete();
                    $this->handleJournalEntry($id,request()->get('_current_user')->current_organization_id,null,null,null,'delete',null);
                    $count++;
                }
            }else{
                continue;
            }
        }
        if(count($salesOrderIdsToBeUpdated) > 0) {
            $salesOrderIdsToBeUpdated = array_filter(array_unique($salesOrderIdsToBeUpdated));
            foreach ($salesOrderIdsToBeUpdated as $salesOrderId) {
                $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($salesOrderId);
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'Cannot delete Invoices that have payment records or credit notes.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully deleted your selected Invoices that have no payment records.IMS Invoices cannot be deleted.'];
        }
        return ['message' => 'Successfully deleted all of your selected invoices.'];
    }


    /**
     * invoice mark as void
     *
     * @param integer $id
     */
    public function markAsVoid($id)
    {
        $invoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
            ->where('id', $id)
            ->with(['invoiceDetails' => function($query) {
                $query->setEagerLoads([
                    'item' => function($query) {}
                ]);
            }])
            ->with(['creditNotes'])
            ->first();
        if (!$invoice) {
            abort(422, "Invoice does not exist.");
        }
        if(count($invoice->creditNotes) > 0){
            abort(422, "Invoice cannot be marked as void having credit notes.");
        }
        if(!in_array($invoice->getOriginal('status'), ['draft', 'sent'])) {
            abort(400, 'Only draft and sent invoices can be marked as void.');
        }
        DB::beginTransaction();
        if ($invoice->status == 'draft') {
            $invoice->update([
                'status' => 'void'
            ]);
        }
        if ($invoice->getOriginal('status') == 'sent') {
            $invoice->update([
                'status' => 'void'
            ]);
            foreach ($invoice->invoiceDetails as $invoiceItem) {
                if ($invoiceItem->item['inventory_type'] != 'inventory') {
                    continue;
                }
                if (!StockService::doesStockExist($invoiceItem['item_id'], $invoiceItem['warehouse_id'])) {
                    StockService::createEmptyStock($invoiceItem['item_id'], $invoiceItem['warehouse_id']);
                }
                $this->stockService->updateStockQuantity(
                    $invoiceItem['item_id'],
                    $invoiceItem['warehouse_id'],
                    'increment',
                    'accounting',
                    $invoiceItem['quantity']
                );
                if (!$invoiceItem['sales_order_item_detail_id']) {
                    Item::updateItemAvailableForSaleStock($invoiceItem['item_id'],$invoiceItem['quantity'],'increment');
                    $this->stockService->updateStockQuantity(
                        $invoiceItem['item_id'],
                        $invoiceItem['warehouse_id'],
                        'increment',
                        'physical',
                        $invoiceItem['quantity']
                    );
                }
            }
        }

        $this->logActivity(
            $invoice,
            'updated',
            'Invoice marked as void.'
        );

        DB::commit();
    }

    /**
     * bulk invoice mark as void
     *
     * @param $data
     * @return array
     */
    public function bulkMarkAsVoid($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach($data['ids'] as $id) {
            $this->invoice = Invoice::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->with(['invoiceDetails' => function($query) {
                    $query->setEagerLoads([
                        'item' => function($query) {}
                    ]);
                }])
                ->with(['creditNotes'])
                ->first();

            if(count($this->invoice->creditNotes) > 0){
                continue;
            }

            if($this->invoice->status == 'draft') {
                $this->invoice->update([
                    'status' => 'void'
                ]);
                $count++;
                $this->logActivity(
                    $this->invoice,
                    'updated',
                    'Invoice marked as void.'
                );
            }
            if($this->invoice->getOriginal('status') == 'sent') {
                $this->invoice->update([
                    'status' => 'void'
                ]);
                $this->logActivity(
                    $this->invoice,
                    'updated',
                    'Invoice marked as void.'
                );
                foreach ($this->invoice->invoiceDetails as $invoiceItem) {
                    if($invoiceItem->item->inventory_type != 'inventory') {
                        continue;
                    }
                    if (!StockService::doesStockExist($invoiceItem['item_id'], $invoiceItem['warehouse_id'])) {
                        StockService::createEmptyStock($invoiceItem['item_id'], $invoiceItem['warehouse_id']);
                    }
                    $this->stockService->updateStockQuantity(
                        $invoiceItem['item_id'],
                        $invoiceItem['warehouse_id'],
                        'increment',
                        'accounting',
                        $invoiceItem->quantity
                    );
                    if (!$invoiceItem['sales_order_item_detail_id']) {
                        Item::updateItemAvailableForSaleStock($invoiceItem['item_id'],$invoiceItem['quantity'],'increment');
                        $this->stockService->updateStockQuantity(
                            $invoiceItem['item_id'],
                            $invoiceItem['warehouse_id'],
                            'increment',
                            'physical',
                            $invoiceItem->quantity
                        );
                    }
                }
                $count++;
            }
        }

        DB::commit();
        if ($count == 0) {
            abort(400, 'Only draft and sent invoices can be marked as void.');
        }
        return $count != count($data['ids']) ?
            ['message' => 'Successfully marked as void all of your selected invoices that are either draft or sent. Could not mark the rest.'] :
            ['message' => 'Successfully marked as void all of your selected invoices.'];
    }

    /**
     * invoice mark as sent
     *
     * @param integer $id
     */
    public function marAsSent($id)
    {
        $invoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
            ->find($id);
        if (!$invoice) {
            abort(422, "Invoice does not exist.");
        }
        if ($invoice->status != 'draft') {
            abort(422, "Only draft invoices can be mark as sent.");
        }
        $invoiceItemDetail = InvoiceItemDetail::where('organization_id', request()->_current_user->current_organization_id)
            ->where('invoice_id', $id)
            ->with('item')
            ->get();
        DB::beginTransaction();

        $invoice->update([
            'status' => $invoice->total == 0 ? 'paid' : 'sent'
        ]);
        foreach ($invoiceItemDetail as $value) {
            if ($value->item['inventory_type'] != 'inventory') {
                continue;
            }
            if($value['sales_order_item_detail_id'] && $value->salesOrderItemDetail->dropshipped > 0){
                continue;
            }
            if (!StockService::doesStockExist($value['item_id'], $value['warehouse_id'])) {
                StockService::createEmptyStock($value['item_id'], $value['warehouse_id']);
            }
            $this->stockService->updateStockQuantity(
                $value['item_id'],
                $value['warehouse_id'],
                'decrement',
                'accounting',
                $value['quantity']
            );
            if ($value['sales_order_item_detail_id'] === null) {
                Item::updateItemAvailableForSaleStock($value['item_id'],$value['quantity'],'decrement');
                $this->stockService->updateStockQuantity(
                    $value['item_id'],
                    $value['warehouse_id'],
                    'decrement',
                    'physical',
                    $value['quantity']
                );
            }
            if($value['sales_order_id']){
            AddItemSoldQuantity($value['organization_id'],$value['item_id'],$value['quantity'],'increment');
            }
        }

        if($invoice->total == 0 && $invoice->payment_due == 0){
            $this->logActivity(
                $invoice,
                'updated',
                'Invoice automatically paid, since it was of zero amount.'
            );
        }
        else{
            $this->logActivity(
                $invoice,
                'updated',
                'Invoice marked as sent.'
            );
        }
        $this->handleJournalEntry($invoice->id, request()->get('_current_user')->current_organization_id, $invoice,
            $invoice->customer_id, request()->get('_current_user')->id,'store',$invoice->status);
        DB::commit();
    }

    /**
     * invoice bulk mark as sent
     *
     * @param $data
     * @return array
     */
    public function bulkMarkAsSent($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $this->invoice = Invoice::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->with(['invoiceDetails' => function ($query) {
                    $query->setEagerLoads(['item' => function ($query) {}
                    ]);
                }])
                ->first();
            if ($this->invoice->status == 'draft') {
                $this->invoice->update([
                    'status' => $this->invoice->total == 0 ? 'paid' : 'sent'
                ]);

                /*$this->invoice->update([
                  'status' => 'sent'
                ]);*/

                foreach ($this->invoice->invoiceDetails as $invoiceItem) {
                    if ($invoiceItem->item->inventory_type != 'inventory') {
                        continue;
                    }
                    if($invoiceItem->dropshipped > 0){
                        continue;
                    }
                    if (!StockService::doesStockExist($invoiceItem['item_id'], $invoiceItem['warehouse_id'])) {
                        StockService::createEmptyStock($invoiceItem['item_id'], $invoiceItem['warehouse_id']);
                    }
                    $this->stockService->updateStockQuantity(
                        $invoiceItem['item_id'],
                        $invoiceItem['warehouse_id'],
                        'decrement',
                        'accounting',
                        $invoiceItem->quantity
                    );
                    if (!$invoiceItem['sales_order_item_detail_id']) {
                        Item::updateItemAvailableForSaleStock($invoiceItem['item_id'],$invoiceItem['quantity'],'decrement');
                        $this->stockService->updateStockQuantity(
                            $invoiceItem['item_id'],
                            $invoiceItem['warehouse_id'],
                            'decrement',
                            'physical',
                            $invoiceItem->quantity
                        );
                    }
                    if($invoiceItem['sales_order_id'] == null){
                        AddItemSoldQuantity($invoiceItem['organization_id'],$invoiceItem['item_id'],$invoiceItem['quantity'],'increment');
                    }
                }
                $count++;
                if($this->invoice->total == 0 && $this->invoice->payment_due == 0){
                    $this->logActivity(
                        $this->invoice,
                        'updated',
                        'Invoice automatically paid, since it was of zero amount.'
                    );
                }
                else{
                    $this->logActivity(
                        $this->invoice,
                        'updated',
                        'Invoice marked as sent.'
                    );
                }
            }
        }
        DB::commit();
        if ($count == 0) {
            abort(400, 'Only draft invoices can be marked as sent.');
        }
        return $count != count($data['ids']) ?
            ['message' => 'Successfully marked as sent all of your selected invoices that are draft. Could not mark the rest.'] :
            ['message' => 'Successfully marked as sent all of your selected invoices.'];
    }

    /**
     * handle invoice status for invoice payment record
     *
     * @param integer $id
     * @param integer $orgId
     * @return void
     */
    public function handleInvoiceStatusForPaymentRecord($id,$orgId)
    {
        $this->invoice = Invoice::where('id', $id)
            ->where('organization_id', $orgId)
            ->first();
        if (!$this->invoice) {
            abort(422, "Invoice does not exist.");
        }
        if ($this->invoice->payment_due == $this->invoice->total) {
            Invoice::find($id)->update([
                'status' => 'sent'
            ]);
        }
        if ($this->invoice->payment_due > 0 && $this->invoice->payment_due < $this->invoice->total) {
            Invoice::find($id)->update([
                'status' => 'partially paid'
            ]);
        }
        if ($this->invoice->payment_due == 0) {
            Invoice::find($id)->update([
                'status' => 'paid'
            ]);
        }
    }

    /**
     * handle invoice payment due for invoice payment record
     *
     * @param integer $id
     * @param string $adjustmentType
     * @param double $amount
     * @param integer $orgId
     * @return void
     */
    public function handleInvoicePaymentDueForPaymentRecord($id, $adjustmentType, $amount, $orgId)
    {
        $this->invoice = Invoice::where('id', $id)
            ->where('organization_id', $orgId)
            ->first();
        if (!$this->invoice) {
            abort(422, "Invoice does not exist.");
        }

        if ($adjustmentType == 'increment') {
            Invoice::find($id)->update([
                'payment_due' => $this->invoice->payment_due + $amount,
                'exchanged_payment_due' => $this->invoice->exchanged_payment_due + ($amount * $this->invoice->exchange_rate)
            ]);
        }
        if ($adjustmentType == 'decrement') {
            Invoice::find($id)->update([
                'payment_due' => $this->invoice->payment_due - $amount,
                'exchanged_payment_due' => $this->invoice->exchanged_payment_due - ($amount * $this->invoice->exchange_rate)
            ]);
        }
    }

    /**
     * invoice payment records
     *
     * @param integer $id
     * @param string $sortBy
     * @param string $orderBy
     * @return array
     */
    public function paymentRecords($id, $orderBy, $sortBy)
    {
        $this->invoice = Invoice::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$this->invoice) {
            abort(422, "Invoice does not exist.");
        }
        $invoicePaymentsResponse = InvoicePaymentRecord::where('organization_id', request()->_current_user->current_organization_id)
            ->where('invoice_id', $id)
            ->with(['currency', 'advance_payment'])
            ->orderBy($sortBy, $orderBy)
            //->orderBy('payment_date','desc')
            ->get();
        $creditPaymentsResponse = CreditUtilize::AllUtilizedCreditNotes($id,request()->_current_user->current_organization_id);
        $utilizeableCreditNotes = CreditNotes::AllUtilizeableCreditNotes(request()->_current_user->current_organization_id,$this->invoice->customer_id);
        $excessPayments = AdvancePayment::AllCustomerExcessPayments(request()->_current_user->current_organization_id,$this->invoice->customer_id);
        return ['invoicePayments' => $invoicePaymentsResponse, 'creditPayments' => $creditPaymentsResponse,
            'utilizeableCredits'=> (count($utilizeableCreditNotes) > 0 || count($excessPayments) > 0) ? true : false];
    }

    /**
     * PDF
     *
     * @param integer $invoiceId
     * @return mixed
     */
    public function pdf($invoiceId,$type)
    {
        $invoice = Invoice::where('id', $invoiceId)
            ->with([
                'invoiceDetails',
                'organization',
                'customer',
                'salesPerson'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$invoice) {
            abort(422, 'Invoice ID not found');
        };
        $invoice = $invoice->toArray();

        $decode = json_decode(
            Preference::where('type', 'invoice')
                ->where('organization_id', $invoice['organization_id'])
                ->first()
                ->preferences
        );

        if ($decode->display_invoice_status == true
            && (strtolower($invoice['status']) == 'paid' || strtolower($invoice['status']) == 'overdue')) {
            $invoice['display_status'] = $invoice['status'];
        }

        $discount = 0;

        foreach ($invoice['invoice_details'] as $detail) {
            //var_dump($detail['discount_type']);
            $itemDiscountType = isset($detail['discount_type']) ? $detail['discount_type'] : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($detail['discount_item_level']) ? $detail['discount_item_level'] : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($detail['discount_item_level']) ? ($detail['rate'] * $detail['quantity'] * $detail['discount_item_level']) / 100 : 0;
                    break;
            }
            $discount = $discount + $itemDiscount;
        }
        $invoice['discount'] = round($discount, 2);
        if (!$invoice['sales_person']) {
            if ($invoice['order_no'])
                $salesOrder = SalesOrder::where(['sales_order_no' => $invoice['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
            if (isset($salesOrder->salesPerson)) {
                $invoice['sales_person'] = User::where('id', $salesOrder->sales_person_id)->first();
            }
        }
        $plan = OrganizationPackagePlan::where(['organization_id' => request()->_current_user->current_organization_id])->first();
        $invoice['showPoweredBy'] = ($plan->slug == 'free-package') ? true : false;
        $invoice['payment_made'] = formatNumber(Invoice::paymentRecord($invoiceId,request()->_current_user->current_organization_id),'price');
        $invoice['payment_via_credits'] = formatNumber(Invoice::paymentViaCredit($invoiceId,request()->_current_user->current_organization_id),'price');
        $generalPreference = with(new PreferenceService)->getGeneralPreference()['preferences'];
//        dd($generalPreference);
        $invoice['item_column_name']= $generalPreference->item_column_label;
        $getPdfTemplateId = OrganizationPdfTemplate::getPdfTemplate(request()->_current_user->current_organization_id, 'invoice', $invoice['invoice_date']);
        $templateName = 'new-pdf.invoice.invoice-'.$getPdfTemplateId.'-pdf';
       // dd($templateName);
        if($type === 'pdf') {
            return \PDF::loadView($templateName, ['invoice' => $invoice,])->download('Invoice_'. $invoice['invoice_no']);
        } else {
            return [
                'body' => view($templateName)->with([ 'invoice' => $invoice])->render()
            ];
        }
    }

    /**
     * Ready mail
     *
     * @param integer $invoiceId
     * @return mixed
     * @throws \Throwable
     */
    public function readyMail($invoiceId)
    {
        $invoice = Invoice::select('id', 'invoice_no', 'invoice_date', 'total', 'organization_id', 'customer_id', 'currency_id')
            ->with([
                'organization' => function ($query) {
                    $query->select('id', 'name', 'base_currency_id')
                        ->setEagerLoads([
                            'getCurrency' => function ($query) {
                                $query->select('id', 'symbol');
                            }
                        ]);
                }
            ])
            ->where('id', $invoiceId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();


        if (!$invoice) {
            abort(422, "Invoice ID not found.");
        }

        $invoice->customer = Contact::find($invoice->customer_id);
        $invoice->currency_symbol = Currency::find($invoice->currency_id)->symbol;
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $invoice->customer->id)->get();
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        if($invoice->customer->email){
            $contactPersons[] = ['id'=>0,'email'=>$invoice->customer->email];
        }
        return [
            'email' => $invoice->customer->email,
            'subject' => 'Invoice ' . $invoice->invoice_no . ' from ' . $invoice->organization->name,
            'body' => view('emails.invoiceEmailTemplate')
                ->with(['invoice' => $invoice])->render(),
            'defaultFileName' => 'Invoice - ' . $invoice->invoice_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $invoiceId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($invoiceId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $invoice = Invoice::where('id', $invoiceId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if ($invoice->status == 'draft') {
            $this->marAsSent($invoiceId);
        }
        // show powered by only in invoice and free plan
        $plan = OrganizationPackagePlan::where(['organization_id' => request()->_current_user->current_organization_id])->first();
        $showPoweredBy = ($plan->slug == 'free-package') ? true : false;
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($invoiceId, 'pdf');
            $pdfFileName='Invoice - ' . $invoice->invoice_no;
        }
        $allEmails = explode(",",$emails);

        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;

        foreach ($allEmails as $email) {
            $emailStatus = $this->checkEmailService->checkEmail($email);
            if($emailStatus['status']) {
                Mail::to($email)->send(new MailWithPdfAndFiles(
                    $subject,
                    $cc ?: [],
                    str_replace(array('\r\n', '\r', '\n', '\t'), '', $body),
                    $pdfFile,
                    $pdfFileName,
                    $files,
                    $organization,
                    $showPoweredBy,
                    $replyTo,
                    $from
                ));
            }
        }
        $this->logActivity(
            $invoice,
            'emailed',
            'Invoice emailed to ' . $email . '.'
        );

        return 'Sent';
    }

    /**
     * process contact address
     *
     * @param integer $contactAddressId
     * @return array
     */
    public function processContactAddress($contactAddressId)
    {
        $contactAddress = ContactAddress::where('organization_id', request()->_current_user->current_organization_id)
            ->where('id', $contactAddressId)
            ->first();
        return [
            'contactAddress' => $contactAddress
        ];
    }

    public function processContactAddressByTypeAndCutomerId($type, $customerId)
    {
        $contactAddress = ContactAddress::where(['organization_id'=>request()->_current_user->current_organization_id,
            'address_type'=>$type, 'contact_id'=>$customerId])->first();
        return $contactAddress;
    }

    /**
     * Activity log for invoice
     *
     * @param $invoiceId
     * @param $sortBy
     * @param $orderBy
     * @return array
     */
    public function invoiceActivityLogById($invoiceId, $sortBy, $orderBy)
    {
        if (!Invoice::find($invoiceId)) {
            abort(422, 'Invoice not found.');
        }
        $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $orgId = request()->get('_current_organization')->id;
        // get Invoice activities
        $invoiceActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $invoiceId)
            ->where('subject', 'invoice')
            ->where('organization_id', $orgId)
            //->orderBy($sortBy, $orderBy)
            ->get();
        // get invoice payment activities
        $paymentRecordIdsForInvoice = InvoicePaymentRecord::withTrashed()
            ->where('invoice_id', $invoiceId)
            ->where('organization_id', $orgId)
            ->pluck('id')
            ->toArray();
        $invoicePaymentActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'invoice_payment')
            ->where('organization_id', $orgId)
            ->whereIn('subject_id', $paymentRecordIdsForInvoice)
            //->orderBy($sortBy, $orderBy)
            ->get();
        $invoiceActivitiesWithInvoicePaymentActivities = $invoiceActivities->merge($invoicePaymentActivities);
        // get credit utilize for this invoice activities
        $creditNotePaymentRecordIdsForInvoice = CreditUtilize::withTrashed()
            ->where('invoice_id', $invoiceId)
            ->where('organization_id', $orgId)
            ->pluck('id')
            ->toArray();
        $creditNotePaymentActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'credit_utilize')
            ->where('organization_id', $orgId)
            ->whereIn('subject_id', $creditNotePaymentRecordIdsForInvoice)
            //->orderBy($sortBy, $orderBy)
            ->get();
        foreach ($creditNotePaymentActivities as $item){
            $creditUtilize = CreditUtilize::where('id', $item->subject_id)->withTrashed()->first();
            if($creditUtilize){
                $cr = CreditNotes::select('id', 'credit_note_no')->where('id', $creditUtilize->credit_note_id)->first();
                if($cr){
                    if (strpos($item->description, 'applied') !== false) {
                        $item->description = $item->description . ' from ' .$cr->credit_note_no;
                    }
                }
            }
        }
        $allInvoiceActivities = $invoiceActivitiesWithInvoicePaymentActivities->merge($creditNotePaymentActivities);
        // get credit notes activities from this invoice
        $allaCreditNoteIds = CreditNotes::withTrashed()
            ->where('invoice_id', $invoiceId)
            ->where('organization_id', $orgId)
            ->pluck('id')
            ->toArray();
        $creditNoteActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'credit_notes')
            ->where('organization_id', $orgId)
            ->whereIn('subject_id', $allaCreditNoteIds)
            //->orderBy($sortBy, $orderBy)
            ->get();
        foreach ($creditNoteActivities as $item){
            $cn = CreditNotes::where('id', $item->subject_id)->withTrashed()->first();
            if($cn){
                if (strpos($item->description, 'created') !== false) {
                    $item->description = substr_replace($item->description, $cn->credit_note_no.' ', 12, 0);
                }
            }
        }
        $allInvoiceActivities1 = $allInvoiceActivities->merge($creditNoteActivities);
        foreach($allInvoiceActivities1 as $key => $index){
            $user = with(new RoleService())->currentUserRoles($index->creator_id);
            $roleName = isset($user->name)?$user->name : null;
            $allInvoiceActivities1[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
        }
        return ($orderBy == 'desc') ? array_values($allInvoiceActivities1->sortByDesc($sortBy)->all())
            : array_values($allInvoiceActivities1->sortBy($sortBy)->all());
    }

    /**
     * Invoices Credit Notes list
     *
     * @param integer $id
     * @return array
     */
    public function InvoiceCreditNotesList($id)
    {
        $creditNotes = CreditNotes::where('invoice_id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('deleted_at', NULL)
            ->with(['saleOrder'])
            ->with(['invoice'])
            ->with("creditNoteDetails")
            ->get();

        $showAddButton = $this->showAddButton($id);
        if (!$creditNotes) {
            abort(422, 'Credit Note not found');
        }
        if (count($creditNotes) == 0) {
            return ['show_add_button' => $showAddButton, 'credit_notes' => []];
        }
        // if credit notes are created then show button condition will work on remaining credit notes
        $showAddButton = $this->calculateRemainingCredits($creditNotes);
        $notCreditAddedQuantity = 0;
        $creditAddedQuantity = 0;
        $crItems = array();
        $detItems = array();
        foreach($creditNotes as $creditNote) {
            foreach ($creditNote->creditNoteDetails as $crDetail) {
                $crItems[] = $crDetail->item_id;
            }
        }

        foreach($creditNotes as $creditNote) {

            $invoice = $creditNote->invoice;

            if($creditNote->saleOrder) {
                if (count($creditNote->saleOrder->saleReturn) > 0) {
                    foreach($creditNote->saleOrder->saleReturn as $SRKey => $SR){
                        if(count($SR->returnReceives) > 0){
                            foreach($SR->returnReceives as $RRKey => $RR) {
                                foreach ($RR->returnReceivesDetails as $RRDKey => $detdetail) {
                                    $rec = $invoice->allOrganCreditNotes($invoice->id, $creditNote->saleOrder->id, $SR->id, $RR->id, $detdetail->item_id, $detdetail->warehouse_id);
                                    if(count($rec) > 0){
                                        $selInvoiceDetail = InvoiceItemDetail::where(['invoice_id'=>$invoice->id, 'item_id' => $detdetail->item_id, 'sales_order_id' => $creditNote->saleOrder->id, 'sales_order_item_detail_id' => $detdetail->sales_order_item_detail_id])->first();
                                        if($selInvoiceDetail){
                                            $itemExist = $invoice->itemInInvoice($invoice->id, $detdetail->item_id, $selInvoiceDetail->warehouse_id);
                                        }else{
                                            $itemExist = $invoice->itemInInvoice($invoice->id, $detdetail->item_id, $detdetail->warehouse_id);
                                        }
                                        if ($itemExist == "not exist") {
                                            continue;
                                        } else if ($itemExist == "exist"){
                                            $creditAddedQuantity = $creditAddedQuantity + $detdetail->quantity;
                                        }
                                    }else {
                                        $selInvoiceDetail = InvoiceItemDetail::where(['invoice_id'=>$invoice->id, 'item_id' => $detdetail->item_id, 'sales_order_id' => $creditNote->saleOrder->id, 'sales_order_item_detail_id' => $detdetail->sales_order_item_detail_id])->first();
                                        if($selInvoiceDetail){
                                            $itemExist = $invoice->itemInInvoice($invoice->id, $detdetail->item_id, $selInvoiceDetail->warehouse_id);
                                        }else{
                                            $itemExist = $invoice->itemInInvoice($invoice->id, $detdetail->item_id, $detdetail->warehouse_id);
                                        }

                                        if ($itemExist == "not exist") {
                                            continue;
                                        } else if ($itemExist == "exist"){
                                            $notCreditAddedQuantity = $notCreditAddedQuantity + $detdetail->quantity;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }else{
                foreach ($invoice->invoiceDetails as $reckey => $detail) {
                    if(in_array($detail->item_id, $detItems) === false) {
                        $detItems[] = $detail->item_id;
                    }else{
                        continue;
                    }
                    if (in_array($detail->item_id, $crItems) === true) {
                        $rec = $invoice->allOrganCreditNotesWithoutSO($invoice->id, $detail->item_id, $detail->warehouse_id);
                        if (count($rec) > 0) {
                            $creditAddedQuantity = $creditAddedQuantity + $detail->quantity;
                        }else{
                            $notCreditAddedQuantity = $notCreditAddedQuantity + $detail->quantity;
                        }
                    }else{
                        $notCreditAddedQuantity = $notCreditAddedQuantity + $detail->quantity;
                    }
                }
            }
        }

        foreach($creditNotes as $creditNote) {
            $creditNote->setAttribute("quantity_remain", $notCreditAddedQuantity);
            $creditNote->setAttribute("quantity_added", $creditAddedQuantity);
        }

        return ['show_add_button' => $showAddButton, 'credit_notes' => $creditNotes];
    }

    public function showAddButton($invoiceId){
        $invoice = Invoice::where([
            'organization_id'=>request()->_current_user->current_organization_id,
            'id'=>$invoiceId,
            'deleted_at'=>null
        ])
            ->whereNotIn('status', ['draft', 'void'])
            ->with("customer")
            ->with("invoiceDetails")
            ->first();
        if(!$invoice){
            return false;
        }
        if($invoice){
            $SONumbers = array();
            foreach($invoice->invoiceDetails as $invDetail){
                if(in_array($invDetail->sales_order_id, $SONumbers) === false){
                    $SONumbers[] = $invDetail->sales_order_id;
                }
            }
            $invoice->saleOrder = $invoice->saleOrders($SONumbers);
        }
        if($invoice->total <= 0){
            return false;
        }
        $legal = false;
        if(count($invoice->saleOrder) > 0) {
            foreach ($invoice->saleOrder as $key => $detail) {
                $saleReturns = $detail->saleReturnHavingReceived($detail->id);
                if($saleReturns){
                    $detail->saleReturn = $saleReturns;
                }else{
                    $detail->saleReturn = [];
                }
                if (count($detail->saleReturn) > 0) {
                    foreach($detail->saleReturn as $rkey => $rdetail) {
                        if(count($rdetail->returnReceives) > 0){
                            $recTrue = false;
                            foreach($rdetail->returnReceives as $reckey => $recdetail){
                                foreach($recdetail->returnReceivesDetails as $detkey => $detdetail){
                                    $rec = $invoice->allOrganCreditNotes($invoice->id, $detail->id, $rdetail->id, $recdetail->id, $detdetail->item_id, $detdetail->warehouse_id);
                                    if(count($rec) > 0){
                                        $recdetail->returnReceivesDetails->forget($detkey);
                                    }else {
                                        $selInvoiceDetail = InvoiceItemDetail::where(['invoice_id'=>$invoice->id, 'item_id' => $detdetail->item_id, 'sales_order_id' => $detail->id, 'sales_order_item_detail_id' => $detdetail->sales_order_item_detail_id])->first();
                                        if($selInvoiceDetail){
                                            $itemExist = $invoice->itemInInvoice($invoice->id, $detdetail->item_id, $selInvoiceDetail->warehouse_id);
                                        }else{
                                            $itemExist = $invoice->itemInInvoice($invoice->id, $detdetail->item_id, $detdetail->warehouse_id);
                                        }
                                        if ($itemExist == "not exist") {
                                            $recdetail->returnReceivesDetails->forget($detkey);
                                        } else if ($itemExist == "exist"){
                                            $recTrue = true;
                                        }
                                    }
                                }
                                $forChangeReceiveDet = array();
                                for($p=0; count($forChangeReceiveDet) < count($recdetail->returnReceivesDetails); $p++){
                                    if(isset($recdetail->returnReceivesDetails[$p])) {
                                        $forChangeReceiveDet[] = $recdetail->returnReceivesDetails[$p];
                                    }
                                }
                                $finalReceiveDet = array_values($forChangeReceiveDet);

                                unset($recdetail->returnReceivesDetails);
                                unset($recdetail->return_receives_details);
                                $recdetail->setAttribute("returnReceivesDetails", $finalReceiveDet);
                                $recdetail->setAttribute("return_receives_details", $finalReceiveDet);

                                if(count($recdetail->returnReceivesDetails) > 0){
                                    continue;
                                }else{
                                    $rdetail->returnReceives->forget($reckey);
                                }
                            }
                            $forChangeReceive = array();
                            for($k=0; count($forChangeReceive) < count($rdetail->returnReceives); $k++){
                                if(isset($rdetail->returnReceives[$k])) {
                                    $forChangeReceive[] = $rdetail->returnReceives[$k];
                                }
                            }
                            $finalReceive = array_values($forChangeReceive);

                            unset($rdetail->returnReceives);
                            unset($rdetail->return_receives);
                            $rdetail->setAttribute("returnReceives", $finalReceive);
                            $rdetail->setAttribute("return_receives", $finalReceive);

                            if($recTrue == true && $legal == false && count($rdetail->return_receives) > 0){
                                $legal = true;
                                continue;
                            }
                        }else if($legal == true){
                            $forChangeReceive = array();
                            for($k=0; count($forChangeReceive) < count($rdetail->returnReceives); $k++){
                                if(isset($rdetail->returnReceives[$k])) {
                                    $forChangeReceive[] = $rdetail->returnReceives[$k];
                                }
                            }
                            $finalReceive = array_values($forChangeReceive);

                            unset($rdetail->returnReceives);
                            unset($rdetail->return_receives);
                            $rdetail->setAttribute("returnReceives", $finalReceive);
                            $rdetail->setAttribute("return_receives", $finalReceive);
                            continue;
                        }

                        if(count($rdetail->returnReceives) > 0){
                            continue;
                        }else{
                            $detail->saleReturn->forget($rkey);
                        }
                    }
                    $forChangeSaleRet = array();
                    for($n=0; count($forChangeSaleRet) < count($detail->saleReturn); $n++){
                        if(isset($detail->saleReturn[$n])) {
                            $forChangeSaleRet[] = $detail->saleReturn[$n];
                        }
                    }
                    $finalSaleRet = array_values($forChangeSaleRet);

                    unset($detail->saleReturn);
                    unset($detail->sale_return);
                    $detail->setAttribute("saleReturn", $finalSaleRet);
                    $detail->setAttribute("sale_return", $finalSaleRet);

                    if(count($detail->saleReturn) > 0){
                        continue;
                    }else{
                        $invoice->saleOrder->forget($key);
                    }
                }else{
                    $invoice->saleOrder->forget($key);
                }
                if($legal == false){
                    $invoice->saleOrder->forget($key);
                }
            }
            $forChangeSaleOrder = array();
            for($j=0; count($forChangeSaleOrder) < count($invoice->saleOrder); $j++){
                if(isset($invoice->saleOrder[$j])) {
                    $forChangeSaleOrder[] = $invoice->saleOrder[$j];
                }
            }
            $finalSaleOrder = array_values($forChangeSaleOrder);
            unset($invoice->saleOrder);
            $invoice->setAttribute("saleOrder", $finalSaleOrder);
        }
        if(count($invoice->saleOrder) == 0 && $legal === false){
            $recTrue = false;
            foreach($invoice->invoiceDetails as $reckey => $detail){
                if($detail->sales_order_id === null){
                    $rec = $invoice->allOrganCreditNotesWithoutSO($invoice->id, $detail->item_id, $detail->warehouse_id);
                    if(count($rec) > 0){
                        $invoice->invoiceDetails->forget($reckey);
                    }else{
                        $recTrue = true;
                    }
                }else{
                    continue;
                }
            }
            $forChangeDec = array();
            for($m=0; $m < count($invoice->invoiceDetails); $m++){
                if(isset($invoice->invoiceDetails[$m])) {
                    if($invoice->invoiceDetails[$m]->sales_order_id === null){
                        $forChangeDec[] = $invoice->invoiceDetails[$m];
                    }else{
                        continue;
                    }
                }else{
                    continue;
                }
            }
            $finalDec = array_values($forChangeDec);
            unset($invoice->invoiceDetails);
            unset($invoice->invoice_details);
            $invoice->setAttribute("invoiceDetails", $finalDec);
            $invoice->setAttribute("invoice_details", $finalDec);

            if($recTrue == true && $legal == false && count($finalDec) > 0){
                $legal = true;
            }
        }
        return ($legal) ? true : false;
    }

    public function calculateRemainingCredits($creditNotes)
    {
        $invoiceTotal = $total_deductions = $total_credits = 0;
        foreach($creditNotes as $cn){
            $total_deductions += $cn->deductions;
            $total_credits += $cn->issued_credits;
            $invoiceTotal += $cn->invoice->total;
        }
        $remaining_credits = $creditNotes[0]->invoice->total - $total_credits;
        return $remaining_credits > 0 ? true : false;
    }

    /**
     * Returns Next Recurring Invoice Date
     *
     * @param null
     * @return mixed
     */
    // confirmation required from sir basit about its response either it is static or from DB;
    private function nextRecurringInvoiceDate($start_date,$end_date,$repeat_duration)
    {
        $date = strtotime($start_date);
        $date = strtotime('+'.$repeat_duration, $date);
        $next_date =  date('Y-m-d', $date);
        $strEnd_date = strtotime($end_date);
        $strNext_date = strtotime($next_date);
        if($strNext_date > $strEnd_date){
            return null;
        }else{
            return $next_date;
        }

    }

    /**
     * update invoice note
     *
     * @param $data
     * @param $id
     */
    public function updateInvoiceNote($data, $id)
    {
        $invoice = Invoice::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$invoice) {
            abort(404, "There are no Invoice registered by this id.");
        }
            $invoice->update(['note' => $data['notes']]);

    }

    /**
     * get invoice clone data
     *
     * @param integer $id
     * @return mixed
     */
    public function clone($id)
    {
        $invoice = $this->show($id,true);
        if (!$invoice) {
            abort(422, 'Invoice not found');
        }
        if($invoice['exchanged_currency']){
            abort(409, 'Invoice have exchanged currency cannot be duplicate.');
        }
        $finalInvoiceNo = Invoice::getNextInvoiceNo(request()->get('_current_organization')->id);
        $invoice[ 'invoice_info']['invoice_no'] = $finalInvoiceNo;
        $invoice['taxes'] = $this->taxService->listByName();
        $invoice['customers'] = Contact::where('organization_id', request()->_current_user->current_organization_id)
            ->where('contact_type_id', 2)
            ->where('is_active', 1)
            ->where('id', $invoice['invoice_info']['customer_id'])
            ->get();
        $data['customers'] = Contact::getPendingInvoices($invoice['customers'], request()->_current_user->current_organization_id);
        $invoice['discount_level'] = $invoice['invoice_info']->discount_level;
        $invoice['invoice_preference'] = $this->preferenceService->getInvoicePreference();
        $invoice['invoice_terms'] = $this->invoiceTermService->list();
        $invoice['invoiceable_items'] = [];
        $invoice['invoiceable_confirmed_sales_orders'] = [];
        $invoice['warehouses'] = $this->getWarehouseList();
        $invoice['sales_person'] =  $this->salesOrderService->salesPerson('invoice');
        $invoice['sales_person_user'] = CheckUserRole(request()->_current_user);
        $invoice['invoice_info']->customer->contact_addresses = $invoice['invoice_info']->customer->contactAddresses;
        return $invoice;
    }

    public function getTotalStatusCount($organizationId, $date_range, $start, $end,
                                        $today, $baseCurrency,$salesPerson,$invoicePreference)
    {

        $invoices = Invoice::where('organization_id','=',$organizationId);

        if($salesPerson){
            if($salesPerson === true){
                $invoices->where('sales_person_id', request()->_current_user->id);
            } else if($salesPerson != 'sales_person'){
                if(isset($invoicePreference->show_admin_records)){
                    $showAllRecords = $invoicePreference->show_admin_records;
                }else{
                    $showAllRecords = false;
                }
                if(!$showAllRecords){
                    $orgUsers = GetOrganizationSalesPersons($organizationId,request()->_current_user->id);
                    $invoices->whereIn('sales_person_id', $orgUsers);
                }

            }
        }
        $date = date("Y-m-d");
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);

            if ($dateRange['start'] === $dateRange['end']) {
                $invoices->whereDate('invoice_date', $dateRange['start'])->get()->toArray();
            } else {
                $invoices->whereBetween('invoice_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }

        $sent = (clone $invoices)->where('status','=','sent')->where('due_date','>',$today)
            ->pluck('total')->toArray();
        $totalSentInvoicesAmount = $baseCurrency->symbol.number_format(array_sum($sent),2);
        $totalSentInvoices = count($sent);

        $paid = (clone $invoices)->where('status','paid')->pluck('total')->toArray();
        $totalPaidInvoicesAmount = $baseCurrency->symbol.number_format(array_sum($paid),2);
        $totalPaidInvoices = count($paid);

        $overDue = (clone $invoices)->where('due_date', '<', $today)
            ->whereIn('status', ['sent', 'partially paid'])->pluck('payment_due')->toArray();
        $totalOverDueInvoicesAmount = $baseCurrency->symbol.number_format(array_sum($overDue),2);
        $totalOverDueInvoices = count($overDue);

        return [
            'total_sent' =>  $totalSentInvoices,
            'total_sent_amount' => $totalSentInvoicesAmount,
            'total_paid' =>  $totalPaidInvoices,
            'total_paid_amount' => $totalPaidInvoicesAmount,
            'total_over_due' =>  $totalOverDueInvoices,
            'total_over_due_amount' => $totalOverDueInvoicesAmount,

        ];
    }

    public function handleJournalEntry($invoiceId, $organizationId, $invoice, $customerId, $createdBy, $action , $status)
    {
        if (!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId, 'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if ($accountsModulePermission == true) {
                $invoiceItemDetails = InvoiceItemDetail::where('invoice_id', $invoiceId)
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)->get();
                if ($action == 'store') {
                    if ($status != 'draft') {
                        if(count($invoiceItemDetails) > config('constants.JournalEntryItemsCount')){
                            $invoice->update(['journal_exec' => 0]);
                        }else {
                            $invoiceJournal = $this->InvoiceStoreJournal($invoiceId, $organizationId, $invoice, $invoiceItemDetails, $customerId, $createdBy, $time_zone);
                            if ($invoiceJournal['status'] == false) {
                                abort(422, $invoiceJournal['message']);
                            }
                        }
                    }
                } elseif ($action == 'update') {
                    if ($status !== 'draft') {
                        if(count($invoiceItemDetails) > config('constants.JournalEntryItemsCount')){
                            $invoice->update(['journal_exec' => 0]);
                        }else {
                            $invoiceJournal = $this->InvoiceUpdateJournal($invoiceId, $organizationId, $invoice, $invoiceItemDetails, $customerId, $createdBy, $time_zone);
                            if ($invoiceJournal['status'] == false) {
                                abort(422, $invoiceJournal['message']);
                            }
                        }
                    }
                } elseif ($action == 'delete') {
                    $this->InvoiceDeletejournal($invoiceId, 'invoice', $organizationId);
                }
            }
        }
    }

    public function handleCronJournalEntry($invoiceId, $organizationId, $invoice, $invoiceItemDetails, $customerId, $createdBy, $time_zone){
        $invoiceJournal = $this->InvoiceUpdateJournal($invoiceId, $organizationId, $invoice, $invoiceItemDetails, $customerId, $createdBy, $time_zone);
        if ($invoiceJournal['status'] == false) {
            return ['status' => false, 'message' => $invoiceJournal['message']];
        }else{
            return ['status' => true, 'message' => 'journal created successfully.'];
        }
    }

    /**
     * Get customer unpaid invoices
     *
     * @param integer $id
     * @return mixed
     */
    public function getUnpaidInvoices($id){
        $customer = Contact::where([
            'id'=>$id,
            'organization_id'=>request()->_current_user->current_organization_id,
            'contact_type_id'=>2])
            ->first();
        if (!$customer) {
            abort(422, 'Customer does not exist');
        }
        $invoices = Invoice::select('id','customer_id','invoice_no','status','invoice_date','due_date','total', 'payment_due','organization_id','order_no')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['draft', 'void', 'paid'])
            ->orderBy('invoice_date','asc')
            ->get();
        return [
            'invoices' => $invoices,
            'customer' => $customer
        ];
    }
}
