<?php

namespace App\Services\SalesOrder;

use App\Events\ModuleDataUpdateEvent;
use App\Jobs\SendMailWithPdfAndFilesJob;
use App\Mail\MailTemplate;
use App\Mail\MailWithPdfAndFiles;
use App\Models\Contact\ContactPerson;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\Package\Shipment;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Estimates\Estimates;
use App\Models\Estimates\EstimatesItemDetail;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SyncOrder\SyncOrder;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
use App\Services\NumberPreferenceService;
use App\Services\TableSetting\TableSettingService;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
use Image;
use function foo\func;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\Tax\TaxService;
use App\Services\PreferenceService;
use App\Services\WarehouseService;
use App\Services\ContactService;
use App\Models\DeliveryMethod;
use App\Models\Organization\OrganizationUser;
use App\Models\Role;
use App\Models\Tax;
use App\Models\ActivityLog;
use App\Services\Item\ItemService;
use App\Services\Estimates\EstimatesService;
use App\Models\Item\Item;
use App\Models\BackorderDropship;
use App\Models\Stock;
use App\Services\OrganizationService;
use App\Models\Contact\Contact;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use App\Models\Invoice\Invoice;
use App\Models\Package\Package;
use Illuminate\Support\Facades\Response;
use phpDocumentor\Reflection\Types\Integer;
use App\Models\Contact\ContactAddress;
use App\Models\Warehouse;
use App\Traits\TaxCalculations;
use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;
use App\Models\TaxGroup;
use App\Services\Stock\StockService;
use Illuminate\Support\Str;

class SalesOrderService
{
     use TaxCalculations;
     use SearchContactTrait;
     use SearchItemsTrait;

     private $activityLogService;
     private $checkEmailService;
     private $taxService;
     private $preferenceService;
     private $warehouseService;
     private $contactService;
     private $itemService;

    /**
     * SalesOrdeuirService constractor
     */
    public function __construct()
    {
        $this->taxService = new TaxService;
        $this->preferenceService = new PreferenceService;
        $this->warehouseService = new WarehouseService;
        $this->contactService = new ContactService;
        $this->itemService = new ItemService;
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
        $this->estimatesService = new EstimatesService();
    }

    /**
     * logs the activity of sales order
     *
     * @param SalesOrder $salesOrder
     * @param string $type
     * @param string $description
     */
    public function logActivity(SalesOrder $salesOrder, $type, $description)
    {
        $title = 'Sales Order ' . $type;
        $subject_id = $salesOrder->id;
        $subject = 'sales_order';
        $model_name = "SalesOrder";
        $model_key = $salesOrder->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * sales order status update for invoice and package store and update
     *
     */
    public function salesOrderConfirmStatusForInvoiceAndPackage($salesOrderId)
    {
        $salesOrder = SalesOrder::where('id', $salesOrderId)->first();
        if ($salesOrder->status == 'draft') {
            $salesOrder->update([
                'status' => 'confirmed'
            ]);
            $userId = Auth::user()->id;
        }
    }

    /**
     * Sales Order List
     *
     * @param $filter
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $search
     * @param $start
     * @param $end
     * @param $contactId
     * @param $resolution
     * @return mixed
     */
    public function list($filter, $sortBy, $orderBy, $view, $page, $resolution, $search = null, $start = null, $end = null, $contactId=null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $salesOrderPreference = $this->preferenceService->getSalesOrderPreference()->preferences;
        $salesPerson = CheckUserRole(request()->_current_user);
        $timeZoneOffset = "+00:01";
        $userId = request()->get('_current_user')->id;
        $moduleName = 'sales-order';
        $tableSetting = with(new TableSettingService())->list('sales-order', $resolution);
        // check Modules permissions
        $CheckModulesPermission = CheckModulesPermission( $userId , $organizationId , $moduleName);
        if(isset($sortBy) && $sortBy == "order_date"){
            $sortBy = "created_at";
        }
        $salesOrder = SalesOrder::with(['currency' => function($currency){
            $currency->select('id', 'name', 'symbol');
        }])
        ->where('sales_orders.deleted_at', null);
        //->where('contacts.deleted_at', null);

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){ //books

            $salesOrder = $salesOrder->WhereJsonContains('platform_type',config('app.platformtype_name')); //books

        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $salesOrder = $salesOrder->where(function($query){
                $query->WhereJsonContains('sales_orders.platform_type',config('app.ims')) // ims
                    ->orWhereJsonContains('sales_orders.platform_type',config('app.platformtype_name')); //books
            });

        }

        if($salesPerson){
            if($salesPerson === true){
                $salesOrder->where('sales_orders.sales_person_id', request()->_current_user->id);
            } else if($salesPerson != 'sales_person'){
                $showAllRecords = $salesOrderPreference->show_admin_records;
                if(!$showAllRecords){
                    $orgUsers = GetOrganizationSalesPersons($organizationId,request()->_current_user->id);
                    $salesOrder->whereIn('sales_orders.sales_person_id', $orgUsers);
                }

            }
        }
        switch ($filter) {
            case 'all':
                break;
            case 'invoiced':
                if($start && $end){
                    $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->where(DB::raw("CONVERT_TZ(sales_orders.order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(sales_orders.order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)))
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) = sum(invoiced)"))
                        ->pluck('sales_orders.id')->toArray();
                }else {
                    $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) = sum(invoiced)"))
                        ->pluck('sales_orders.id')->toArray();
                }
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;
            case 'not fully invoiced':
                if($start && $end){
                    $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->where(DB::raw("CONVERT_TZ(sales_orders.order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(sales_orders.order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)))
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) != sum(invoiced)"))
                        ->pluck('sales_orders.id')->toArray();
                }else {
                    $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) != sum(invoiced)"))
                        ->pluck('sales_orders.id')->toArray();
                }
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;
            case 'not fully packed':
                if($start && $end){
                    $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->where(DB::raw("CONVERT_TZ(sales_orders.order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(sales_orders.order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)))
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) != sum(packed)"))
                        ->pluck('sales_orders.id')->toArray();
                }else {
                    $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) != sum(packed)"))
                        ->pluck('sales_orders.id')->toArray();
                }
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;
            case 'shipped':
                $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                    ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                    ->groupBy('sales_order_item_details.sales_order_id')
                    ->havingRaw(DB::raw("sum(quantity) = sum(shipped)"))
                    ->pluck('sales_orders.id')->toArray();
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;
            case 'fulfilled':
                $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                    ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                    ->groupBy('sales_order_item_details.sales_order_id')
                    ->havingRaw(DB::raw("sum(quantity) = sum(delivered)"))
                    ->pluck('sales_orders.id')->toArray();
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;
            case 'backordered':
            case 'backorder':
                $salesOrder->whereIn('sales_orders.backorder_status', ['backordered','partially backordered']);
                break;
            case 'dropshipped':
                $salesOrder->whereIn('sales_orders.dropship_status', ['dropshipped','partially dropshipped']);
                break;
            case 'confirmed':
                $salesOrder->where('sales_orders.status', 'confirmed');
                if ($salesOrderPreference->invoice && $salesOrderPreference->shipment) {
                    $salesOrder->where(function ($query) {
                        $query->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced'");
                        $query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                    });
                }
                if ($salesOrderPreference->invoice && !$salesOrderPreference->shipment) {
                    $salesOrder->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced'");
                }
                if ($salesOrderPreference->shipment && !$salesOrderPreference->invoice) {
                    $salesOrder->whereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                }
                break;
            case 'closed':
                if ($salesOrderPreference->invoice) {
                    $salesOrder->where('sales_orders.invoice_status', 'invoiced');
                }
                if ($salesOrderPreference->shipment) {
                    $salesOrder->where('sales_orders.shipment_status', 'delivered');
                }
                break;
            case 'market_place':
                $salesOrder->whereIn('sales_orders.id', SalesOrder::marketplaceOrderIds());
                break;
            // case 'ims':
            //     $salesOrder->where('sales_orders.platform_type', null);
            //     break;
            // case 'books':
            //     $salesOrder->where('sales_orders.platform_type', 'books');
            //     break;
            case 'woocom':
                $salesOrder->whereIn('sales_orders.id', SalesOrder::woocomOrderIds('woo-commerce'));
                break;

            default:
                $salesOrder->where('sales_orders.status', $filter);
        }
        $salesOrder->where('sales_orders.organization_id', $organizationId);
        if($contactId){
            $salesOrder->where('sales_orders.customer_id', $contactId);
        }
        if($search && $sortBy == "created_at"){
            $salesOrder->whereIn('sales_orders.id', SalesOrder::searchIds($search));
            //$salesOrder->where('sales_orders.sales_order_no', 'like', '%' .$search. '%' )->orWhere('contacts.display_name', 'like', '%' .$search. '%' );
            $salesOrder->orderByRaw('CASE
                WHEN sales_orders.sales_order_no LIKE "'.$search.'%" THEN 1
                WHEN sales_orders.sales_order_no LIKE "%'.$search.'%" THEN 2
                WHEN contacts.display_name LIKE "'.$search.'%" THEN 3
                WHEN contacts.display_name LIKE "%'.$search.'%" THEN 4
                ELSE 5
                END');
        }else if($search){
            $salesOrder->whereIn('sales_orders.id', SalesOrder::searchIds($search));
        }
        if($sortBy != 'status'){
            if($sortBy == 'display_name') {
                $salesOrder->orderByRaw("display_name REGEXP '^[^A-Za-z]' ".$orderBy.", display_name ".$orderBy);
            }
            else{
                $salesOrder->orderBy($sortBy, $orderBy);
            }
            $data =  ($view) ?  $salesOrder->paginate($view) : $salesOrder->get();
            return ['salesOrders' => $data, 'table_setting' => $tableSetting];
        }
        else{
            $salesOrder = $salesOrder->get();
            $data = $salesOrder->toArray();
            $keys = array_column($data, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $data) :
                array_multisort($keys, SORT_ASC, $data);
            $data = GetCustomPagination($data,$page,$view);
            return ['salesOrders' => $data, 'table_setting' => $tableSetting];
        }
    }

  /**
   * create sales order
   *
   * @param array $data
   * @return mixed
   */
    public function store($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        if (isset($data['billing_address_id'])) {
            $billingAddress = $this->processContactAddress($data['billing_address_id'])['contactAddress'];
        }
        if (isset($data['shipping_address_id'])) {
            $shippingAddress = $this->processContactAddress($data['shipping_address_id'])['contactAddress'];
        }
        $preProcessedData = $this->preProcessItems($data);
        $salesOrderItems = $preProcessedData['salesOrderItems'];
        $total = $preProcessedData['total'];

        if (empty($data['sales_person_id'])) {
            if ($this->isSalesPerson() == true) {
                $data['sales_person_id'] = request()->_current_user->id;
            }
        }
        $status = 'draft';
        if(isset($data['confirmed']) && $data['confirmed']) {
            $status = 'confirmed';
        }
        if(isset($data['customer_id']) && $data['customer_id']) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }
        DB::beginTransaction();
        $salesOrder = SalesOrder::create([
            'customer_id' => isset($data['customer_id']) ? $data['customer_id'] : null,
            'display_name' => isset($data['customer_id']) ? $contact->display_name : null,
            'billing_address_id' => isset($data['billing_address_id']) ? $data['billing_address_id'] : null,
            'shipping_address_id' => isset($data['shipping_address_id']) ? $data['shipping_address_id'] : null,
            'billing_address' => isset($data['billing_address_id']) ? json_encode($billingAddress) : null,
            'shipping_address' => isset($data['shipping_address_id']) ? json_encode($shippingAddress) : null,
            'sales_order_no' => isset($data['sales_order_no']) ? $data['sales_order_no'] : null,
            'order_date' => isset($data['order_date']) ? $data['order_date'] : null,
            'expected_shipment_date' => isset($data['expected_shipment_date']) ? $data['expected_shipment_date'] : null,
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'delivery_method_id' => isset($data['delivery_method_id']) ? $data['delivery_method_id'] : null,
            'customer_note' => isset($data['customer_note']) ? $data['customer_note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'warehouse_id' => isset($data['warehouse_id']) ? $data['warehouse_id'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'adjustment' => isset($data['adjustment']) ? $data['adjustment'] : null,
            'shipping_charge' => isset($data['shipping_charge']) ? $data['shipping_charge'] : null,
            'discount_level' => isset($data['discount_level']) ? $data['discount_level'] : null,
            'platform_type' => config('app.platform_type'),
            'total' => $total,
            'status' => isset($data['status']) ? $data['status'] : $status,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'clone_status' => isset($data['clone_status']) ? $data['clone_status'] : 0,
        ]);
        if($salesOrder){
            $count = SalesOrder::where(["sales_order_no" => $salesOrder->sales_order_no, "organization_id" => $salesOrder->organization_id])->count();
            if($count > 1){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $salesOrder->update(['sales_order_no' => $this->getNextSalesOrderNo()]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        $salesOrderItemDetails = [];
        foreach ($salesOrderItems as $value) {
            $salesOrderItemDetails[] = [
                'sales_order_id' => $salesOrder->id,
                'item_id' => $value['item_id'],
                'item_name' => $value['item_name'],
                'warehouse_id' => $value['warehouse_id'],
                'quantity' => $value['quantity'],
                'invoiced' => 0,
                'packed' => 0,
                'shipped' => 0,
                'delivered' => 0,
                'discount_item_level' => $value['discount_item_level'],
                'discount_type' => $value['discount_type'],
                'rate' => $value['rate'],
                'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                'tax_name' => $value['tax_name'],
                'tax_rate' => isset($value['tax_rate']) ? $value['tax_rate'] : null,
                'tax_amount' => isset($value['tax_amount']) ? $value['tax_amount'] : null,
                'amount' => $value['amount'],
                'extra_description' => $value['extra_description'],
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'platform_type' => config('app.platform_type'),
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
        }
        SalesOrderItemDetail::insert($salesOrderItemDetails);

        DB::commit();
        return $salesOrder;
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
        $itemListGroupedByItemId = Item::select('id', 'name')->whereIn('id', $itemIds)->get()->groupBy('id')->toArray();
        $salesOrderItems = [];
        $salesOrderSubtotal = 0;
        $salesOrderSubtotalWithTaxAndDiscount = 0;

        foreach ($data['items'] as $value) {

            $temp = [];
            $temp['item_id'] = $value['id'];
            $temp['sales_order_item_detail_id'] = isset($value['salesOrderItemDetailId']) ? $value['salesOrderItemDetailId'] : null;
            $temp['item_name'] = $itemListGroupedByItemId[$value['id']][0]['name'];
            $temp['quantity'] = $value['quantity'];
            $temp['warehouse_id'] = $value['warehouseId'];
            $temp['rate'] = $value['rate'];
            $temp['extra_description'] = ($value['extra_description']) ? $value['extra_description'] : null;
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
            $temp['discount_item_level'] = isset($value['discount_item_level']) ? $value['discount_item_level'] : null;
            $temp['discount_type'] = isset($value['discount_type']) ? $value['discount_type'] : null;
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
            $temp['amount_without_tax_and_discount'] = sprintf("%01.2f",(float)($value['rate'] * $value['quantity']));
            $temp['amount'] = sprintf("%01.2f",$temp['amount_without_tax_and_discount'] + $temp['tax_amount'] - $itemDiscount);
            $salesOrderItems[] = $temp;
            $salesOrderSubtotal = sprintf("%01.2f",(float) ($salesOrderSubtotal + $temp['amount_without_tax_and_discount']));
            $salesOrderSubtotalWithTaxAndDiscount = sprintf("%01.2f",(float) ($salesOrderSubtotalWithTaxAndDiscount + $temp['amount']));

        }
        $transactionDiscountType = isset($data['discount_type']) ? $data['discount_type'] : null;
        $transactionDiscount = 0;

        switch ($transactionDiscountType) {
            case 'amount':
                $transactionDiscount = isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0;
                break;
            case 'percent':
                $transactionDiscount = isset($data['discount_transaction_level']) ? ($salesOrderSubtotal * $data['discount_transaction_level']) / 100: 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ?$data['adjustment']: 0;
        $shippingCharge = isset($data['shipping_charge']) ? $data['shipping_charge'] : 0;
        $discount = formatNumber($transactionDiscount,'price');
        $salesOrderSubtotalWithTaxAndDiscount2 = formatNumber($salesOrderSubtotalWithTaxAndDiscount,'price');
        $adjustment2 = formatNumber($adjustment,'price');
        $shippingCharge2 = formatNumber($shippingCharge,'price');
        $total = sprintf("%01.2f",$salesOrderSubtotalWithTaxAndDiscount2 - $discount + $adjustment2 + $shippingCharge2);
        if ($total < 0) {
            abort(422, "Total can not be negative.");
        }
        return [
            'salesOrderItems' => $salesOrderItems,
            'total' => $total,
        ];
    }

    /**
     * check if the user is sales person or not
     *
     * @return boolean
     */
    public function isSalesPerson()
    {
        $currentOrgUser = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('user_id', request()->get('_current_user')->id)
            ->first();
        return Role::where('id', $currentOrgUser->role_id)->where('slug', 'sales_person')->exists();
        // return json_encode(Role::where('id', $currentOrgUser->role_id)->where('type', 'sales')->exists());
    }

    private function getNextSalesOrderNo(){
        $salesOrderNO = SalesOrder::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
        $salesOrderNO = str_pad($salesOrderNO, 6, '0', STR_PAD_LEFT);
        return with(new NumberPreferenceService())->getSalesOrderPreference()->preferences->soFormat.'-'.$salesOrderNO;
//        return request()->get('_current_organization_prefix_preference')['salesorder']->soFormat.'-'.$salesOrderNO;
    }

    /**
     * Returns sales order invoice create data
     *
     * @param $estimateId
     * @return array
     */
    public function convertEstimateToSaleOrder($estimateId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        //check module permission if modeule has permission to convert
        $userId = request()->get('_current_user')->id;
        $moduleName = 'sales-order';
        // check Estimate Modules permission
        $checkEstimateModulePermission = CheckEstimateModulePermission( $userId , $organizationId , $moduleName);
        if($checkEstimateModulePermission == false){
            abort(401, 'Module Permission Access Denied');
        }
        $estimate = with(new EstimatesService())->show($estimateId);
        if (!$estimate) {
            abort(404, "Estimate not found.");
        }
        if($estimate->status !== 'accepted'){
            abort(401, 'Estimates with '.$estimate->status.' status cannot be Converted to SalesOrder');
        }
        $data = [
            "adjustment" => isset($estimate->adjustment) ? $estimate->adjustment : null,
            "customer_id" => isset($estimate->customer_id) ? $estimate->customer_id: null,
            "customer_note" => isset($estimate->customer_note) ? $estimate->customer_note: null,
            "discount_transaction_level" => isset($estimate->discount_transaction_level) ? $estimate->discount_transaction_level : 0,
            "expected_shipment_date" => isset($estimate->expiry_date) ? $estimate->expiry_date : null,
            "order_date" => isset($estimate->estimate_date) ? $estimate->estimate_date : null,
            "reference" => isset($estimate->reference) ? $estimate->reference : null,
            "sales_order_no" => $this->getNextSalesOrderNo(),
            "shipping_charge" => isset($estimate->shipping_charge) ? $estimate->shipping_charge : null,
            "terms_and_condition" => isset($estimate->terms_and_condition) ? $estimate->terms_and_condition : null,
            "total" => isset($estimate->total) ? $estimate->total : null,
            "status" => "confirmed",
            "warehouse_id" => isset($estimate->warehouse_id) ? $estimate->warehouse_id : null,
        ];

        foreach ($estimate->estimatesDetails as $estimatesItems) {
            $value = $estimatesItems->items;
            $salesOrderItemDetails[] = [
                'id' => $value->id,
                'item_name' => $value->name ,
                'quantity' => $estimatesItems->quantity,
                'discount_item_level' => $estimatesItems->discount_item_level,
                'discount_type' => $estimatesItems->discount_type,
                'extra_description' => $estimatesItems->extra_description,
                'sort_order' => isset($estimatesItems->sort_order) ? $estimatesItems->sort_order : 0,
                'rate' => $estimatesItems->rate,
                'tax_id' => $estimatesItems->tax_id,
                'tax_name' => $estimatesItems->tax_name,
                'tax_rate' => $estimatesItems->tax_rate ? $estimatesItems->tax_rate : null,
                'tax_amount' => $estimatesItems->tax_amount ? $estimatesItems->tax_amount : null,
                'amount' => $estimatesItems->amount,
                'warehouseId' => $estimatesItems->warehouse_id,
                'warehouse_id' => $estimatesItems->warehouse_id
            ];
        }

        $data["items"] = $salesOrderItemDetails;
        $salesOrder = $this->store($data);

        Estimates::find($estimateId)->update([
            'status' => 'closed',
            'sales_orders_id'=>$salesOrder->id,
            'convert_status'=> 'sales'
        ]);
        DB::commit();
        return $salesOrder;
    }

    /**
     * Returns estimates Sale Order create data
     *
     * @param $estimateId
     * @return array
     */
    public function getEstimateSaleOrderCreateData($estimateId)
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

        $estimate = with(new EstimatesService())->show($estimateId);
        if ($estimate->status !== 'accepted') {
            abort(401, 'Estimates with '.$estimate->status.' status cannot be Converted to Sale Order');
        }

        return [
            'sales_order_no' => $this->getNextSalesOrderNo(),
            'sales_person' => $this->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
            'estimates' => $estimate,
            'customer_id' => $estimate->customer_id,
            'customers' => with(new ContactService())->show($estimate->customer_id),
//            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'tax_list' => $this->taxService->listByName(),
            'preference_list' => [
                'estimate_preference' => $this->preferenceService->getEstimatePreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference'    => $this->preferenceService->getStockPreference(),
                'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
            ],
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => [],
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
        ];
    }

    /**
     * get sales order create data
     *
     * @return mixed
     */
    public function getCreateData($contactId=null)
    {
        return ([
            //'sales_order_no' => 'SO-' . str_pad($salesOrderNO, 6, '0', STR_PAD_LEFT),
            'sales_order_no' => $this->getNextSalesOrderNo(),
            'sales_person' => $this->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'tax_list' => $this->taxService->listByName(),
            'preference_list' => [
                'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->listByName(),
//            'customer_list' => $this->customerList(),
            // 'customer_list' => $this->contactService->list('customer'),
            'customer_list' => ($contactId) ? $this->getDropDownContacts(null,null,null,null,$contactId) : [],
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
/*            'item_list' => Item::with(['stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
                }, 'purchaseAccount' => function ($query) {
                    $query->setEagerLoads([]);
                },
                'tax' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
                ->select('id', 'name', 'sku', 'unit', 'sales_unit_price', 'images', 'tax_id', 'inventory_type', 'upc', 'mpn', 'ean', 'isbn')
                ->where('is_active', 1)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                //->orderBy('name', 'asc')->get(),
                ->orderByRaw("CAST(name AS UNSIGNED), name asc")->get()*/
            'item_list' => []
        ]);
    }

    /**
     * get salesorder details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', $organizationId)
            ->with([
                'salesOrderDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' =>
                            function ($query) {
                                $query->setEagerLoads([
                                    'stocks' => function ($query) {
                                        $query->setEagerLoads([]);
                                        $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
                                    }
                                ]);
                                $query->select(['id', 'name', 'sku', 'unit', 'type', 'images', 'inventory_type', 'items.is_active', 'upc', 'mpn', 'ean', 'isbn']);
                            },
                        'tax' => function ($query) {
                            $query->select(['id', 'name', 'rate', 'authority']);
                        },
                        'warehouses' => function ($query) {
                            $query->select(['id','name','organization_id']);
                        }
                    ]);
                },
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                },
                'shipments' => function ($query) {
                  $query->setEagerLoads([]);
                },
                /*'billingAddress',
                'shippingAddress',*/
                'salesPerson',
                'dropshipments',
                'deliveryMethod',
            ])->first();
        if (!$salesOrder) {
            abort(404, "Sales Order not found.");
        }
        $salesPerson = CheckUserRole(request()->_current_user);
        if($salesPerson && ($salesOrder->sales_person_id != request()->_current_user->id)){
            abort(403, "Access is not allowed.");
        }
        $salesOrder->billing_address = json_decode($salesOrder->billing_address);
        $salesOrder->shipping_address = json_decode($salesOrder->shipping_address);
        $salesOrder->preference_list = [
            'discount_preference' => $this->preferenceService->getDiscountPreference()
        ];
        $salesOrder->get_package_shipment_status = $this->packageShipmentStatus($id);

        $discount = 0;
        foreach ($salesOrder->salesOrderDetails as $detail){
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
        $hideCreateButton = false;
        $salesOrderItemDetails = SalesOrderItemDetail::
        select(
            DB::raw('(sales_order_item_details.quantity - sales_order_item_details.packed) AS remaining_quantity'),
            'quantity',
            'warehouse_id',
            'packed',
            'item_id',
            'dropshipped',
            'backordered',
            'id'
        )
            ->where('sales_order_id', $id)
            ->where('dropshipped', 0)
            ->whereRaw('quantity > packed ')
            ->get();
        if(count($salesOrderItemDetails) === 0){
            $hideCreateButton = true;
        }
        $salesOrder->discount =  $discount;
        $salesOrder->base_currency = with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id);
//        $salesOrder->warehouse_list = $this->warehouseService->listByName();
        $salesOrder->hide_button = $hideCreateButton;
        return $salesOrder;
    }

    public function packageShipmentStatus($id){
        $packages = Package::where('sales_order_id',$id)->get();
        $status = true;
        if($packages){
            foreach ($packages as $package){
                if($package->status == 'not shipped'){
                    $status = false;
                    break;
                }
            }
        }
        return $status;
    }

    /**
     * get data for sales order edit
     *
     * @param integer $id
     * @return mixed
     */
    public function getEditData($id)
    {
        $salesOrder = $this->show($id);
        if ( $salesOrder->invoice_status || $salesOrder->package_status){
            abort(422, "Sales order can not be updated when there are transactions.");
        }
        if ($salesOrder->dropship_status != null) {
            abort(422, "Dropshipped sales order can not be edited.");
        }
        if ($salesOrder->status == 'onhold') {
            abort(422, "Onhold sales order can not be edited.");
        }
        if ($salesOrder->status == 'void') {
            abort(422, "Void sales order can not be edited.");
        }
        return ([
            'tax_list' => $this->taxService->listByName(),
            'sales_person' => $this->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'preference_list' => [
                'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => [],
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
            'item_list' => [],
            'sales_order' => $salesOrder
        ]);
    }

    /**
     * get sales order item list
     *
     * @param integer $id
     * @return mixed
     */
    public function getSalesOrderItemList($warehouseId)
    {
        return $items = Item::with([
            'stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
            },
            'purchaseAccount' => function ($query) {
                $query->setEagerLoads([]);
            },
            'tax' => function ($query) {
                $query->setEagerLoads([]);
            }
        ])
            ->select('id', 'name', 'sku', 'unit', 'sales_unit_price', 'images', 'tax_id')
            ->where('is_active', 1)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();
    }

    /**
     * update sales order
     *
     * @param array $data
     * @param integer $salesOrderId
     * @return mixed
     */
    public function update($data, $salesOrderId)
    {

        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if ($salesOrder->invoice_status != null || $salesOrder->package_status != null) {
            abort(422, "Sales order can not be updated when there are transactions.");
        }
        if ($salesOrder->dropship_status != null) {
            abort(422, "Dropshipped sales order can not be edited.");
        }
        if ($salesOrder->status == 'onhold') {
            abort(422, "Onhold sales order can not be edited.");
        }
        if ($salesOrder->status == 'void') {
            abort(422, "Void sales order can not be edited.");
        }
        $organizationId = request()->_current_user->current_organization_id;
        if (isset($data['billing_address_id'])) {
            $billingAddress = $this->processContactAddress($data['billing_address_id'])['contactAddress'];
        }
        if (isset($data['shipping_address_id'])) {
            $shippingAddress = $this->processContactAddress($data['shipping_address_id'])['contactAddress'];
        }
        $preProcessedData = $this->preProcessItems($data);
        $salesOrderItems = $preProcessedData['salesOrderItems'];
        $total = $preProcessedData['total'];
        if (empty($data['sales_person_id'])) {
            if ($this->isSalesPerson() == true) {
                $data['sales_person_id'] = request()->_current_user->id;
            }
        }

        if(isset($data['customer_id'])) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }
        DB::beginTransaction();
        $salesOrder = $salesOrder->update([
            'status' => (isset($data['confirmed']) && $data['confirmed']) ? 'confirmed' : $salesOrder->status,
            'customer_id' => isset($data['customer_id']) ? $data['customer_id'] : null,
            'display_name' => isset($data['customer_id']) ? $contact->display_name : null,
            'billing_address_id' => isset($data['billing_address_id']) ? $data['billing_address_id'] : null,
            'shipping_address_id' => isset($data['shipping_address_id']) ? $data['shipping_address_id'] : null,
            'billing_address' => isset($data['billing_address_id']) ? json_encode($billingAddress) : null,
            'shipping_address' => isset($data['shipping_address_id']) ? json_encode($shippingAddress) : null,
            'sales_order_no' => isset($data['sales_order_no']) ? $data['sales_order_no'] : null,
            'order_date' => isset($data['order_date']) ? $data['order_date'] : null,
            'expected_shipment_date' => isset($data['expected_shipment_date']) ? $data['expected_shipment_date'] : null,
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'delivery_method_id' => isset($data['delivery_method_id']) ? $data['delivery_method_id'] : null,
            'customer_note' => isset($data['customer_note']) ? $data['customer_note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'warehouse_id' => isset($data['warehouse_id']) ? $data['warehouse_id'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'adjustment' => isset($data['adjustment']) ? $data['adjustment'] : null,
            'shipping_charge' => isset($data['shipping_charge']) ? $data['shipping_charge'] : null,
            'discount_level' => isset($data['discount_level']) ? $data['discount_level'] : null,
            'total' => $total,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId
        ]);

        $currentSalesOrderItemDetailId = array_unique(array_filter(collect($data['items'])->pluck('salesOrderItemDetailId')->toArray()));
        $previousSalesOrderItemDetailId = SalesOrderItemDetail::where('sales_order_id', $salesOrderId)->pluck('id')->toArray();
        $deleteableIds = array_diff($previousSalesOrderItemDetailId, $currentSalesOrderItemDetailId);
        foreach ($salesOrderItems as $value) {
            if(isset($value['sales_order_item_detail_id']))
            {
                SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])->first()->update([
                    'sales_order_id' => $salesOrderId,
                    'item_id' => $value['item_id'],
                    'item_name' => $value['item_name'],
                    'warehouse_id' => $value['warehouse_id'],
                    'quantity' => $value['quantity'],
                    'invoiced' => 0,
                    'packed' => 0,
                    'shipped' => 0,
                    'delivered' => 0,
                    'discount_item_level' => $value['discount_item_level'],
                    'discount_type' => $value['discount_type'],
                    'rate' => $value['rate'],
                    'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                    'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                    'tax_name' => $value['tax_name'],
                    'tax_rate' => isset($value['tax_rate']) ? $value['tax_rate'] : null,
                    'tax_amount' => isset($value['tax_amount']) ? $value['tax_amount'] : null,
                    'amount' => $value['amount'],
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id,
                    'extra_description' => $value['extra_description'],
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                ]);
                continue;
            }

            SalesOrderItemDetail::create([
                'sales_order_id' => $salesOrderId,
                'item_id' => $value['item_id'],
                'item_name' => $value['item_name'],
                'warehouse_id' => $value['warehouse_id'],
                'quantity' => $value['quantity'],
                'invoiced' => 0,
                'packed' => 0,
                'shipped' => 0,
                'delivered' => 0,
                'discount_item_level' => $value['discount_item_level'],
                'discount_type' => $value['discount_type'],
                'rate' => $value['rate'],
                'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                'tax_name' => $value['tax_name'],
                'tax_rate' => isset($value['tax_rate']) ? $value['tax_rate'] : null,
                'tax_amount' => isset($value['tax_amount']) ? $value['tax_amount'] : null,
                'amount' => $value['amount'],
                'created_by' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'extra_description' => $value['extra_description'],
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
            ]);
        }
        foreach ($deleteableIds as $id) {
            SalesOrderItemDetail::where('id', $id)->first()->delete();
        }

        DB::commit();
        return $salesOrder;
    }

    /**
     * delete sales order
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, "Sales order not found.");
        }
        if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be deleted when they have transactions.");
        }
        if ($salesOrder->status != 'onhold' && $salesOrder->status != 'closed') {
            DB::beginTransaction();
            //$this->handleSaleOrderDeleting($salesOrder);
            SalesOrderItemDetail::where('sales_order_id', $id)->get()->each(function ($salesOredrItem) {
                $salesOredrItem->delete();
            });
           $estimateItems= Estimates::where('sales_orders_id',$id)->first();
           if($estimateItems != null){
               $estimateItems->update([
                'status' => 'sent',
                'sales_orders_id'=>null,
                'convert_status'=>null
            ]);

           }
            SalesOrder::find($salesOrder->id)->delete();

            DB::commit();
        }
        return true;
    }

    public function handleSaleOrderConfirmed(SalesOrder $saleOrder)
    {
        foreach($saleOrder->salesOrderDetails as $detail){
            if($detail->items->inventory_type == 'inventory')
            {
                if (!StockService::doesStockExist($detail->item_id, $detail->warehouse_id)) {
                    StockService::createEmptyStock($detail->item_id, $detail->warehouse_id);
                }
                StockService::updateStockQuantity(
                    $detail->item_id,
                    $detail->warehouse_id,
                    'decrement',
                    'accounting',
                    $detail->quantity
                );
            }
        }
    }

    public function handleSaleOrderDeleting(SalesOrder $saleOrder)
    {
        if($saleOrder->status != 'draft'){
            foreach($saleOrder->salesOrderDetails as $detail){
                if($detail->items->inventory_type == 'inventory')
                {
                    if (!StockService::doesStockExist($detail->item_id, $detail->warehouse_id)) {
                        StockService::createEmptyStock($detail->item_id, $detail->warehouse_id);
                    }
                    StockService::updateStockQuantity(
                        $detail->item_id,
                        $detail->warehouse_id,
                        'increment',
                        'accounting',
                        $detail->quantity
                    );
                }
            }
        }
    }

    /**
     * handle sales orders invoice and shipment status
     *
     * @param integer $id
     * @return mixed
     */
    public function handleSalesOrderPackageInvoiceAndShipmentStatus($id)
    {
        $salesOrderDetail = SalesOrderItemDetail::select(DB::raw('sum(invoiced) invoiced, sum(packed) packed, sum(delivered) delivered, sum(quantity) quantity'))
            ->where('sales_order_id', $id)
            ->first();
        $salesOrder = SalesOrder::where('id', $id)->first();
        if ($salesOrderDetail->packed == 0) {
            $salesOrder->package_status = null;
        }
        if ($salesOrderDetail->invoiced == 0) {
            $salesOrder->invoice_status = null;
        }
        if ($salesOrderDetail->delivered == 0) {
            $salesOrder->shipment_status = null;
        }
        if ($salesOrderDetail->packed < $salesOrderDetail->quantity && $salesOrderDetail->packed > 0) {
            $salesOrder->package_status = 'partially packed';
        }
        if ($salesOrderDetail->packed == $salesOrderDetail->quantity && $salesOrderDetail->packed > 0) {
            $salesOrder->package_status = 'packed';
        }
        if ($salesOrderDetail->invoiced < $salesOrderDetail->quantity && $salesOrderDetail->invoiced > 0) {
            $salesOrder->invoice_status = 'partially invoiced';
        }
        if ($salesOrderDetail->invoiced == $salesOrderDetail->quantity && $salesOrderDetail->invoiced > 0) {
            $salesOrder->invoice_status = 'invoiced';
        }
        if ($salesOrderDetail->delivered < $salesOrderDetail->quantity && $salesOrderDetail->delivered > 0) {
            $salesOrder->shipment_status = 'partially delivered';
        }
        if ($salesOrderDetail->delivered == $salesOrderDetail->quantity && $salesOrderDetail->delivered > 0) {
            $salesOrder->shipment_status = 'delivered';
        }
        $salesOrder->save();
    }

    /**
     * sales order bulk delete
     *
     * @param array $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        $count = 0;
        DB::beginTransaction();
        foreach ($data['ids'] as $id) {
            $salesOrder = SalesOrder::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if (!$salesOrder || $salesOrder->invoice_status || $salesOrder->package_status ||
                $salesOrder->shipment_status || $salesOrder->backorder_status || $salesOrder->dropship_status) {
                continue;
            }
            if ($salesOrder->status != 'onhold' && $salesOrder->status != 'closed') {
                SalesOrderItemDetail::where('sales_order_id', $id)->get()->each(function ($salesOredrItem) {
                    $salesOredrItem->delete();
                });
                // $syncOrder = SyncOrder::where('sales_orders_id',$id)->first();
                // if($syncOrder){
                //     $syncOrder->sales_orders_id = null;
                //     $syncOrder->save();
                // }
                SalesOrder::find($salesOrder->id)->delete();
            }
            $count++;
        }
        DB::commit();
        if($count == 0 ) {
            abort(400, 'Cannot delete Sales Orders that have been converted to invoices or packages.');
        }
        if (count($data['ids']) != $count) {
            return ['message' => 'Successfully deleted your selected Sales Orders that have no invoices and packages whatsoever. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected Sales Orders.'];
    }

    /**
     * salesorder mark as void
     *
     * @param integer $id
     * @return boolean
     */
    public function marAsVoid($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, "Sales order not found.");
        }
        if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as void when they have transactions.");
        }
        if ($salesOrder->status == 'confirmed' && $salesOrder->status != 'onhold' && $salesOrder->status != 'draft' && $salesOrder->status != 'closed') {
            DB::beginTransaction();
            SalesOrder::find($id)->update([
                'status' => 'void'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Sales order can not be mark as void.");
        }
    }

    /**
     * salesorder mark as confirmed
     *
     * @param integer $id
     * @return boolean
     */
    public function markAsConfirmed($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, "Sales order not found.");
        }
        if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as confirmed when they have transactions.");
        }
        if (
            $salesOrder->backorder_status != null
        ) {
            abort(422, "Sale Order with On Hold status can not be marked as confirmed.");
        }
        if (($salesOrder->status == 'draft' || $salesOrder->status == 'void') && $salesOrder->status != 'onhold' && $salesOrder->status != 'closed') {
            DB::beginTransaction();
            SalesOrder::find($id)->update([
                'status' => 'confirmed'
            ]);
            // update woocom stock for SO item from here when SO status is confirmed
            //$this->handleSaleOrderConfirmed($salesOrder);
            DB::commit();

            //for update status data event
//            broadcast(new ModuleDataUpdateEvent('salesorder', request()->get('_current_user')->current_organization_id))->toOthers();

            return true;
        } else {
            abort(422, "Sales order can not be mark as confirmed.");
        }
    }

    /**
     * Sales order bulk marked as confirmed
     *
     * @param $data
     * @return array
     */
    public function bulkMarkAsConfirmed($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $salesOrder = SalesOrder::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if (in_array($salesOrder->status, ['draft', 'void'])) {
                SalesOrder::find($id)->update([
                    'status' => 'confirmed'
                ]);
                $count++;
                // update woocom stock for SO item from here when SO status is confirmed
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'You can only confirm draft or void Sales Orders.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully confirmed all your selected Sales Orders that are either draft or void. Could not confirm the rest'];
        }
        return ['message' => 'Successfully confirmed all of your selected Sales Orders.'];
    }

    /**
     * sales order dropship items
     *
     * @param array $data
     * @return mixed
     */
    public function dropshipItems($data)
    {
        $array = array_values(array_map('intval', (explode(",", $data['ids']))));
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
            ->whereIn('id', $array)
            ->get();
        $groupBySalesOrder = $salesOrders->groupBy('id');
        $contactArray = collect($salesOrders)->pluck('customer_id')->toArray();
        if (count(array_unique($contactArray)) !== 1) {
            abort(422, 'Sorry only sales order of same customer can be bulk dropshipped');
        }
        if (count(array_unique(collect($salesOrders)->pluck('billing_address_id')->toArray())) !== 1) {
            abort(422, 'Sorry only sales order of same billing address can be bulk dropshipped');
        }
        if (count(array_unique(collect($salesOrders)->pluck('shipping_address_id')->toArray())) !== 1) {
            abort(422, 'Sorry only sales order of same shipping address can be bulk dropshipped');
        }
        $salesOrderStatusArray = collect($salesOrders)->pluck('status')->toArray();
        if (in_array("closed", $salesOrderStatusArray) || in_array("void", $salesOrderStatusArray)) {
            abort(422, 'Void and closed sales order can not be dropshipped');
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select('id', 'sales_order_id', 'item_id', 'quantity', 'invoiced', 'packed', 'extra_description', 'sort_order')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('sales_order_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type', 'images']);
                    }
            ])
            ->orderBy('sort_order', 'asc')
            ->get();
        $dropships = BackorderDropship::whereIn('sales_order_id', $array)->get();
        $itemArray = [];
        foreach ($salesOrderItemDetails as $salesDetail) {
            if ($salesDetail->items['inventory_type'] == 'inventory') {
                $flag = 0;
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    if (count($dropships)) {
                        foreach ($dropships as $dropship) {
                            if (($dropship->item_id == $salesDetail->item_id) && ($dropship->sales_order_id == $salesDetail->sales_order_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                    $salesDetail->contact = $groupBySalesOrder[$salesDetail->sales_order_id][0]->contact->display_name;
                    $salesDetail->sales_order_no = $groupBySalesOrder[$salesDetail->sales_order_id][0]->sales_order_no;
                    $itemArray[] = $salesDetail;
                }
            }else{
                $flag = 0;
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    if (count($dropships)) {
                        foreach ($dropships as $dropship) {
                            if (($dropship->item_id == $salesDetail->item_id) && ($dropship->sales_order_id == $salesDetail->sales_order_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                  $salesDetail->contact = $groupBySalesOrder[$salesDetail->sales_order_id][0]->contact->display_name;
                  $salesDetail->sales_order_no = $groupBySalesOrder[$salesDetail->sales_order_id][0]->sales_order_no;
                  $itemArray[] = $salesDetail;
                }
            }
        }
        if (!count($itemArray)) {
            abort(400, 'Sorry no item left for dropshipment.');
        }
        return [
            'sales_order_list' => collect($itemArray)->groupBy('sales_order_no')
        ];
    }

    /**
     * backorer items
     *
     * @param array $data
     * @return mixed
     */
    public function backorderItems($data)
    {
        $array = array_values(array_map('intval', (explode(",", $data['ids']))));
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
            ->whereIn('id', $array)
            ->get();
        $groupBySalesOrder = $salesOrders->groupBy('id');
        $warehouseArray = collect($salesOrders)->pluck('warehouse_id')->toArray();
        if (count(array_unique($warehouseArray)) !== 1) {
            abort(422, 'Sorry only sales order of same warehouse can be bulk backorder');
        }
        $salesOrderStatusArray = collect($salesOrders)->pluck('status')->toArray();
        if (in_array("closed", $salesOrderStatusArray) || in_array("void", $salesOrderStatusArray)) {
            abort(422, 'Void and closed sales order can not be backorder');
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select('id', 'sales_order_id', 'item_id', 'quantity', 'invoiced', 'packed', 'sort_order')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('sales_order_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type']);
                    }
            ])
            ->orderBy('sort_order', 'asc')
            ->get();
        $itemIds = $salesOrderItemDetails->pluck('item_id')->toArray();
        $stocks = Stock::where('organization_id', request()->_current_user->current_organization_id)
            ->where('warehouse_id', array_unique($warehouseArray)[0])
            ->whereIn('item_id', $itemIds)
            ->get();
        $stockGroupByItemId = $stocks->groupBy('item_id');
        $stockPreference = $this->preferenceService->getStockPreference()->preferences;
        $backorders = BackorderDropship::whereIn('sales_order_id', $array)->get();
        $itemArray = [];
        foreach ($salesOrderItemDetails as $salesDetail) {
            if ($salesDetail->items['inventory_type'] == 'inventory') {
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    $flag = 0;
                    if (count($backorders)) {
                        foreach ($backorders as $backorder) {
                            if (($backorder->item_id == $salesDetail->item_id) && ($backorder->sales_order_id == $salesDetail->sales_order_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                    $salesDetail->contact = $groupBySalesOrder[$salesDetail->sales_order_id][0]->contact->display_name;
                    $salesDetail->sales_order_no = $groupBySalesOrder[$salesDetail->sales_order_id][0]->sales_order_no;
                    if ($stockPreference->physical == true) {
                        $salesDetail->stock_in_hand = isset($stockGroupByItemId[$salesDetail->item_id][0]['physical_quantity']) ?
                            $stockGroupByItemId[$salesDetail->item_id][0]['physical_quantity'] : 0;
                    } else {
                        $salesDetail->stock_in_hand = isset($stockGroupByItemId[$salesDetail->item_id][0]['accounting_quantity']) ?
                            $stockGroupByItemId[$salesDetail->item_id][0]['accounting_quantity'] : 0;
                    }
                    $itemArray[] = $salesDetail;
                }
            }
        }
        $filtered = collect($itemArray)->filter(function ($value, $key) {
            return $value->quantity > $value->stock_in_hand;
        });
        $final = $filtered->all();
        if (!count($final)) {
            abort(400, 'Sorry no item left for backorder.');
        }
        return [
            'sales_order_list' => collect($final)->groupBy('sales_order_no'),
            'warehouse_id' => $warehouseArray[0]
        ];

    }

    /**
     * sales person list
     *
     * @return mixed
     */
    public function salesPerson($module = null)
    {
        $users = [];
        $sales_person_roles = Role::where('slug', 'sales_person')->where('organization_id', request()->_current_user->current_organization_id)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->pluck('id')->toArray();
        if ($sales_person_roles) {
            $users = OrganizationUser::whereIn('role_id', $sales_person_roles)
                ->whereJsonContains('organization_user.platform_type', config('app.platformtype_name'))
                ->where('organization_user.status',1)->leftJoin('users', 'organization_user.user_id', '=', 'users.id')
                ->select('organization_user.user_id','organization_user.organization_id','organization_user.role_id',
                    'organization_user.status','users.id as id', 'users.name', 'users.email')->get();
            $userIds = $users->pluck('user_id')->toArray();
            if($module == 'invoice'){
                $salesOrderPreference = $this->preferenceService->getInvoicePreference()->preferences;
            }else{
                $salesOrderPreference = $this->preferenceService->getSalesOrderPreference()->preferences;
            }
            if(isset($salesOrderPreference->show_sales_rep_record) && $salesOrderPreference->show_sales_rep_record == false){
                if (in_array(request()->_current_user->id, $userIds)) {
                    return OrganizationUser::whereIn('role_id', $sales_person_roles)
                        ->whereJsonContains('organization_user.platform_type', config('app.platformtype_name'))
                        ->where('status',1)->leftJoin('users', 'organization_user.user_id', '=', 'users.id')
                        ->select('organization_user.user_id','organization_user.organization_id','organization_user.role_id','organization_user.status','users.id as id', 'users.name', 'users.email')->where('user_id',request()->_current_user->id)->get();
                }
            }

        }
        // get all users other where type is sales but slug is not sales_persons
        $otherRoles = Role::where('type', 'sales')->where('organization_id', request()->_current_user->current_organization_id)
            ->whereNotIn('slug', ['sales_person'])->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->pluck('id')->toArray();
        if($otherRoles){
            $allUsers = OrganizationUser::whereIn('role_id', $otherRoles)
                ->whereJsonContains('organization_user.platform_type', config('app.platformtype_name'))
                ->where('status',1)->leftJoin('users', 'organization_user.user_id', '=', 'users.id')
                ->select('organization_user.user_id','organization_user.organization_id','organization_user.role_id','organization_user.status','users.id as id', 'users.name', 'users.email')->get();
            return count($users) > 0 ? $users->merge($allUsers) : $users = $allUsers;
        }else{
            return $users;
        }
    }

    /**
     * customer list
     *
     * @return mixed
     */
    public function customerList()
    {
        return Contact::where('organization_id', request()->_current_user->current_organization_id)
            ->where('contact_type_id', 2)
            ->where('is_active', 1)
            //->orderBy('display_name')
            //->orderByRaw("CAST(display_name as UNSIGNED) ASC")
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
            ->get();
    }

    /**
     * get sales order clone data
     *
     * @param integer $id
     * @return mixed
     */
    public function clone($id)
    {
        $salesOrder = $this->show($id);
        if (!$salesOrder) {
            abort(422, 'sales order not found');
        }
        $salesOrderCount = SalesOrder::withTrashed()->where('organization_id', request()->get('_current_user')
                ->current_organization_id)->count() + 1;;

        $salesOrderNO = str_pad($salesOrderCount, 6, '0', STR_PAD_LEFT);
        // $finalSaleOrderNo = request()->get('_current_organization_prefix_preference')['salesorder']->soFormat.'-'.$salesOrderNO;
        $salesOrder->sales_order_no = 'SO-' . str_pad($salesOrderCount, 6, '0', STR_PAD_LEFT);
        // $salesOrder->sales_order_no = $finalSaleOrderNo;
        return ([
            'tax_list' => $this->taxService->listByName(),
            'sales_person' => $this->salesPerson(),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'preference_list' => [
                'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => $this->customerList(),
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
            'item_list' => Item::with(['stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
            }])
                ->select('id', 'name', 'sku', 'sales_unit_price', 'unit', 'images', 'inventory_type', 'upc', 'mpn', 'ean', 'isbn')
                ->where('is_active', 1)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                //->orderBy('name', 'asc')
                ->orderByRaw("CAST(name AS UNSIGNED), name asc")
                ->get(),
            'sales_order' => $salesOrder,
        ]);
    }

    /**
     * PDF generate
     *
     * @param integer $salesOrderId
     * @return mixed
     */
    public function pdf($salesOrderId)
    {
        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'salesOrderDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$salesOrder) {
            abort(422, 'Sales Order ID not found');
        };

        $discount = 0;
        foreach ($salesOrder->salesOrderDetails as $detail){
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
        $salesOrder->discount =  $discount;
        $salesOrder['sales_person'] = OrganizationUser::where('user_id', $salesOrder->sales_person_id)->with('users')->get();
        return \PDF::loadView('new-pdf.sales-order-pdf', [
            'salesOrder' => $salesOrder->toArray(),
        ])->download($salesOrder['sales_order_no']);
    }
    /**
     * PDF generate and store
     *
     * @param integer $salesOrderId
     * @return mixed
     */
    public function pdfMobile($salesOrderId)
    {
//        run php artisan storage:link (edited)
        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'salesOrderDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$salesOrder) {
            abort(422, 'Sales Order ID not found');
        };

        $discount = 0;
        foreach ($salesOrder->salesOrderDetails as $detail){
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
        $salesOrder->discount =  $discount;
        $salesOrder['sales_person'] = OrganizationUser::where('user_id', $salesOrder->sales_person_id)->with('users')->get();

        $pdf = \PDF::loadView('new-pdf.sales-order-pdf', [
            'salesOrder' => $salesOrder->toArray(),
        ]);
        $img_name = imagickConversion($pdf,$salesOrder['sales_order_no']);
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     *
     * @param integer $salesOrderId
     * @return mixed
     */
    public function pdfMobileDelete($salesOrderId, $folderdate)
    {
        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'salesOrderDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$salesOrder) {
            abort(422, 'Sales Order ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName =$salesOrder['sales_order_no'].'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * print generate
     *
     * @param integer $salesOrderId
     * @return mixed
     */
    public function print($salesOrderId)
    {
        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'salesOrderDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$salesOrder) {
            abort(422, 'Sales Order ID not found');
        };

        $discount = 0;
        foreach ($salesOrder->salesOrderDetails as $detail){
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
        $salesOrder->discount =  $discount;
        return [
            'body' => view('pdf.sales-order-pdf')
                ->with(['salesOrder' => $salesOrder->toArray()])->render()
        ];
    }

    /**
     * Ready mail
     *
     * @param integer $salesOrderId
     * @return array
     * @throws \Throwable
     */
    public function readyMail($salesOrderId)
    {
        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->with([
                'contact' => function ($query) {
                    $query->select('id', 'display_name', 'contact_type_id', 'email', 'currency_id')
                        ->setEagerLoads([
                            'currency' => function ($query) {
                                $query->select('id', 'symbol');
                            }
                        ]);
                },
                'organization' => function ($query) {
                    $query->select('id', 'name', 'base_currency_id')
                        ->setEagerLoads([
                            'getCurrency' => function ($query) {
                                $query->select('id', 'symbol');
                            }
                        ]);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$salesOrder) {
            abort(422, 'Sales Order ID not found');
        };

        $salesOrder->contact->currency = $salesOrder->contact->currency_id > 0 ?
            $salesOrder->contact->currency->symbol : $salesOrder->organization->getCurrency->symbol;

        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->where('email','!=','')
            ->whereNotNull('email')->where('email','!=','')->where('contact_id', $salesOrder->contact->id)->get();
        if($salesOrder->contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$salesOrder->contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        return [
            'email' => $salesOrder->contact->email,
            'subject' => 'Sales Order ' . $salesOrder->sales_order_no . ' from ' . $salesOrder->organization->name,
            'body' => view('emails.salesOrderEmailTemplate')
                ->with(['salesOrder' => $salesOrder])->render(),
            'defaultFileName' => 'Sales Order - ' . $salesOrder->sales_order_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $salesOrderId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($salesOrderId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $salesOrder = SalesOrder::where('id', $salesOrderId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if ($salesOrder->status == 'draft') {
            $salesOrder->status = 'confirmed';
            $salesOrder->save();
        }
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus){
            $pdfFile = $this->pdf($salesOrderId);
            $pdfFileName = 'Sales Order - ' . $salesOrder->sales_order_no;
        }

        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();

        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;

        foreach ($allEmails as $email){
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
                    false,
                    $replyTo,
                    $from
                ));
            }
        }
    }

    /**
     * sales order invoice list
     *
     * @param integer $id
     * @return array
     */
    public function salesOrderInvoiceList($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, 'Sales order not found');
        }
        $salesOrderInvoiceIds = InvoiceItemDetail::where('sales_order_id', $id)->get()->pluck('invoice_id')->toArray();
        $invoices =  Invoice::whereIn('id', $salesOrderInvoiceIds)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
                },
                'currency'
            ])
            ->orderBy('created_at', 'DESC')
            ->get();

        if($invoices) {
            foreach($invoices as $inv){
                if($inv->display_name){$customer_name = $inv->display_name;}else{$customer_name = $inv->customer->display_name;};
                $inv->customer_name = $customer_name;
                $inv->currency_symbol = $inv->currency->symbol;
            }
        }
        return $invoices;
    }

    /**
     * sales order package list
     *
     * @param integer $id
     * @return array
     */
    public function salesOrderPackageList($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, 'sales order not found');
        }
        $customer = Contact::where(['id' => $salesOrder->customer_id,'organization_id' => request()->_current_user->current_organization_id])->first();
        $packageList = Package::where('organization_id', request()->_current_user->current_organization_id)
            ->where('sales_order_id', $id)
            ->get();
        if($packageList) {
            foreach($packageList as $pkg) {
                $pkg->customer_name = $customer->display_name;
            }
        }
        $hideCreateButton = false;
        $salesOrderItemDetails = SalesOrderItemDetail::
        select(
            DB::raw('(sales_order_item_details.quantity - sales_order_item_details.packed) AS remaining_quantity'),
            'quantity',
            'warehouse_id',
            'packed',
            'item_id',
            'dropshipped',
            'backordered',
            'id'
        )
            ->where('sales_order_id', $id)
            ->where('dropshipped', 0)
            ->whereRaw('quantity > packed ')
            ->get();

        if(count($salesOrderItemDetails) === 0){
            $hideCreateButton = true;
        }
        return ['list' => $packageList, 'hide_button' => $hideCreateButton];
    }

    /**
     * sales order package list
     *
     * @param integer $id
     * @return array
     */
    public function salesOrderSalesReturnList($id)
    {
        $salesReturn = SaleReturn::where('sale_order_id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('deleted_at', NULL)
            ->with("salesOrder")
            //->with("salesReturnDetails")
            //->with("returnReceives")
            ->get();
        if (!$salesReturn) {
            abort(422, 'Sales Return not found');
        }
        if (count($salesReturn) == 0) {
            //abort(422, 'Sales Return not found');
            return [];
        }
        $customer = Contact::where(['id' => $salesReturn[0]->salesOrder->customer_id,'organization_id' => request()->_current_user->current_organization_id])->first();
        foreach($salesReturn as $saleRet) {
            $saleRet->customer_name = $customer->display_name;
            $salesOrder = $saleRet->salesOrder;
            foreach ($salesOrder->salesOrderDetails as $key => $detail) {
                if ($detail->shipped > 0) {
                    if($detail->warehouse_id == null){
                      $detail->warehouse_id = $salesOrder->warehouse_id;
                    }
                    $sale_return = SalesReturnDetails::getSaleReturn(request()->get('_current_user')->current_organization_id, $salesOrder->id, $detail->item_id, $detail->warehouse_id, null);
                    $returnAddedQuantity = 0;
                    $remainingQuantity = 0;
                    if ($sale_return) {
                        $all_sale_returns = SalesReturnDetails::getAllSaleReturns(request()->get('_current_user')->current_organization_id, $salesOrder->id, $detail->item_id, $detail->warehouse_id, null);
                        foreach ($all_sale_returns as $ret) {
                            $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                        }
                    }
                    $remainingQuantity = $detail->shipped - $returnAddedQuantity;

                    $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                    $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                } else {
                    $salesOrder->salesOrderDetails->forget($key);
                }
            }

            $maxKey = 0;
            foreach($salesOrder->salesOrderDetails as $key=>$det){
              if($key > $maxKey){
                $maxKey = $key;
              }
            }
            $forChange = array();
            for ($i = 0; $i <= $maxKey; $i++) {
                if (isset($salesOrder->salesOrderDetails[$i])) {
                    $forChange[] = $salesOrder->salesOrderDetails[$i];
                } else {
                    continue;
                }
            }
            $final = array_values($forChange);
            $salesOrder->sales_order_details = $final;
            $saleRet->sales_order = $salesOrder;
        }

        foreach($salesReturn as $saleR) {
            $remaining = 0;
            foreach($saleR->sales_order->sales_order_details as $det){
                if($det->shipped > 0){
                    $remaining = $remaining + $det->return_quantity_remaining;
                }
            }
            $saleR->setAttribute("quantity_remaining", $remaining);
        }

        return $salesReturn;
    }

    /**
     * sales order item previous sold price
     *
     * @param integer $id
     * @return object
     */
    public function previousSoldPrice($customerId, $itemId, $objectType = null, $objectId = null)
    {
        $salesPerson = CheckUserRole(request()->_current_user);
        if($objectType != null){
            if($objectType == 'saleOrder'){
                $invoice = Invoice::select('invoice_item_details.rate')
                    ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                    ->where('invoice_item_details.item_id', $itemId)
                    ->where('invoice_item_details.rate', '>', 0)
                    ->whereNotIn('invoices.status', ['draft','void'])
                    ->where('invoices.customer_id', $customerId)
                    ->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.sales_order_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.sales_order_id');
                    }
                    );
                if($salesPerson){
                    $invoice = $invoice->where('invoices.sales_person_id', request()->_current_user->id);
                }
                $invoice = $invoice->orderBy('invoices.created_at', 'desc')
                    ->orderBy('invoice_item_details.rate', 'desc')
                    ->first();
                if($invoice) {
                    return $invoice->rate;
                }
                else {
                    return 0;
                }
            }
            else if($objectType == 'invoice'){
                $invoice = Invoice::select('invoice_item_details.rate')
                    ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                    ->where('invoice_item_details.item_id', $itemId)
                    ->where('invoice_item_details.rate', '>', 0)
                    ->whereNotIn('invoices.status', ['draft','void'])
                    ->where('invoices.customer_id', $customerId)
                    ->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.invoice_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.invoice_id');
                    }
                    );
                if($salesPerson){
                    $invoice = $invoice->where('sales_person_id', request()->_current_user->id);
                }
                $invoice = $invoice->orderBy('invoices.created_at', 'desc')
                    ->orderBy('invoice_item_details.rate', 'desc')
                    ->first();
                if($invoice) {
                    return $invoice->rate;
                }
                else {
                    return 0;
                }
            }
        }
        $invoice = Invoice::select('invoice_item_details.rate')
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->where('invoice_item_details.item_id', $itemId)
            ->where('invoice_item_details.rate', '>', 0)
            ->whereNotIn('invoices.status', ['draft','void'])
            ->where('invoices.customer_id', $customerId);
        if($salesPerson){
            $invoice = $invoice->where('invoices.sales_person_id', request()->_current_user->id);
        }
        $invoice = $invoice->orderBy('invoices.created_at', 'desc')
            ->orderBy('invoice_item_details.rate', 'desc')
            ->first();
        if($invoice) {
            return $invoice->rate;
        }
        else {
            return 0;
        }
    }

    /**
     * sales order item previous sold price Post
     *
     * @param integer $id
     * @return object
     */
    public function previousSoldPricePost($customerId, $itemId, $objectType = null, $objectId = null)
    {
        $salesPerson = CheckUserRole(request()->_current_user);
        if($objectType != null){
            if($objectType == 'saleOrder'){
                $invoice = Invoice::select('invoice_item_details.item_id', 'invoice_item_details.rate','invoice_item_details.created_at')
                    ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                    ->whereIn('invoice_item_details.item_id', $itemId)
                    ->where('invoice_item_details.rate', '>', 0)
                    ->whereNotIn('invoices.status', ['draft','void'])
                    ->where('invoices.customer_id', $customerId)
                    ->where("invoice_item_details.created_at", "=" ,
                        DB::raw("(SELECT MAX(created_at) FROM invoice_item_details p2 WHERE p2.item_id = invoice_item_details.item_id
                        and rate > 0 and organization_id = invoice_item_details.organization_id AND invoice_id IN (SELECT id FROM invoices
                        WHERE customer_id = ".$customerId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
                    /*->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.sales_order_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.sales_order_id');
                    }
                    )*/
                    ->groupBy('invoice_item_details.item_id');

                if($salesPerson){
                    $invoice = $invoice->where('invoices.sales_person_id', request()->_current_user->id);
                }
                $invoice = $invoice->orderBy('invoices.created_at', 'desc')
                    ->orderBy('invoice_item_details.rate', 'desc')
                    ->get();

                if($invoice) {
                    return $invoice;
                }
                else {
                    return 0;
                }
            }
            else if($objectType == 'invoice'){
                $invoice = Invoice::select('invoice_item_details.item_id', 'invoice_item_details.rate', 'invoice_item_details.created_at')
                    ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                    ->whereIn('invoice_item_details.item_id', $itemId)
                    ->where('invoice_item_details.rate', '>', 0)
                    ->whereNotIn('invoices.status', ['draft','void'])
                    ->where('invoices.customer_id', $customerId)
                    ->where("invoice_item_details.created_at", "=" ,
                        DB::raw("(SELECT MAX(created_at) FROM invoice_item_details p2 WHERE p2.item_id = invoice_item_details.item_id
                        and rate > 0 and organization_id = invoice_item_details.organization_id AND invoice_id IN (SELECT id FROM invoices
                        WHERE customer_id = ".$customerId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
                    /*->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.invoice_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.invoice_id');
                    }
                    )*/
                    ->groupBy('invoice_item_details.item_id');
                if($salesPerson){
                    $invoice = $invoice->where('sales_person_id', request()->_current_user->id);
                }
                $invoice = $invoice->orderBy('invoices.created_at', 'desc')
                    ->orderBy('invoice_item_details.rate', 'desc')
                    ->get();
                if($invoice) {
                    return $invoice;
                }
                else {
                    return 0;
                }
            }
        }
        $invoice = Invoice::select('invoice_item_details.item_id', 'invoice_item_details.rate', 'invoice_item_details.created_at')
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->whereIn('invoice_item_details.item_id', $itemId)
            ->where('invoice_item_details.rate', '>', 0)
            ->whereNotIn('invoices.status', ['draft','void'])
            ->where('invoices.customer_id', $customerId)
            ->where("invoice_item_details.created_at", "=" ,
                DB::raw("(SELECT MAX(created_at) FROM invoice_item_details p2 WHERE p2.item_id = invoice_item_details.item_id
                        and rate > 0 and organization_id = invoice_item_details.organization_id AND invoice_id IN (SELECT id FROM invoices
                        WHERE customer_id = ".$customerId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
            ->groupBy('invoice_item_details.item_id');
        if($salesPerson){
            $invoice = $invoice->where('invoices.sales_person_id', request()->_current_user->id);
        }
        $invoice = $invoice->orderBy('invoices.created_at', 'desc')
            ->orderBy('invoice_item_details.rate', 'desc')
            ->get();
        if($invoice) {
            return $invoice;
        }
        else {
            return 0;
        }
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
}
