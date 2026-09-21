<?php

namespace App\Services\Invoice;

use App\Mail\MailWithPdfAndFiles;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Attachment;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactPerson;
use App\Models\Invoice\InvoiceTerm;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\Preference;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\SalesReturn\ReturnReceives;
use App\Models\SalesReturn\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Services\CurrencyService;
use App\Services\EmailCheckService;
use App\Services\NumberPreferenceService;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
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
use App\Services\Invoice\InvoiceTermService;
use App\Models\Contact\ContactAddress;
use App\Services\Tax\TaxService;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\ActivityLog;
use App\Models\Stock;
use Illuminate\Support\Facades\Mail;
use App\Models\Item\Item;
use App\Services\Stock\StockService;
use App\Services\OrganizationService;
use App\Services\WarehouseService;
//use function GuzzleHttp\json_decode;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditUtilize;

class RecurringInvoiceService
{
    /**
     * @var invoice
     */
    private $invoice;
    private $activityLogService;
    private $checkEmailService;
    private $preferenceService;
    private $salesOrderService;
    private $taxService;
    private $warehouseService;
    private $stockService;
    private $invoiceTermService;

    use SearchContactTrait;
    use SearchItemsTrait;
    /**
     * recurringInvoiceService constractor
     */
    public function __construct()
    {
        $this->invoice = new Invoice;
        $this->invoiceService = new InvoiceService();
        $this->preferenceService = new PreferenceService;
        $this->salesOrderService = new SalesOrderService;
        $this->invoiceTermService = new InvoiceTermService;
        $this->taxService = new TaxService;
        $this->stockService = new StockService;
        $this->activityLogService = new ActivityLogService();
        // $this->itemService = new ItemService;
        $this->checkEmailService = new EmailCheckService();
        $this->warehouseService = new WarehouseService;
    }

    /**
     * logs the activity of Recurring invoice
     *
     * @param Invoice $invoice
     * @param string $type
     * @param string $description
     */
    public function logActivity(Invoice $invoice, $type, $description)
    {
        $title = "Recurring Invoice " . $type;
        $subject_id = $invoice->id;
        $subject = 'recurring_invoice';
        $model_name = "Invoice";
        $model_key = $invoice->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

    /**
     * handle  Recurring invoice item deatil create event
     *
     * @param InvoiceItemDetail $invoiceItemDetail
     *
     */
    public function handleInvoiceItemDetailCreated(InvoiceItemDetail $invoiceItemDetail)
    {
        if(isset($invoiceItemDetail['sales_order_item_detail_id']) && $invoiceItemDetail['sales_order_item_detail_id'] != null) {
            $salesOrderItemDetail = SalesOrderItemDetail::where('id', $invoiceItemDetail['sales_order_item_detail_id'])->first();
            $salesOrderItemDetail->update([
                'invoiced' => $salesOrderItemDetail->invoiced + $invoiceItemDetail['quantity']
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
     * handle Recurring invoice item detail updating event
     *
     * @param InvoiceItemDetail $invoiceItemDetail
     *
     */
    public function handleInvoiceItemDetailUpdating(InvoiceItemDetail $invoiceItemDetail)
    {
        $previousInvoiceItemDetail = InvoiceItemDetail::where('id', $invoiceItemDetail->id)->first();
        if (isset($invoiceItemDetail['sales_order_item_detail_id']) && $invoiceItemDetail['sales_order_item_detail_id'] != null) {
            $salesOrderItemDetail = SalesOrderItemDetail::where('id', $invoiceItemDetail['sales_order_item_detail_id'])->first();
            if ($invoiceItemDetail->quantity - $previousInvoiceItemDetail->quantity != 0) {
                $salesOrderItemDetail->update([
                    'invoiced' => $salesOrderItemDetail->invoiced + $invoiceItemDetail->quantity - $previousInvoiceItemDetail->quantity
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
     * handle  Recurring invoice item detail delete event
     *
     * @param InvoiceItemDetail $invoiceItemDetail
     *
     */
    public function handleInvoiceItemDetailDeleted(InvoiceItemDetail $invoiceItemDetail)
    {
        if (isset($invoiceItemDetail['sales_order_item_detail_id']) && $invoiceItemDetail['sales_order_item_detail_id'] != null) {
            $salesOrderItemDetail = SalesOrderItemDetail::where('id', $invoiceItemDetail['sales_order_item_detail_id'])->first();
            $salesOrderItemDetail->update([
                'invoiced' => $salesOrderItemDetail->invoiced - $invoiceItemDetail['quantity']
            ]);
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
     * Returns  Recurring invoice number for next invoice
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
     * Returns list of Repeat Duration
     *
     * @param null
     * @return mixed
     */
    // confirmation required from sir basit about its response either it is static or from DB;
    private function getrepeatDurationList()
    {
        return  config('calendrical');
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
     * Returns independent invoice create data
     *
     * @return mixed
     */
    public function getCreateData()
    {
        $data['invoice_no'] = $this->getNextInvoiceNo();
        $data['order_no'] = null;
        $data['customers'] = $this->getCustomerList();
        $data['repeat_duration'] = $this->getrepeatDurationList();
        $data['invoiceable_items'] = $this->getInvoiceableItemList();
        $data['invoice_terms'] = $this->invoiceTermService->list();
        $data['discount_preference'] = $this->preferenceService->getDiscountPreference();
        $data['sales_order_preference'] = $this->preferenceService->getSalesOrderPreference();
        $data['invoice_preference'] = $this->preferenceService->getInvoicePreference();
        $data['taxes'] = $this->taxService->listByName();
        $data['base_currency'] = with(new CurrencyService())->getOrganizationBaseCurrency();
        $data['warehouses'] = $this->getWarehouseList();
        $data['sales_person'] = $this->salesOrderService->salesPerson();
        $data['sales_person_user'] = CheckUserRole(request()->_current_user);
        return $data;
    }

    /**
     * store invoice
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $data['invoice_term_id'] = $data['invoice_terms']['id'];

//        return GetPaymentTermsValueDateRange($data['start_date'], $data['invoice_term_id'],$organizationId);
        $data['invoice_no'] =  $this->getNextInvoiceNo();
        $data['due_date'] =  GetPaymentTermsValueDateRange($data['start_date'], $data['invoice_term_id'],$organizationId);
        $data['invoice_date'] = $data['start_date'];

//        $nextRecurringInvoiceDate =  $this->nextRecurringInvoiceDate($data['start_date'],$data['end_date'],$data['repeat_duration'])? : null;
        $invoiceStore = $this->invoiceService->store($data);
        return $invoiceStore;
    }

    /**
     *  Recurring Invoice List
     *
     * @param $filter
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $start
     * @param $end
     * @param $contactId
     * @return Invoice[]|\Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public function list($filter, $sortBy, $orderBy, $page, $view, $search = null, $start = null, $end = null, $contactId=null)
    {

        $organizationId = request()->_current_user->current_organization_id;
        $salesPerson = CheckUserRole(request()->_current_user);
        $userId = request()->get('_current_user')->id;
        $moduleName = 'recurring-invoices';
        //check Module Permission
        $CheckModulesPermission = CheckModulesPermission( $userId , $organizationId , $moduleName);

        $invoice = Invoice::select('invoices.*', 'contacts.display_name')->with([
            'customer' => function ($query) {
                $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
            },
            'currency'
//            ,'creditNotes'
        ])
            ->leftJoin('contacts', 'invoices.customer_id', '=', 'contacts.id')
            ->where('contacts.deleted_at', null)
            ->where('invoices.organization_id', $organizationId)
            ->where('recurring_invoice',1);

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){ // books 
            $invoice = $invoice->WhereJsonContains('invoices.platform_type',config('app.platformtype_name')); // books 
        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $invoice = $invoice->where(function($query){
                $query->WhereJsonContains('invoices.platform_type',config('app.ims')) // ims 
                    ->orWhereJsonContains('invoices.platform_type',config('app.platformtype_name')); // books 
            });
        }
        if($salesPerson){
            $invoice->where('invoices.sales_person_id', request()->_current_user->id);
        }
        $timeZoneOffset = "+00:01";
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($filter) {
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
                if($filter == 'due'){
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
                $invoice->whereIn('status', ['sent']);
                break;
            // case 'ims':
            //     $invoice->whereJsonContains('invoices.platform_type', 'ims');
            //     break;
            // case 'books':
            //     $invoice->whereJsonContains('invoices.platform_type', 'books');
            //     break;
            default:
                if ($filter) {
                    $invoice->where('status', $filter);
                }
        }
        if($search) {
            $invoice->whereIn('invoices.id', Invoice::searchIds($search));
        }
        if($contactId){
            $invoice->where('customer_id', $contactId);
        }
        if ($sortBy != 'display_name' && $sortBy != 'status') {
            if($search && $sortBy == "created_at") {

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

           return ['recurring_invoices' => $view ? $invoice->paginate($view) : $invoice->get()];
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
          return  ['recurring_invoices' => GetCustomPagination($data,$page,$view)];
        }
      return  ['recurring_invoices' => $data];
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
        return $this->getContacts($view,$search,$contactId,2,$orgId,$module);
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
     * get invoice details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $data['invoice_info'] = Invoice::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'invoiceDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' =>
                            function ($query) {
                                $query->select(['id', 'name', 'sku', 'unit', 'type', 'inventory_type', 'images', 'upc', 'mpn', 'ean', 'isbn']);
                                $query->setEagerLoads(['stocks' => function ($query) {
                                    $query->setEagerLoads(['warehouse' => function ($query) {
                                        $query->setEagerLoads([]);
                                    }]);
                                }]);
                            },
                        'tax' => function ($query) {
                            $query->select(['id', 'name', 'rate', 'authority']);
                        },
                        'salesOrderItemDetail' => function ($query) {
                            $query->select([
                                'id', 'sales_order_id', 'item_id', 'item_name', 'quantity as ordered_quantity',
                                'invoiced as invoiced_quantity'
                            ]);
                        }
                    ]);
                },
                'customer' => function ($query) {
                    $query->select(['id', 'company_name', 'display_name']);
                },
                'invoiceCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                },
//                'creditNotes',
                'salesPerson',
            ])
            ->where('recurring_invoice',1)
            ->first();

        if(!$data['invoice_info']) {
            abort(422, 'Recurring Invoice not found.');
        }
        $salesPerson = CheckUserRole(request()->_current_user);
        if($salesPerson && ($data['invoice_info']['sales_person_id'] != request()->_current_user->id)){
            abort(403, "Access is not allowed.");
        }
        if($data['invoice_info']['billing_address'] != null)
        {
            $data['invoice_info']['billing_address'] = json_decode($data['invoice_info']['billing_address']);
        }

        $discount = 0;
        foreach ($data['invoice_info']['invoiceDetails'] as $detail){
            $itemDiscountType = isset($detail->discount_type) ? $detail->discount_type : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($detail->discount_item_level) ? $detail->discount_item_level : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($detail->discount_item_level) ? ($detail->rate * $detail->quantity * $detail->discount_item_level) / 100 : 0;
                    break;
            }
            $discount = $discount + $itemDiscount;
        }
        $data['invoice_info']['discount'] =  round($discount, 2);
//        $data['invoice_info']['attachments']  = Attachment::where(['model'=>'invoice', 'subject_id' => $id])->get();

        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $uniqueSalesOrderIds = array_unique(array_filter($data['invoice_info']['invoiceDetails']->pluck('sales_order_id')->toArray()));
//        $data['invoice_info']['sales_orders'] = SalesOrder::select('id', 'sales_order_no', 'status', 'order_date', 'expected_shipment_date')->with('sync_order')
        $data['invoice_info']['sales_orders'] = SalesOrder::select('id', 'sales_order_no', 'status', 'order_date', 'expected_shipment_date')
            ->whereIn('id', $uniqueSalesOrderIds)
            ->get();
//        $data['invoice_info']['sync_order'] = (isset($data['invoice_info']['sales_orders'][0]) && $data['invoice_info']['sales_orders'][0]->sync_order) ? true : false;
        $data['warehouses'] = $this->getWarehouseList();
        $data['invoice_info']['payment_made'] = formatNumber(Invoice::paymentRecord($id,request()->_current_user->current_organization_id),'price');
//        $data['invoice_info']['payment_via_credits'] = formatNumber(Invoice::paymentViaCredit($id,request()->_current_user->current_organization_id),'price');

//        $orgPlatForm = GetPlatformTypeById(request()->_current_user->current_organization_id);
    //    $invoiceTerm = InvoiceTerm::where(['name'=> $data['invoice_info']->invoice_term_name,
    //        'value'=> $data['invoice_info']->invoice_term_value]);
//        if($orgPlatForm == 'books'){
//            $invoiceTerm = $invoiceTerm->whereNull('organization_id');
//        }else{
//            $invoiceTerm = $invoiceTerm->where('organization_id', request()->_current_user->current_organization_id);
//        }
//
//        $data['invoice_info']['invoice_terms'] = $invoiceTerm->first();
        return $data;
    }

    /**
     * get invoice details
     *
     * @param integer $invoiceId
     * @return mixed
     */
    public function getEditData($invoiceId)
    {
        $data = $this->show($invoiceId);
      
        $data['invoice_info']->invoice_term_id = with(new InvoiceTermService())->getInvoiceTermByNameAndValue(
            $data['invoice_info']->invoice_term_name,
            $data['invoice_info']->invoice_term_value,
            $data['invoice_info']->organization_id
        );
            $data['repeat_duration'] = $this->getrepeatDurationList();
        return $data;
        if($data['invoice_info']['sync_order'] == true){
            abort(422, "Recurring Invoice is created from ecom channel. Recurring Invoice cannot be editable.");
        }
        $data['customers'] = $this->getCustomerList();
        $data['repeat_duration'] = $this->getrepeatDurationList();
        $data['invoiceable_items'] = $this->getinvoiceableItemList();
        $data['invoice_terms'] = $this->invoiceTermService->list();
        $data['discount_preference'] = $this->preferenceService->getDiscountPreference();
        $data['invoice_preference'] = $this->preferenceService->getInvoicePreference();
        $data['taxes'] = $this->taxService->listByName();
        // $data['invoiceable_confirmed_sales_orders'] = $this->getInvoiceableConfirmedSalesOrders($data['invoice_info']['customer']['id']);
        $data['warehouses'] = $this->getWarehouseList();
        $data['sales_person'] =  $this->salesOrderService->salesPerson();
        $data['sales_person_user'] = CheckUserRole(request()->_current_user);
        return $data;
    }

    /**
     * get invoice details
     *
     * @param integer $id
     * @return mixed
     */
    public function update($data, $id)
    {
        // $data['invoice_term_name'] = $data['invoice_terms']['name'];
        // $data['invoice_term_value'] = $data['invoice_terms']['value'];
        $invoiceUpdate = $this->invoiceService->update($data,$id);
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
        $invoiceUpdate->update($recurrInvoice);
        $this->logActivity(
            $invoiceUpdate,
            'updated',
            'Recurring Invoice updated.'
        );
        return $invoiceUpdate;
    }

    /**
     * invoice delete
     *
     * @param integer $id
     * @return void
     */
    public function destroy($id)
    {
        $invoiceDelete = $this->invoiceService->destroy($id);
        return $invoiceDelete;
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
            $this->invoice = Invoice::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)->with('creditNotes')
                ->first();
            if (isset($this->invoice->creditNotes) && count($this->invoice->creditNotes) > 0 ) {
                continue;
            }
            if (($this->invoice->getOriginal('status') != 'partially paid' &&  $this->invoice->getOriginal('status') != 'sent' && $this->invoice->getOriginal('status') != 'paid') || $this->invoice->total == 0) {
                InvoiceItemDetail::where('invoice_id', $id)->get()->each(function ($invoiceItem) use (&$salesOrderIdsToBeUpdated) {
                    $salesOrderIdsToBeUpdated[] = $invoiceItem->sales_order_id;
                    $invoiceItem->delete();
                });
                $invoiceItemDetails->each(function ($invoiceItem) {
                    $invoiceItem->delete();
                });
                $this->invoice->delete();
                $count++;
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
            return ['message' => 'Successfully deleted your selected Invoices that have no payment records. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected invoices.'];
    }

    /**
     * salesorder mark as void
     *
     * @param integer $id
     * @return boolean
     */
    public function recurringInvoiceStatus($id,$status)
    {
        $recurrInvoice = Invoice::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('is_active',1)
            ->first();
        if (!$recurrInvoice) {
            abort(422, "Recurring Invoice not found.");
        }

        if ($recurrInvoice->recurring_status == $status && $recurrInvoice->recurring_status == 'active') {

            abort(422, "Recurring Invoice Already Active.");
        } elseif($recurrInvoice->recurring_status == $status && $recurrInvoice->recurring_status == 'stopped'){

            abort(422, "Recurring Invoice Already Stopped.");
//            return false;
        }else {
            DB::beginTransaction();
            Invoice::find($id)->update([
                'recurring_status' => $status
            ]);
            DB::commit();
            return true;
        }
    }


}
