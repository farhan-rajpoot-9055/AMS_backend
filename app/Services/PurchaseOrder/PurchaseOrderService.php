<?php

namespace App\Services\PurchaseOrder;

use App\Mail\MailWithPdfAndFiles;
use App\Services\NumberPreferenceService;
use App\Services\TableSetting\TableSettingService;
use App\Services\Tax\TaxService;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
use Illuminate\Support\Facades\File;
use App\Models\Account\AccountGroup;
use App\Models\ActivityLog;
use App\Models\BackorderDropship;
use App\Models\Bill\Bill;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Contact\ContactPerson;
use App\Models\Item\Item;
use App\Models\Organization\Organization;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Receive\Receive;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Services\Ecom\EcomService;
use App\Services\Ecom\WoocomService;
use App\Services\EmailCheckService;
use App\Services\OrganizationService;
use App\Services\PreferenceService;
use App\Services\SalesOrder\SalesOrderService;
use Illuminate\Support\Facades\Auth;
use App\Traits\TaxCalculations;
use App\Models\TaxGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use phpDocumentor\Reflection\Types\Null_;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class PurchaseOrderService
{
    /**
     * @var PurchaseOrder
     */
    use TaxCalculations;
    private $purchaseOrder;
    private $activityLogService;
    private $checkEmailService;
    private $woocomService;
    private $ecomService;

    use SearchContactTrait;
    use SearchItemsTrait;

    /**
     * PurchaseOrderService constructor.
     */
    public function __construct()
    {
        $this->taxService = new TaxService();
        $this->purchaseOrder = new PurchaseOrder();
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
        // $this->woocomService = new WoocomService();
        // $this->ecomService = new EcomService();
    }

    /**
     * Logs the activity of purchase order
     *
     * @param PurchaseOrder $purchaseOrder
     * @param $type
     * @param $description
     */
    public function logActivity(PurchaseOrder $purchaseOrder, $type, $description)
    {
        $title = 'Purchase Order  ' . $type;
        $subject_id = $purchaseOrder->id;
        $subject = 'purchase_order';
        $model_name = "PurchaseOrder";
        $model_key = $purchaseOrder->vendor_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * Returns the purchase order list
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param bool $view
     * @param int $page
     * @param bool $filter
     * @param string $search
     * @param string $start
     * @param string $end
     * @param string $contactId
     * @param string $resolution
     *
     * @return PurchaseOrder[]|\Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $view = false, $page=1, $filter = false, $search = null, $start = null, $end = null, $contactId=null, $resolution)
    {
        //$timeZoneOffset  = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
//        for books only
//        $purchaseOrderPreference = request()->get('_current_organization_preference')['purchase_order'];
        $purchaseOrderPreference = with(new PreferenceService())->getPurchaseOrderPreference()->preferences;
        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;
        $moduleName = 'purchase-order';
        $tableSetting = with(new TableSettingService())->list('purchase-order', $resolution);
        // check Modules permissions
        $CheckModulesPermission = CheckModulesPermission( $userId , $org_id , $moduleName);
        if(isset($sortBy) && $sortBy == "order_date"){
            $sortBy = "created_at";
        }
        $purchaseOrder = PurchaseOrder::select('purchase_orders.*', 'contacts.display_name')
            ->with([
            'purchaseOrderCreatedBy' => function ($query) {
                $query->select(['id', 'name']);
            },
            'vendor' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'warehouse' => function ($query) {
                $query->select(['id', 'name']);
            },
            'currency'
        ])
            ->leftJoin('contacts', 'purchase_orders.vendor_id', '=', 'contacts.id')
            ->where('purchase_orders.deleted_at', null)
            ->where('contacts.deleted_at', null)
            ->where('purchase_orders.organization_id', request()->get('_current_user')->current_organization_id);

            
            if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){ //books 
                $purchaseOrder = $purchaseOrder->WhereJsonContains('purchase_orders.platform_type',config('app.platformtype_name')); //books 
               
            }
            elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
                $purchaseOrder = $purchaseOrder->where(function($query){
                    $query->WhereJsonContains('purchase_orders.platform_type',config('app.ims')) // ims 
                        ->orWhereJsonContains('purchase_orders.platform_type',config('app.platformtype_name')); //books 
                });
               
            }
        switch ($filter) {
            case 'backorder':
            case 'dropship':
                $purchaseOrder->where('type', $filter);
                break;
            case 'not fully received':
                $purchaseOrder->where(function ($query) {
                    $query->whereNull('type');
                    $query->orWhere('type', 'backorder');
                })
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->whereRaw("IFNULL(receive_status, '') <> 'received'");
                if($start && $end){
                    $purchaseOrder->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)));
                }
                break;
            case 'issued':
                if($start && $end){
                    $purchaseOrder->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)));
                }
                $purchaseOrder->where('purchase_orders.status', 'issued');
                if ($purchaseOrderPreference->bill && $purchaseOrderPreference->receive) {
                    $purchaseOrder->where(function ($query) {
                        $query->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                        $query->orWhereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                    });
                }
                if ($purchaseOrderPreference->bill && !$purchaseOrderPreference->receive) {
                    $purchaseOrder->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                }
                if ($purchaseOrderPreference->receive && !$purchaseOrderPreference->bill) {
                    $purchaseOrder->whereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                }
                break;
            case 'partially received':
                $purchaseOrder->where('receive_status', 'partially received');
                break;
            case 'received':
                $purchaseOrder->where('receive_status', 'received');
                break;
            case 'closed':
                if ($purchaseOrderPreference->bill) {
                    $purchaseOrder->where('bill_status', 'billed');
                }
                if ($purchaseOrderPreference->receive) {
                    $purchaseOrder->where(function ($query) {
                        $query->where('receive_status', 'received');
                        $query->orWhereRaw("IFNULL(purchase_orders.type, '') = 'dropship'");
                    });
                }
                break;
            // case 'ims':
            //     $purchaseOrder->whereJsonContains('purchase_orders.platform_type', 'ims');
            //     break;
            // case 'books':
            //     $purchaseOrder->whereJsonContains('purchase_orders.platform_type', 'books');
            //     break;
            case 'all':
                break;
            default:
                if ($filter) {
                    $purchaseOrder->where('status', $filter);
                }
        }

        if ($search) {
            $purchaseOrder->whereIn('purchase_orders.id', PurchaseOrder::searchIds($search));
        }

        if($contactId){
            $purchaseOrder->where('vendor_id', $contactId);
        }

        if ($search) {
            $purchaseOrder->orderByRaw('CASE
                  WHEN purchase_orders.purchase_order_no LIKE "'.$search.'%" THEN 1
                  WHEN purchase_orders.purchase_order_no LIKE "%'.$search.'%" THEN 2
                  WHEN contacts.display_name LIKE "'.$search.'%" THEN 3
                  WHEN contacts.display_name LIKE "%'.$search.'%" THEN 4
                  ELSE 5
                  END');
        }
        //dd($purchaseOrder->toSql());
        if ($sortBy != 'display_name' && $sortBy !== 'status') {
            $purchaseOrder->orderBy($sortBy, $orderBy);
//            return ($view) ? $purchaseOrder->paginate($view) : $purchaseOrder->get();
            return ['purchaseOrders' => ($view) ? $purchaseOrder->paginate($view) : $purchaseOrder->get(), 'table_setting' => $tableSetting];
        }

        if ($view) {
            if($sortBy == 'display_name'){
                $purchaseOrder = $purchaseOrder->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ".$orderBy.", contacts.display_name ".$orderBy);
                $purchaseOrder = $purchaseOrder->paginate($view);
//                return $purchaseOrder;
                return ['purchaseOrders' => $purchaseOrder, 'table_setting' => $tableSetting];
            }
            else{
                $purchaseOrder = $purchaseOrder->get();
                $data = $purchaseOrder->toArray();
                $keys = array_column($data, 'status');
                ($orderBy == 'desc') ?
                    array_multisort($keys, SORT_DESC, $data) :
                    array_multisort($keys, SORT_ASC, $data);
//                return GetCustomPagination($data,$page,$view);
                return ['purchaseOrders' => GetCustomPagination($data,$page,$view), 'table_setting' => $tableSetting];
            }
        }
        return $orderBy == 'desc' ?
            array_values($purchaseOrder->get()->sortByDesc('vendor.display_name')->toArray()) :
            array_values($purchaseOrder->get()->sortBy('vendor.display_name')->toArray());
    }

    /**
     * Returns the purchase order details
     *
     * @param $id
     * @return mixed
     */
    public function show($id)
    {
        $purchaseOrder = PurchaseOrder::where('id', $id)
            ->with([
                'purchaseOrderCreatedBy',
                'vendor',
                'purchaseOrderItemDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->setEagerLoads([
                                'stocks' => function ($query) {
                                    $query->setEagerLoads([]);
                                    $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
                                }
                            ]);
                        },
                        'account' => function ($query) {
                            $query->setEagerLoads([]);
                        },
                        'tax' => function ($query) {
                            $query->setEagerLoads([]);
                        }
                    ]);
                },
                'warehouse',
                'currency'
            ])
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        $dropShipSalesOrderNo = [];
        $customerInfo = [];
        if($purchaseOrder->type == 'dropship'){
            $dropShipSalesOrders = BackorderDropship::where('purchase_order_id', $purchaseOrder->id)->with('salesOrder')
                ->where('organization_id', request()->get('_current_user')->current_organization_id)->get();
            foreach ($dropShipSalesOrders as $key=>$dropShipSalesOrder){
                $key = array_search($dropShipSalesOrder->salesOrder->id, array_column($dropShipSalesOrderNo, 'id'));
                if(false === $key){
                    $dropShipSalesOrderNo[] = [
                        'id' => $dropShipSalesOrder->salesOrder->id,
                        'sales_order_no' => $dropShipSalesOrder->salesOrder->sales_order_no,
                    ];
                    //dd($dropShipSalesOrder->salesOrder->contact);
                    $customerInfo[] = $dropShipSalesOrder->salesOrder->contact;
                }
            }
        }
        $purchaseOrder->customerInfo = $customerInfo;
        $purchaseOrder->dropShipSalesOrderNo = $dropShipSalesOrderNo;
        $purchaseOrder->billing_address = json_decode($purchaseOrder->billing_address);
        $purchaseOrder->shipping_address = ($purchaseOrder->shipping_address) ? json_decode($purchaseOrder->shipping_address) : null;
        $purchaseOrder->current_bill_status = PurchaseOrder::getCurrentBillStatus($id);
        if($purchaseOrder->receive_status == 'partially received'){
            $purchaseOrder->bill_tab_description = $this->checkPORecivesStatus($purchaseOrder, request()->get('_current_user')->current_organization_id);
        }else if($purchaseOrder->receive_status == 'received' && $purchaseOrder->bill_status != 'billed'){
            $purchaseOrder->bill_tab_description = "For already received items, please go to the 'Receives' tab and convert each receive into a bill";
        }else{
            $purchaseOrder->bill_tab_description = "No bills created yet";
        }
        return $purchaseOrder;
    }

    private function checkPORecivesStatus($po,$orgId){
        $receives = Receive::where(['purchase_order_id'=>$po->id, 'organization_id'=>$orgId])->get();
        $receiveBillsFound = true;
        foreach ($receives as $recive){
            if(!$recive->is_bill){
                $receiveBillsFound = false;
                break;
            }
        }
        if($receiveBillsFound){
            return "No bills created yet";
        }
        else{
            return "For already received items, please go to the 'Receives' tab and convert each receive into a bill";
        }
    }

    /**
     * Returns the purchase order form data
     *
     * @return array
     */
    private function getPurchaseOrderFormData()
    {
        $data = [];
        $data['vendor_list'] = [];
        /*$data['vendor_list'] =  Contact::select('id', 'display_name', 'contact_type_id')
            ->where('contact_type_id', 1)
            ->where('is_active', 1)
            ->where('organization_id', request()->_current_user->current_organization_id)
            //->orderBy('display_name', 'asc')
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
            ->get();*/

//        $data['tax_list'] = Tax::select(DB::raw('(name) AS label'),'id', 'name', 'rate')
//            ->where('organization_id', request()->get('_current_user')->current_organization_id)->orWhere('organization_id',null)->orWhere('organization_id',0)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get();
        $data['tax_list'] = $this->taxService->listByName();
        $data['warehouse_list'] = Warehouse::select(DB::raw('(name) AS label'),'id', 'name', 'is_active')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get();
        $data['item_list'] = [];
        /*$data['item_list'] = Item::with([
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
            ->select('id', 'name', 'sku', 'unit', 'purchase_unit_price', 'images', 'purchase_account_id', 'tax_id', 'upc', 'mpn', 'ean', 'isbn')
            ->where('is_active', 1)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();*/

        $data['purchase_account_group'] = AccountGroup::select(DB::raw('(name) AS label'),'id', 'name')
            ->where('type', 'purchase')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['accounts' => function ($query) {
                $query->select([DB::raw('(title) AS label'),'id', 'account_group_id', 'title'])->orderBy('title', 'asc');
            }])
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();

       $data['stock_preference'] = with(new PreferenceService())->getStockPreference();
       $data['purchase_order_preference'] = with(new PreferenceService())->getPurchaseOrderPreference();

        $baseCurrency = with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id);

        $data['base_currency'] = [
            'id' => $baseCurrency->id,
            'name' => $baseCurrency->name,
            'currency_code' => $baseCurrency->currency_code,
            'symbol' => $baseCurrency->symbol
        ];

        return $data;
    }

    /**
     * Returns the purchase order no for next purchase order
     *
     * @return string
     */
    private function getNextPurchaseOrderNo()
    {
        $nextPurchaseOrderNo = PurchaseOrder::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;

        /*if(count($nextPurchaseOrderNo) > 0) {
          $nextPurchaseOrderNo = (int) str_replace('PO-', '', $nextPurchaseOrderNo[count($nextPurchaseOrderNo)-1]->purchase_order_no) + 1;
        }else{
          $nextPurchaseOrderNo = 1;
        }*/
        $nextPurchaseOrderNo = str_pad($nextPurchaseOrderNo, 6, '0', STR_PAD_LEFT);
//        $finalPurchaseOrderNo = request()->get('_current_organization_prefix_preference')['purchaseorder']->poFormat.'-'.$nextPurchaseOrderNo;
        $finalPurchaseOrderNo = with(new NumberPreferenceService())->getPurchaseOrderPreference()->preferences->poFormat.'-'.$nextPurchaseOrderNo;
        //return 'PO-' . $nextPurchaseOrderNo;
        return $finalPurchaseOrderNo;
    }

    /**
     * Returns the necessary data for purchase order creation
     *
     * @param $requestData
     * @return array
     */
    public function getCreateData($requestData)
    {
         $data['shipping_address'] = null;
        $data = $this->getPurchaseOrderFormData();
        $data['purchase_order_no'] = $this->getNextPurchaseOrderNo();
        $data['vendor_list'] = (isset($requestData['contactId']) && $requestData['contactId']) ?
            $this->getDropDownContacts(null,null,null,null,$requestData['contactId']): [] ;
          if(isset($requestData['saleOrderId']) && $requestData['saleOrderId']){
              $sale_order = SalesOrder::where('id',$requestData['saleOrderId'])->first();
              $data['shipping_address'] = json_decode($sale_order->shipping_address);
              $itemIds =  SalesOrderItemDetail::where('sales_order_id',$requestData['saleOrderId'])->get()->pluck('item_id')->toArray();
              $data['item_list'] = Item::with([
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
                  ->select('id', 'name', 'sku', 'unit', 'purchase_unit_price', 'images', 'purchase_account_id', 'tax_id', 'upc', 'mpn', 'ean', 'isbn')
                  ->where('is_active', 1)
                  ->where('organization_id', request()->get('_current_user')->current_organization_id)
                  ->whereIn('id',$itemIds)
                  //->orderBy('name', 'asc')
                  ->orderByRaw("CAST(name AS UNSIGNED), name asc")
                  ->get();
          }
        return $data;
    }

    /**
     * Returns the necessary data for purchase order clone
     *
     * @param $id
     * @return array
     */
    public function getCloneData($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(422, 'Purchase order not found.');
        }

        $data = $this->getPurchaseOrderFormData();

        $data['new_purchase_order_no'] = $this->getNextPurchaseOrderNo();
        $data['purchase_order_details'] = $this->show($id);
        $data['purchase_order_preference'] = with(new PreferenceService())->getPurchaseOrderPreference();
        return $data;
    }

    /**
     * Returns the necessary data for purchase order edit
     *
     * @param $id
     * @return array
     */
    public function getEditData($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$this->purchaseOrder) {
            abort(422, 'Purchase order not found.');
        }

        if ($this->purchaseOrder->status == 'cancelled') {
            abort(422, 'Sorry you can not edit a purchase order which is cancelled.');
        }

        if ($this->purchaseOrder->bill_status || $this->purchaseOrder->receive_status) {
            abort(422, 'Sorry you can not edit a purchase order which is in progress.');
        }

        $data = $this->getPurchaseOrderFormData();
        $data['vendor_list'] = Contact::select('id', 'display_name', 'contact_type_id')
            ->where('contact_type_id', 1)
            ->where('is_active', 1)
            ->where('id',$this->purchaseOrder->vendor_id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            //->orderBy('display_name', 'asc')
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
            ->get();

        $data['purchase_order_details'] = $this->show($id);
       $data['purchase_order_preference'] = with(new PreferenceService())->getPurchaseOrderPreference();

        return $data;
    }

    /**
     * Pre processes the purchase order items and calculates total for purchase order
     *
     * @param $data
     * @return array
     */
    private function preProcessFormData($data)
    {
        $itemUniqueIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $itemListGroupedByItemId = Item::whereIn('id', $itemUniqueIds)->get()->groupBy('id')->toArray();
        $itemUniqueTaxIds = array_unique(array_filter(collect($data['items'])->pluck('tax_id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $taxGroupListGroupedByTaxId = TaxGroup::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();

        $purchaseOrderItems = [];
        $purchaseOrderSubtotal = 0;
        $purchaseOrderSubtotalWithTax = 0;

        foreach ($data['items'] as $purchaseOrderItem) {
            $temp = [];
            $temp['id'] = $purchaseOrderItem['id'];
            $temp['purchase_order_item_detail_id'] = isset($purchaseOrderItem['purchase_order_item_detail_id']) ?
                $purchaseOrderItem['purchase_order_item_detail_id'] : null;
            $temp['name'] = $itemListGroupedByItemId[$purchaseOrderItem['id']][0]['name'];
            $temp['account_id'] = $purchaseOrderItem['account_id'];
            $temp['quantity'] = $purchaseOrderItem['quantity'];
            $temp['rate'] = $purchaseOrderItem['rate'];
            $temp['extra_description'] = isset($purchaseOrderItem['extra_description']) ? $purchaseOrderItem['extra_description'] : null;
            $temp['sort_order'] = isset($purchaseOrderItem['sort_order']) ? $purchaseOrderItem['sort_order'] : 0;
            $temp['tax_type'] = isset($purchaseOrderItem['tax_type']) ? $purchaseOrderItem['tax_type'] : null;
           
            if(isset($purchaseOrderItem['tax_type']) && $purchaseOrderItem['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($purchaseOrderItem['tax_id'] , $purchaseOrderItem['quantity'] , $purchaseOrderItem['rate']);
                $temp['tax_id'] = isset($purchaseOrderItem['tax_id']) ? $purchaseOrderItem['tax_id'] : null;
                $temp['tax_name'] = isset($purchaseOrderItem['tax_id']) ? $taxGroupListGroupedByTaxId[$purchaseOrderItem['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['tax_amount'] = isset($taxGroup['total']) ? $taxGroup['total'] :null;
            //  $temp['tax_amount'] = isset($purchaseOrderItem['tax_id']) ? ($purchaseOrderItem['rate'] * $purchaseOrderItem['quantity'] * $temp['tax_rate']) / 100 : null;
            }else{
                $temp['tax_id'] = isset($purchaseOrderItem['tax_id']) ? $purchaseOrderItem['tax_id'] : null;
                $temp['tax_name'] = isset($purchaseOrderItem['tax_id']) ? $taxListGroupedByTaxId[$purchaseOrderItem['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($purchaseOrderItem['tax_id']) ? $taxListGroupedByTaxId[$purchaseOrderItem['tax_id']][0]['rate'] : null;
                $temp['tax_amount'] = isset($purchaseOrderItem['tax_id']) ? ($purchaseOrderItem['rate'] * $purchaseOrderItem['quantity'] * $temp['tax_rate']) / 100 : null;
            }
            $temp['amount_without_tax'] = $purchaseOrderItem['rate'] * $purchaseOrderItem['quantity'];
            $temp['amount'] = $temp['amount_without_tax'] + $temp['tax_amount'];
            $temp['sales_order_item_detail_id'] = isset($purchaseOrderItem['sales_order_item_detail_id']) ? $purchaseOrderItem['sales_order_item_detail_id'] : null;

            $purchaseOrderItems[] = $temp;

            $purchaseOrderSubtotal += $temp['amount_without_tax'];
            $purchaseOrderSubtotalWithTax += $temp['amount'];
        }

        $discountType = isset($data['discount_type']) ? $data['discount_type'] : null;
        $discount = 0;

        switch ($discountType) {
            case 'amount':
                $discount = isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0;
                break;
            case 'percent':
                $discount = isset($data['discount_transaction_level']) ?
                    ($purchaseOrderSubtotal * $data['discount_transaction_level']) / 100 : 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ? $data['adjustment'] : 0;

        $total = $purchaseOrderSubtotalWithTax - $discount + $adjustment;

        if ($total < 0) {
            abort(422, 'Total cannot be negative.');
        }

        return [
            'purchaseOrderItems' => $purchaseOrderItems,
            'total' => $total
        ];
    }

    /**
     * Creates a backorder or dropship
     *
     * @param $purchaseOrderItems
     */
    private function createBackorderDropship($purchaseOrderItems)
    {
        $salesOrderItemDetailUniqueIds = array_unique(array_filter(collect($purchaseOrderItems)->pluck('sales_order_item_detail_id')->toArray()));
        $salesOrderItemDetailListGroupedBySalesOrderItemDetailId =
            SalesOrderItemDetail::whereIn('id', $salesOrderItemDetailUniqueIds)->get()->groupBy('id')->toArray();
        foreach ($purchaseOrderItems as $purchaseOrderItem) {
            BackorderDropship::create([
                'purchase_order_id' => $this->purchaseOrder->id,
                'purchase_order_item_detail_id' => $purchaseOrderItem['purchase_order_item_detail_id'],
                'sales_order_id' => $salesOrderItemDetailListGroupedBySalesOrderItemDetailId[$purchaseOrderItem['sales_order_item_detail_id']][0]['sales_order_id'],
                'sales_order_item_detail_id' => $purchaseOrderItem['sales_order_item_detail_id'],
                'item_id' => $purchaseOrderItem['id'],
                'quantity' => $purchaseOrderItem['quantity'],
                'type' => $this->purchaseOrder->type,
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        // save shipping address for dropship purchase order
        foreach ($salesOrderItemDetailUniqueIds as $salesOrderIds){
            $saleOrderItemDetails = SalesOrderItemDetail::with('salesOrder')->where('id', $salesOrderIds)->first();
            if($saleOrderItemDetails){
                PurchaseOrder::find($this->purchaseOrder->id)->update([
                    'shipping_address_id' => $saleOrderItemDetails->salesOrder->shipping_address_id,
                    'shipping_address' => $saleOrderItemDetails->salesOrder->shipping_address
                ]);
            }
        }
    }

    /**
     * Stores the purchase order
     *
     * @param $data
     * @return PurchaseOrder
     */
    public function store($data)
    {
        $preProcessedData = $this->preProcessFormData($data);

        $purchaseOrderItems = $preProcessedData['purchaseOrderItems'];
        $billingAddress = ContactAddress::where('address_type', 'billing')->where('contact_id', $data['vendor_id'])->first();
        $total = $preProcessedData['total'];
        $status = 'draft';
        if((isset($data['issue']) && $data['issue']) || (isset($data['sendEmail']) && $data['sendEmail'])){
            $status = 'issued';
        }

        DB::beginTransaction();

        $this->purchaseOrder = PurchaseOrder::create([
            'vendor_id' => $data['vendor_id'],
            'billing_address_id' => $billingAddress ? $billingAddress->id : null,
            'billing_address' => $billingAddress ? json_encode($billingAddress->toArray()) : null,
            'purchase_order_no' => $data['purchase_order_no'],
            'type' => isset($data['type']) ? $data['type'] : null,
            'status' => $status,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'created_by' => request()->get('_current_user')->id,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'order_date' => $data['order_date'],
            'expected_delivery_date' => $data['expected_delivery_date'],
            'warehouse_id' => (isset($data['type']) && $data['type'] == 'dropship') ? null : $data['warehouse_id'],
            // For Books Only
            // 'terms_and_conditions' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'adjustment' => isset($data['adjustment']) ? $data['adjustment'] : 0,
            'total' => $total,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'platform_type' => config('app.platform_type'),
            // For Books Only
            // 'clone_status' => isset($data['clone_status']) ? $data['clone_status'] : 0,
        ]);

        if($this->purchaseOrder){
          $count = PurchaseOrder::where(["purchase_order_no" => $this->purchaseOrder->purchase_order_no, "organization_id" => $this->purchaseOrder->organization_id])->count();
          if($count > 1){
              // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
              $this->purchaseOrder->update(['purchase_order_no' => $this->getNextPurchaseOrderNo()]);
            //abort(422, 'Blocked due to some Illegal Operation');
          }
        }

        foreach ($purchaseOrderItems as $key => $purchaseOrderItem) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::Create([
                'purchase_order_id' => $this->purchaseOrder->id,
                'item_id' => $purchaseOrderItem['id'],
                'item_name' => $purchaseOrderItem['name'],
                'account_id' => $purchaseOrderItem['account_id'],
                'quantity' => $purchaseOrderItem['quantity'],
                'rate' => $purchaseOrderItem['rate'],
                'extra_description' => isset($purchaseOrderItem['extra_description']) ? $purchaseOrderItem['extra_description'] : null,
                'sort_order' => isset($purchaseOrderItem['sort_order']) ? $purchaseOrderItem['sort_order'] : 0,
                'tax_group_id' => $purchaseOrderItem['tax_type'] == 'group' ? $purchaseOrderItem['tax_id'] : null,
                'tax_id' => $purchaseOrderItem['tax_type'] != 'group' ? $purchaseOrderItem['tax_id'] : null,
                'tax_name' => isset($purchaseOrderItem['tax_id']) ? $purchaseOrderItem['tax_name'] : null,
                'tax_rate' => isset($purchaseOrderItem['tax_rate']) ? $purchaseOrderItem['tax_rate'] : null,
                'tax_amount' => isset($purchaseOrderItem['tax_amount']) ? $purchaseOrderItem['tax_amount'] : null,
                'amount' => $purchaseOrderItem['amount'],
                'created_by' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
            $purchaseOrderItems[$key]['purchase_order_item_detail_id'] = $purchaseOrderItemDetail->id;
        }

        if ($this->purchaseOrder->type) {
            $this->createBackorderDropship($purchaseOrderItems);
        }
/*        $total_purchase_orders = PurchaseOrder::OrganizationTotalPurchaseOrders(request()->get('_current_user')->current_organization_id);
        $total_po_drafts = PurchaseOrder::OrganizationPODraft(request()->get('_current_user')->current_organization_id);
        $total_po_require_bill = PurchaseOrder::OrganizationPORequireBill(request()->get('_current_user')->current_organization_id);
        $total_po_require_receive = PurchaseOrder::OrganizationPORequireReceive(request()->get('_current_user')->current_organization_id);
        $total_po_dropshipped = PurchaseOrder::OrganizationPODropshipped(request()->get('_current_user')->current_organization_id);
        // For Books Only
         $total_so_dropshipped = SalesOrder::OrganizationSODropShipped(request()->get('_current_user')->current_organization_id);
         $total_so_confirmed = SalesOrder::OrganizationSOConfirmed(request()->get('_current_user')->current_organization_id);
         $total_so_drafts = SalesOrder::OrganizationSODrafts(request()->get('_current_user')->current_organization_id);
         $total_so_quantity_require_invoicing = SalesOrder::OrganizationSOQuantityReqInvoicing(request()->get('_current_user')->current_organization_id);
         $total_sale_orders = SalesOrder::OrganizationTotalSaleOrders(request()->get('_current_user')->current_organization_id);
         $total_so_onhold = SalesOrder::OrganizationSOOnhold(request()->_current_user->current_organization_id);
         $total_so_backordered = SalesOrder::OrganizationSOBackordered(request()->_current_user->current_organization_id);
        $total_po_backordered = PurchaseOrder::OrganizationPOBackordered(request()->_current_user->current_organization_id);
        // For Books Only
         SummaryFields::createPurchaseOrder(request()->_current_user->current_organization_id, $total_purchase_orders, $total_po_drafts
             , $total_po_require_bill, $total_po_require_receive, $total_po_dropshipped,$total_so_dropshipped,$total_so_confirmed, $total_so_drafts,
             $total_so_quantity_require_invoicing, $total_sale_orders, $total_so_onhold, $total_so_backordered,$total_po_backordered);*/
        DB::commit();
        return $this->purchaseOrder;
    }

    /**
     * Updates the particular purchase order
     *
     * @param $data
     * @param $id
     */
    public function update($data, $id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }

        if ($this->purchaseOrder->status == 'cancelled') {
            abort(422, 'Sorry you can not edit a purchase order which is cancelled.');
        }

        if ($this->purchaseOrder->bill_status || $this->purchaseOrder->receive_status) {
            abort(422, 'Sorry you can not edit a purchase order which is in progress.');
        }

        $preProcessedData = $this->preProcessFormData($data);

        $purchaseOrderItems = $preProcessedData['purchaseOrderItems'];
        $billingAddress = ContactAddress::where('address_type', 'billing')->where('contact_id', $data['vendor_id'])->first();
        $total = $preProcessedData['total'];
        $status = $this->purchaseOrder->status;
        if($this->purchaseOrder->status == 'draft'){
            if((isset($data['issue']) && $data['issue']) || (isset($data['sendEmail']) && $data['sendEmail'])){
                $status = 'issued';
            }
        }
        DB::beginTransaction();

        PurchaseOrder::find($this->purchaseOrder->id)->update([
            'vendor_id' => $data['vendor_id'],
            'billing_address_id' => $billingAddress ? $billingAddress->id : null,
            'billing_address' => $billingAddress ? json_encode($billingAddress->toArray()) : null,
            'purchase_order_no' => $data['purchase_order_no'],
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'status' => $status,
            'created_by' => request()->get('_current_user')->id,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'order_date' => $data['order_date'],
            'expected_delivery_date' => $data['expected_delivery_date'],
            'warehouse_id' => $data['warehouse_id'],
            'adjustment' => isset($data['adjustment']) ? $data['adjustment'] : 0,
            // For Books Only
            // 'terms_and_conditions' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'total' => $total,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'organization_id' => request()->get('_current_user')->current_organization_id
        ]);

        $purchaseOrderItemDetailsToBeDeleted = array_diff(
            PurchaseOrderItemDetail::where('purchase_order_id', $this->purchaseOrder->id)->pluck('id')->toArray(),
            array_filter(collect($purchaseOrderItems)->pluck('purchase_order_item_detail_id')->toArray())
        );

        foreach ($purchaseOrderItems as $purchaseOrderItem) {
            if (isset($purchaseOrderItem['purchase_order_item_detail_id'])) {
               PurchaseOrderItemDetail::find($purchaseOrderItem['purchase_order_item_detail_id'])->update([
                   'purchase_order_id' => $this->purchaseOrder->id,
                   'item_id' => $purchaseOrderItem['id'],
                   'item_name' => $purchaseOrderItem['name'],
                   'account_id' => $purchaseOrderItem['account_id'],
                   'quantity' => $purchaseOrderItem['quantity'],
                   'rate' => $purchaseOrderItem['rate'],
                   'extra_description' => isset($purchaseOrderItem['extra_description']) ? $purchaseOrderItem['extra_description'] : null,
                   'sort_order' => isset($purchaseOrderItem['sort_order']) ? $purchaseOrderItem['sort_order'] : 0,
                   'tax_group_id' => $purchaseOrderItem['tax_type'] == 'group' ? $purchaseOrderItem['tax_id'] : null,
                   'tax_id' => $purchaseOrderItem['tax_type'] != 'group' ? $purchaseOrderItem['tax_id'] : null,
                   'tax_name' => isset($purchaseOrderItem['tax_id']) ? $purchaseOrderItem['tax_name'] : null,
                   'tax_rate' => isset($purchaseOrderItem['tax_rate']) ? $purchaseOrderItem['tax_rate'] : null,
                   'tax_amount' => isset($purchaseOrderItem['tax_amount']) ? $purchaseOrderItem['tax_amount'] : null,
                   'amount' => $purchaseOrderItem['amount'],
                   'created_by' => request()->get('_current_user')->id,
                   'organization_id' => request()->get('_current_user')->current_organization_id
               ]);
               continue;
            }
            PurchaseOrderItemDetail::create([
                'purchase_order_id' => $this->purchaseOrder->id,
                'item_id' => $purchaseOrderItem['id'],
                'item_name' => $purchaseOrderItem['name'],
                'account_id' => $purchaseOrderItem['account_id'],
                'quantity' => $purchaseOrderItem['quantity'],
                'rate' => $purchaseOrderItem['rate'],
                'extra_description' => isset($purchaseOrderItem['extra_description']) ? $purchaseOrderItem['extra_description'] : null,
                'sort_order' => isset($purchaseOrderItem['sort_order']) ? $purchaseOrderItem['sort_order'] : 0,
                'tax_group_id' => $purchaseOrderItem['tax_type'] == 'group' ? $purchaseOrderItem['tax_id'] : null,
                'tax_id' => $purchaseOrderItem['tax_type'] != 'group' ? $purchaseOrderItem['tax_id'] : null,
                'tax_name' => isset($purchaseOrderItem['tax_id']) ? $purchaseOrderItem['tax_name'] : null,
                'tax_rate' => isset($purchaseOrderItem['tax_rate']) ? $purchaseOrderItem['tax_rate'] : null,
                'tax_amount' => isset($purchaseOrderItem['tax_amount']) ? $purchaseOrderItem['tax_amount'] : null,
                'amount' => $purchaseOrderItem['amount'],
                'created_by' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
        }

        PurchaseOrderItemDetail::whereIn('id', $purchaseOrderItemDetailsToBeDeleted)->get()->each(function ($purchaseOrderItem) {
            $purchaseOrderItem->delete();
        });

        DB::commit();
    }

    /**
     * Destroys the particular purchase order
     *
     * @param $id
     */
    public function destroy($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }

        if ($this->purchaseOrder->bill_status || $this->purchaseOrder->receive_status) {
            abort(422, 'Sorry, you can not delete a purchase order which is in a closed stage.');
        }

        DB::beginTransaction();
        PurchaseOrder::find($this->purchaseOrder->id)->delete();
        PurchaseOrderItemDetail::where('purchase_order_id', $this->purchaseOrder->id)->get()->each(function ($purchaseOrderItem) {
            $purchaseOrderItem->delete();
        });
        if ($this->purchaseOrder->type) {
            BackorderDropship::where('purchase_order_id', $this->purchaseOrder->id)->get()->each(function ($backorderDropship) {
                $backorderDropship->delete();
            });
        }
/*        $total_purchase_orders = PurchaseOrder::OrganizationTotalPurchaseOrders(request()->get('_current_user')->current_organization_id);
        $total_po_cancelled = PurchaseOrder::OrganizationPOCancelled(request()->get('_current_user')->current_organization_id);
        $total_po_issued = PurchaseOrder::OrganizationPOIssued(request()->get('_current_user')->current_organization_id);
        $total_po_drafts = PurchaseOrder::OrganizationPODraft(request()->get('_current_user')->current_organization_id);
        $total_so_quantity_require_packing = SalesOrder::OrganizationSOQuantityReqPacking(request()->get('_current_user')->current_organization_id);
        $total_po_require_bill = PurchaseOrder::OrganizationPORequireBill(request()->get('_current_user')->current_organization_id);
        $total_po_require_receive = PurchaseOrder::OrganizationPORequireReceive(request()->get('_current_user')->current_organization_id);
        $total_po_dropshipped = PurchaseOrder::OrganizationPODropshipped(request()->get('_current_user')->current_organization_id);
        $total_receiveable = Item::OrganizationItemsToBeReceived(request()->get('_current_user')->current_organization_id);
        $total_so_dropshipped = SalesOrder::OrganizationSODropShipped(request()->get('_current_user')->current_organization_id);
        $total_po_not_full_received = PurchaseOrder::OrganizationPONotFullReceived(request()->_current_user->current_organization_id);
        $total_po_partial_received = PurchaseOrder::OrganizationPOPartialReceived(request()->get('_current_user')->current_organization_id);
        SummaryFields::deletePurchaseOrder(request()->_current_user->current_organization_id, $total_po_cancelled, $total_po_issued, $total_po_drafts,
            $total_purchase_orders, $total_so_quantity_require_packing, $total_po_require_bill, $total_po_require_receive, $total_po_dropshipped,
            $total_receiveable,$total_so_dropshipped,$total_po_not_full_received,$total_po_partial_received);*/
        DB::commit();
    }

    /**
     * Bulk purchase order destroy
     *
     * @param $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $this->purchaseOrder = PurchaseOrder::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if ($this->purchaseOrder && !$this->purchaseOrder->bill_status && !$this->purchaseOrder->receive_status) {
                PurchaseOrder::find($this->purchaseOrder->id)->delete();
                PurchaseOrderItemDetail::where('purchase_order_id', $this->purchaseOrder->id)->get()->each(function ($purchaseOrderItem) {
                    $purchaseOrderItem->delete();
                });
                if ($this->purchaseOrder->type) {
                    BackorderDropship::where('purchase_order_id', $this->purchaseOrder->id)->get()->each(function ($backorderDropship) {
                        $backorderDropship->delete();
                    });
                }
                $count++;
            }
        }
/*        $total_purchase_orders = PurchaseOrder::OrganizationTotalPurchaseOrders(request()->get('_current_user')->current_organization_id);
        $total_po_cancelled = PurchaseOrder::OrganizationPOCancelled(request()->get('_current_user')->current_organization_id);
        $total_po_issued = PurchaseOrder::OrganizationPOIssued(request()->get('_current_user')->current_organization_id);
        $total_po_drafts = PurchaseOrder::OrganizationPODraft(request()->get('_current_user')->current_organization_id);
        $total_so_quantity_require_packing = SalesOrder::OrganizationSOQuantityReqPacking(request()->get('_current_user')->current_organization_id);
        $total_po_require_bill = PurchaseOrder::OrganizationPORequireBill(request()->get('_current_user')->current_organization_id);
        $total_po_require_receive = PurchaseOrder::OrganizationPORequireReceive(request()->get('_current_user')->current_organization_id);
        $total_po_dropshipped = PurchaseOrder::OrganizationPODropshipped(request()->get('_current_user')->current_organization_id);
        $total_receiveable = Item::OrganizationItemsToBeReceived(request()->get('_current_user')->current_organization_id);
        $total_so_dropshipped = SalesOrder::OrganizationSODropShipped(request()->get('_current_user')->current_organization_id);
        $total_po_not_full_received = PurchaseOrder::OrganizationPONotFullReceived(request()->_current_user->current_organization_id);
        $total_po_partial_received = PurchaseOrder::OrganizationPOPartialReceived(request()->get('_current_user')->current_organization_id);
        SummaryFields::deletePurchaseOrder(request()->_current_user->current_organization_id, $total_po_cancelled, $total_po_issued, $total_po_drafts,
            $total_purchase_orders, $total_so_quantity_require_packing, $total_po_require_bill, $total_po_require_receive, $total_po_dropshipped,
            $total_receiveable,$total_so_dropshipped,$total_po_not_full_received,$total_po_partial_received);*/
        DB::commit();
        if($count == 0) {
            abort(400,'Cannot delete Purchase Orders that have been converted to bill or receive.');
        }
        if (count($data['ids']) != $count) {
            return ['message' => 'Successfully deleted your selected Purchase Orders that have no bills and receives whatsoever. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected Purchase Orders.'];
    }

    /**
     * Marks a purchase order as issued
     *
     * @param $id
     */
    public function markAsIssued($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if ($this->purchaseOrder->status != 'draft') {
            abort(422, 'Purchase order status is not draft.');
        }
        DB::beginTransaction();

        $this->purchaseOrder->status = 'issued';
        $this->purchaseOrder->save();
        $this->activityLogService->store('Purchase Order updated',
            'updated',$this->purchaseOrder->id,'purchase_order',
            'Purchase Order '.$this->purchaseOrder->purchase_order_no.' marked as issued',
            'PurchaseOrder',$this->purchaseOrder->vendor_id);

        // $total_po_drafts = PurchaseOrder::OrganizationPODraft(request()->get('_current_user')->current_organization_id);
        // $total_po_issued = PurchaseOrder::OrganizationPOIssued(request()->get('_current_user')->current_organization_id);
        // SummaryFields::markAsIssuedPurchaseOrder(request()->_current_user->current_organization_id, $total_po_drafts, $total_po_issued);

        DB::commit();
    }

    /**
     * Mark bulk purchase order as issued
     *
     * @param $data
     */
    public function bulkMarkAsIssued($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $this->purchaseOrder = PurchaseOrder::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if ($this->purchaseOrder && $this->purchaseOrder->status == 'draft') {
                $this->purchaseOrder->update([
                    'status' => 'issued'
                ]);
                $this->activityLogService->store('Purchase Order updated',
                    'updated',$this->purchaseOrder->id,'purchase_order',
                    'Purchase Order '.$this->purchaseOrder->purchase_order_no.' marked as issued',
                    'PurchaseOrder',$this->purchaseOrder->vendor_id);
                $count++;
            }
        }
/*        $total_po_drafts = PurchaseOrder::OrganizationPODraft(request()->get('_current_user')->current_organization_id);
        $total_po_issued = PurchaseOrder::OrganizationPOIssued(request()->get('_current_user')->current_organization_id);
        SummaryFields::markAsIssuedPurchaseOrder(request()->_current_user->current_organization_id, $total_po_drafts, $total_po_issued);*/

        DB::commit();
        if ($count == 0) {
            abort(400, 'Only draft Purchase Orders can be marked as issued');
        }
        if ($count != count($data['ids'])) {
            return ['message' => 'Successfully marked as issued all your selected Purchase Orders that are draft. Could not do the rest'];
        }
        return ['message' => 'Successfully marked all of your selected Purchase Orders as issued.'];
    }

    /**
     * Marks a purchase order as cancelled
     *
     * @param $id
     */
    public function markAsCancelled($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if ($this->purchaseOrder->status != 'issued') {
            abort(422, 'Only issued purchase orders can be cancelled.');
        }
        if ($this->purchaseOrder->bill_status || $this->purchaseOrder->receive_status) {
            abort(422, 'Ongoing purchase orders can not be cancelled.');
        }
        DB::beginTransaction();
        $this->purchaseOrder->update([
            'status' => 'cancelled'
        ]);
        $this->activityLogService->store('Purchase Order updated',
            'updated',$this->purchaseOrder->id,'purchase_order',
            'Purchase Order '.$this->purchaseOrder->purchase_order_no.' marked as cancelled',
            'PurchaseOrder',$this->purchaseOrder->vendor_id);
        /*$total_purchase_orders = PurchaseOrder::OrganizationTotalPurchaseOrders(request()->get('_current_user')->current_organization_id);
        $total_po_cancelled = PurchaseOrder::OrganizationPOCancelled(request()->get('_current_user')->current_organization_id);
        $total_po_issued = PurchaseOrder::OrganizationPOIssued(request()->get('_current_user')->current_organization_id);
        SummaryFields::CancelledPurchaseOrder(request()->_current_user->current_organization_id, $total_po_cancelled, $total_po_issued,$total_purchase_orders);*/

        DB::commit();
    }

    /**
     * Mark bulk purchase order as cancelled
     *
     * @param $data
     */
    public function bulkMarkAsCancelled($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $this->purchaseOrder = PurchaseOrder::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if (
                $this->purchaseOrder &&
                $this->purchaseOrder->status == 'issued' &&
                !$this->purchaseOrder->bill_status &&
                !$this->purchaseOrder->receive_status) {
                $this->purchaseOrder->update([
                    'status' => 'cancelled'
                ]);
                $this->activityLogService->store('Purchase Order updated',
                    'updated',$this->purchaseOrder->id,'purchase_order',
                    'Purchase Order '.$this->purchaseOrder->purchase_order_no.' marked as cancelled',
                    'PurchaseOrder',$this->purchaseOrder->vendor_id);
                $count++;
            }
        }
/*
        $total_purchase_orders = PurchaseOrder::OrganizationTotalPurchaseOrders(request()->get('_current_user')->current_organization_id);
        $total_po_cancelled = PurchaseOrder::OrganizationPOCancelled(request()->get('_current_user')->current_organization_id);
        $total_po_issued = PurchaseOrder::OrganizationPOIssued(request()->get('_current_user')->current_organization_id);
        SummaryFields::CancelledPurchaseOrder(request()->_current_user->current_organization_id, $total_po_cancelled, $total_po_issued,$total_purchase_orders);*/

        DB::commit();
        if($count == 0) {
            abort(400, 'Cannot cancel Purchase Orders that are draft or converted to bills and receives');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully cancelled of all your selected Purchase Orders that are issued and have no bills or receives. Could not cancel the rest'];
        }
        return ['message' => 'Successfully cancelled all of your selected Purchase Orders.'];
    }

    /**
     * Returns the cancellable items of a purchase order
     *
     * @param $id
     * @return mixed
     */
    public function getPurchaseOrderCancellableItems($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if ($this->purchaseOrder->status == 'cancelled') {
            abort(422, 'You can not cancel again an already cancelled purchase order.');
        }
        if ($this->purchaseOrder->bill_status != null || $this->purchaseOrder->receive_status != null) {
            abort(422, 'Purchase order is under processed, You can not cancelled any item now.');
        }
        if ($this->purchaseOrder->type != null) {
            abort(422, 'Purchase order closed, Items have been delivered.');
        }
        $cancellableItems = PurchaseOrder::getPurchaseOrderItemListStat($id)->where('quantity_cancellable', '>', 0)
            ->map(function ($item) {
                return collect($item->toArray())
                    ->only(
                        [
                            'purchase_order_item_detail_id',
                            'item_id',
                            'item_name',
                            'item_sku',
                            'item_images',
                            'quantity_ordered',
                            'received_quantity',
                            'billed_quantity',
                            'bill_receive_quantity',
                            'quantity_cancellable'
                        ]
                    )
                    ->all();
            });
        if (!count($cancellableItems)) {
            abort(422, 'Cannot cancel Purchase Order that is draft, closed or converted to bill and receive.');
        }
        return array_values($cancellableItems->toArray());
    }

    /**
     * Cancel items from purchase order
     *
     * @param $data
     * @param $id
     */
    public function cancelItems($data, $id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        /*if (!$this->purchaseOrder->receive_status && !$this->purchaseOrder->bill_status) {
            abort(422, 'Invalid purchase order to cancel items.');
        }*/
        if ($this->purchaseOrder->receive_status || $this->purchaseOrder->bill_status) {
            abort(422, 'Invalid purchase order to cancel items.');
        }
        if ($this->purchaseOrder->type == 'backorder') {
            abort(422, 'Can not cancel items from backorder type purchase order.');
        }
        if ($this->purchaseOrder->type == 'dropship') {
            abort(422, 'Can not cancel items from dropship type purchase order.');
        }
        if ($this->purchaseOrder->is_item_cancelled) {
            abort(422, 'Purchase order already have some cancelled items.');
        }
        DB::beginTransaction();
        foreach ($data['items'] as $item) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $item['purchase_order_item_detail_id'])
                ->first();
            $purchaseOrderItemDetail->update([
                'cancelled_quantity' => $purchaseOrderItemDetail->cancelled_quantity + $item['quantity']
            ]);
        }
        $this->purchaseOrder->update([
            'is_item_cancelled' => 1
        ]);
        $this->handlePurchaseOrderBillAndReceiveStatus($this->purchaseOrder->id);
        $this->activityLogService->store('Purchase Order updated',
            'updated',$this->purchaseOrder->id,'purchase_order',
            'Purchase Order '.$this->purchaseOrder->purchase_order_no.' Cancel Items',
            'PurchaseOrder',$this->purchaseOrder->vendor_id);
        DB::commit();
    }

    /**
     * Reopen cancelled items from purchase order
     *
     * @param $id
     */
    public function reopenCancelledItems($id)
    {
        $this->purchaseOrder = PurchaseOrder::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if (!$this->purchaseOrder->is_item_cancelled) {
            abort(422, 'Purchase order don\'t have any cancelled items.');
        }
        DB::beginTransaction();
        PurchaseOrderItemDetail::where('purchase_order_id', $this->purchaseOrder->id)->get()->each(function ($purchaseOrderItem) {
            $purchaseOrderItem->update([
                'cancelled_quantity' => 0
            ]);
        });
        $this->purchaseOrder->update([
            'is_item_cancelled' => null
        ]);
        $this->activityLogService->store('Purchase Order updated',
            'updated',$this->purchaseOrder->id,'purchase_order',
            'Purchase Order '.$this->purchaseOrder->purchase_order_no.' Reopen Cancel Items',
            'PurchaseOrder',$this->purchaseOrder->vendor_id);
        $this->handlePurchaseOrderBillAndReceiveStatus($this->purchaseOrder->id);
        DB::commit();
    }

    /**
     * Handles purchase order updated state
     *
     * @param PurchaseOrder $purchaseOrder
     */
    public function handlePurchaseOrderUpdated(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->type == 'backorder' && $purchaseOrder->receive_status == 'received' && $purchaseOrder->bill_status == 'billed') {
            $salesOrderIds = BackorderDropship::where('purchase_order_id', $purchaseOrder->id)->pluck('sales_order_id');
            SalesOrder::whereIn('id', $salesOrderIds)->get()->each(function ($salesOrder) {
                $salesOrder->update([
                    'status' => 'confirmed'
                ]);
                // update woocom stock for SO item from here when SO status is confirmed
                $this->ecomService->updateItemStockOnWocomFromSO($salesOrder->id,$salesOrder->organization_id,Auth::user()->id);
                $this->ecomService->updateItemStockOnShopifyFromSO($salesOrder->id,$salesOrder->organization_id,Auth::user()->id);
            });
        } elseif ($purchaseOrder->type == 'backorder') {
            $salesOrderIds = BackorderDropship::where('purchase_order_id', $purchaseOrder->id)->pluck('sales_order_id');
            SalesOrder::whereIn('id', $salesOrderIds)->get()->each(function ($salesOrder) {
                if ($salesOrder->status != 'onhold') {
                    $salesOrder->update([
                        'status' => 'onhold'
                    ]);
                }
            });
        }

        if ($purchaseOrder->type == 'dropship' && $purchaseOrder->bill_status == 'billed') {
            $backorderDropships = BackorderDropship::where('purchase_order_id', $purchaseOrder->id)->get();
            $backorderDropships->each(function ($backorderDropship) {
                $salesOrderItemDetail = SalesOrderItemDetail::where('sales_order_id', $backorderDropship->sales_order_id)
                    ->where('item_id', $backorderDropship->item_id)->first();
                $salesOrderItemDetail->update([
                    'delivered' => $backorderDropship->quantity
                ]);
                with(new SalesOrderService())->handleSalesOrderPackageInvoiceAndShipmentStatus($backorderDropship->sales_order_id);
            });
        } elseif ($purchaseOrder->type == 'dropship') {
            $backorderDropships = BackorderDropship::where('purchase_order_id', $purchaseOrder->id)->get();
            $backorderDropships->each(function ($backorderDropship) {
                $salesOrderItemDetail = SalesOrderItemDetail::where('sales_order_id', $backorderDropship->sales_order_id)
                    ->where('item_id', $backorderDropship->item_id)->first();
                if ($salesOrderItemDetail->delivered) {
                    $salesOrderItemDetail->update([
                        'delivered' => 0
                    ]);
                    with(new SalesOrderService())->handleSalesOrderPackageInvoiceAndShipmentStatus($backorderDropship->sales_order_id);
                }
            });
        }
    }

    /**
     * Handle purchase order bill and receive status
     *
     * @param $id
     */
    public function handlePurchaseOrderBillAndReceiveStatus($id)
    {
        $purchaseOrderItemDetail = PurchaseOrderItemDetail::select(
            DB::raw('sum(quantity) total_quantity, sum(billed_quantity) total_billed, sum(received_quantity) total_received, sum(cancelled_quantity) total_cancelled')
        )
            ->where('purchase_order_id', $id)
            ->first();
        $purchaseOrder = PurchaseOrder::find($id);
        $purchaseOrder->bill_status = $purchaseOrderItemDetail->total_billed ? 'partially billed' : null;
        $purchaseOrder->receive_status = $purchaseOrderItemDetail->total_received ? 'partially received' : null;

        if (($purchaseOrderItemDetail->total_quantity - $purchaseOrderItemDetail->total_cancelled) == $purchaseOrderItemDetail->total_billed) {
            $purchaseOrder->bill_status = 'billed';
        }

        if (($purchaseOrderItemDetail->total_quantity - $purchaseOrderItemDetail->total_cancelled) == $purchaseOrderItemDetail->total_received) {
            $purchaseOrder->receive_status = 'received';
        }

        $purchaseOrder->save();
    }

    /**
     * PDF
     *
     * @param integer $purchaseOrderId
     * @return mixed
     */
    public function pdf($purchaseOrderId, $type)
    {
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->with([
                'vendor' => function ($query) {
                    $query->select('id', 'company_name','display_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary')
                        ->setEagerLoads([
                            'contactAddresses' => function ($query) {
                                $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                            }
                        ]);
                },
                'purchaseOrderItemDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select('id', 'name', 'unit')
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {
                        }
                    ]);
                },
                'organization',
                'warehouse'=> function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                            $query->select('id', 'country_name')
                                ->setEagerLoads([]);
                        },
                    ]);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$purchaseOrder) {
            abort(404, 'Purchase Order ID not found');
        };

        $purchaseOrder->symbol = $purchaseOrder->organization->getCurrency->symbol;
        $data = ['purchaseOrder' => $purchaseOrder->toArray()];

        if ($purchaseOrder['type'] != 'dropship') {
            $deliverTo = Warehouse::select('warehouses.*', 'countries.country_name')
                ->where('warehouses.id', $purchaseOrder['warehouse_id'])
                ->leftjoin('countries', 'countries.id', 'warehouses.country_id')
                ->first();

            if (!$deliverTo) {
                abort(422, 'Delivery address not found');
            }

            $data['deliverTo'] = $deliverTo->toArray();
        }
        $data['shippingContactAttention'] = $data['shippingContactAttentionName'] = $data['shippingContactDetails'] = null;
        if($purchaseOrder['shipping_address_id']){
            $contactId = ($purchaseOrder['shipping_address']) ? json_decode($purchaseOrder['shipping_address'], true) : null;
            if($contactId['contact_id']){
                $contact = Contact::where(['id'=>$contactId['contact_id'],'organization_id'=> request()->_current_user->current_organization_id])->first();
                $data['shippingContactAttention'] = ($contact->company_name) ? $contact->company_name : $contact->display_name;
                $data['shippingContactAttentionName'] = ($contact->display_name) ? $contact->display_name : $contact->salutation. ' '.$contact->first_name. ' '.$contact->last_name;
                $data['shippingContactAttention'] = $contact;
            }
        }

        //var_dump($data['purchaseOrder']['purchase_order_item_details']);
        //var_dump($data['purchaseOrder']['billing_address']);

        if($type === 'pdf'){
            return \PDF::loadView('new-pdf.purchase-order-pdf', $data)->download('purchase-order-pdf');
        }else{
            return [
                'body' => view('new-pdf.purchase-order-pdf')
                    ->with($data)->render()
            ];
        }
    }
    public function pdfMobile($purchaseOrderId)
    {
//        run php artisan storage:link (edited)
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->with([
                'vendor' => function ($query) {
                    $query->select('id', 'company_name','display_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary')
                        ->setEagerLoads([
                            'contactAddresses' => function ($query) {
                                $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                            }
                        ]);
                },
                'purchaseOrderItemDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select('id', 'name', 'unit')
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {
                        }
                    ]);
                },
                'organization',
                'warehouse'=> function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                            $query->select('id', 'country_name')
                                ->setEagerLoads([]);
                        },
                    ]);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$purchaseOrder) {
            abort(404, 'Purchase Order ID not found');
        };

        $purchaseOrder->symbol = $purchaseOrder->organization->getCurrency->symbol;
        $data = ['purchaseOrder' => $purchaseOrder->toArray()];

        if ($purchaseOrder['type'] != 'dropship') {
            $deliverTo = Warehouse::select('warehouses.*', 'countries.country_name')
                ->where('warehouses.id', $purchaseOrder['warehouse_id'])
                ->leftjoin('countries', 'countries.id', 'warehouses.country_id')
                ->first();

            if (!$deliverTo) {
                abort(422, 'Delivery address not found');
            }

            $data['deliverTo'] = $deliverTo->toArray();
        }
        $data['shippingContactAttention'] = $data['shippingContactAttentionName'] = $data['shippingContactDetails'] = null;
        if($purchaseOrder['shipping_address_id']){
            $contactId = ($purchaseOrder['shipping_address']) ? json_decode($purchaseOrder['shipping_address'], true) : null;
            if($contactId['contact_id']){
                $contact = Contact::where(['id'=>$contactId['contact_id'],'organization_id'=> request()->_current_user->current_organization_id])->first();
                $data['shippingContactAttention'] = ($contact->company_name) ? $contact->company_name : $contact->display_name;
                $data['shippingContactAttentionName'] = ($contact->display_name) ? $contact->display_name : $contact->salutation. ' '.$contact->first_name. ' '.$contact->last_name;
                $data['shippingContactAttention'] = $contact;
            }
        }



        $pdf = \PDF::loadView('new-pdf.purchase-order-pdf', $data);


        $img_name = imagickConversion($pdf,$purchaseOrder['purchase_order_no']);
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     *
     * @param integer $id
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileDelete($id, $folderdate)
    {
        $purchaseOrder = PurchaseOrder::where('id', $id)
            ->with([
                'vendor' => function ($query) {
                    $query->select('id', 'company_name','display_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary')
                        ->setEagerLoads([
                            'contactAddresses' => function ($query) {
                                $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                            }
                        ]);
                },
                'purchaseOrderItemDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select('id', 'name', 'unit')
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {
                        }
                    ]);
                },
                'organization',
                'warehouse'=> function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                            $query->select('id', 'country_name')
                                ->setEagerLoads([]);
                        },
                    ]);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$purchaseOrder) {
            abort(404, 'Purchase Order ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = $purchaseOrder['purchase_order_no'].'_'.$user_id."_".$date;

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
     * Ready mail
     *
     * @param integer $purchaseOrderId
     * @return array
     * @throws \Throwable
     */
    public function readyMail($purchaseOrderId)
    {
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->with([
                'vendor' => function ($query) {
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

        if (!$purchaseOrder) {
            abort(422, "Purchase Order ID not found.");
        }

        $purchaseOrder->vendor->currency = $purchaseOrder->vendor->currency_id > 0 ?
            $purchaseOrder->vendor->currency->symbol : $purchaseOrder->organization->getCurrency->symbol;

        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $purchaseOrder->vendor->id)->get();
        if($purchaseOrder->vendor->email){
            $contactPersons[] = ['id'=>0,'email'=>$purchaseOrder->vendor->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        //dd("TEstttttttting");
        return [
            'email' => $purchaseOrder->vendor->email,
            'from' => ['name'=>$purchaseOrder->organization->name],
            'replyTo' => ($purchaseOrder->organization->primary_contact_email) ? $purchaseOrder->organization->primary_contact_email : request()->_current_user->email,
            'subject' => 'Purchase Order ' . $purchaseOrder->purchase_order_no . ' from ' . $purchaseOrder->organization->name,
            'body' => view('emails.purchaseOrderEmailTemplate')
                ->with(['purchaseOrder' => $purchaseOrder])->render(),
            'defaultFileName' => 'Purchase Order - ' . $purchaseOrder->purchase_order_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $purchaseOrderId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($purchaseOrderId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($purchaseOrderId, 'pdf');
            $pdfFileName='Purchase Order - ' . $purchaseOrder->purchase_order_no;
        }

        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        $allEmails = explode(",",$emails);
        $from = $purchaseOrder->organization->name;
        $replyTo['address'] = ($purchaseOrder->organization->primary_contact_email) ? $purchaseOrder->organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $purchaseOrder->organization->name;
        //dd($replyTo);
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
                    false,
                    $replyTo,
                    $from
                ));
            }
        }
        return 'Sent';
    }

    /**
     * purchase order item previous purchase price
     *
     * @param integer $vendorId
     * @param integer $itemId
     * @return array
     */
    public function previousPurchasePrice($vendorId, $itemId, $objectType = null, $objectId = null)
    {
        if($objectType != null) {
            if ($objectType == 'purchaseOrder') {
                $bill = Bill::select(
                  'bill_item_details.rate'
                )
                  ->leftJoin('bill_item_details', 'bills.id', '=', 'bill_item_details.bill_id')
                  ->where('bill_item_details.item_id', $itemId)
                  ->where('bill_item_details.rate', '>', 0)
                  ->where('bills.vendor_id', $vendorId)
                  ->whereNotIn('bills.status', ['draft','void'])
                  ->where(function ($query) use ($objectId) {
                      $query->where('bill_item_details.purchase_order_id', '<>', $objectId)
                        ->orWhereNull('bill_item_details.purchase_order_id');
                    }
                  )
                  ->orderBy('bills.created_at', 'desc')
                  ->orderBy('bill_item_details.rate', 'desc')
                  ->first();
                if($bill)
                {
                    return $bill->rate;
                }
                else
                {
                    return 0;
                }
            }else if($objectType == 'bill'){
                $bill = Bill::select(
                  'bill_item_details.rate'
                )
                  ->leftJoin('bill_item_details', 'bills.id', '=', 'bill_item_details.bill_id')
                  ->where('bill_item_details.item_id', $itemId)
                  ->where('bill_item_details.rate', '>', 0)
                  ->where('bills.vendor_id', $vendorId)
                  ->whereNotIn('bills.status', ['draft','void'])
                  ->where(function ($query) use ($objectId) {
                      $query->where('bill_item_details.bill_id', '<>', $objectId)
                        ->orWhereNull('bill_item_details.bill_id');
                    }
                  )
                  ->orderBy('bills.created_at', 'desc')
                  ->orderBy('bill_item_details.rate', 'desc')
                  ->first();
                if($bill)
                {
                  return $bill;
                }
                else
                {
                  return 0;
                }
            }
        }
        $bill = Bill::select(
            'bill_item_details.rate'
        )
            ->leftJoin('bill_item_details', 'bills.id', '=', 'bill_item_details.bill_id')
            ->where('bill_item_details.item_id', $itemId)
            ->where('bill_item_details.rate', '>', 0)
            ->where('bills.vendor_id', $vendorId)
            ->whereNotIn('bills.status', ['draft','void'])
            ->orderBy('bills.created_at', 'desc')
            ->orderBy('bill_item_details.rate', 'desc')
            ->first();
        if($bill)
        {
            return $bill->rate;
        }
        else
        {
            return 0;
        }
    }
    /**
     * purchase order item previous purchase price
     *
     * @param integer $vendorId
     * @param integer $itemId
     * @return array
     */
    public function previousPurchasePricePost($vendorId, $itemId, $objectType = null, $objectId = null)
    {
        if($objectType != null) {
            if ($objectType == 'purchaseOrder') {
                $bill = Bill::select('bill_item_details.item_id', 'bill_item_details.rate', 'bill_item_details.created_at')
                  ->leftJoin('bill_item_details', 'bills.id', '=', 'bill_item_details.bill_id')
                  ->whereIn('bill_item_details.item_id', $itemId)
                  ->where('bill_item_details.rate', '>', 0)
                  ->where('bills.vendor_id', $vendorId)
                  ->whereNotIn('bills.status', ['draft','void'])
                  ->where(function ($query) use ($objectId) {
                      $query->where('bill_item_details.purchase_order_id', '<>', $objectId)
                        ->orWhereNull('bill_item_details.purchase_order_id');
                    }
                  )
                  ->orderBy('bills.created_at', 'desc')
                  ->orderBy('bill_item_details.rate', 'desc')
                    ->where("bill_item_details.created_at", "=" ,
                        DB::raw("(SELECT MAX(created_at) FROM bill_item_details p2 WHERE p2.item_id = bill_item_details.item_id 
                        and rate > 0 and organization_id = bill_item_details.organization_id AND bill_id IN (SELECT id FROM bills 
                        WHERE vendor_id = ".$vendorId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
                    ->groupBy('bill_item_details.item_id')
                  ->get();
                if($bill)
                {
                    return $bill;
                }
                else
                {
                    return 0;
                }
            }else if($objectType == 'bill'){
                $bill = Bill::select('bill_item_details.item_id', 'bill_item_details.rate', 'bill_item_details.created_at')
                  ->leftJoin('bill_item_details', 'bills.id', '=', 'bill_item_details.bill_id')
                  ->whereIn('bill_item_details.item_id', $itemId)
                  ->where('bill_item_details.rate', '>', 0)
                  ->where('bills.vendor_id', $vendorId)
                  ->whereNotIn('bills.status', ['draft','void'])
                  ->where(function ($query) use ($objectId) {
                      $query->where('bill_item_details.bill_id', '<>', $objectId)
                        ->orWhereNull('bill_item_details.bill_id');
                    }
                  )
                  ->orderBy('bills.created_at', 'desc')
                  ->orderBy('bill_item_details.rate', 'desc')
                    ->where("bill_item_details.created_at", "=" ,
                        DB::raw("(SELECT MAX(created_at) FROM bill_item_details p2 WHERE p2.item_id = bill_item_details.item_id 
                        and rate > 0 and organization_id = bill_item_details.organization_id AND bill_id IN (SELECT id FROM bills 
                        WHERE vendor_id = ".$vendorId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
                    ->groupBy('bill_item_details.item_id')
                  ->get();
                if($bill)
                {
                  return $bill;
                }
                else
                {
                  return 0;
                }
            }
        }
        $bill = Bill::select('bill_item_details.item_id', 'bill_item_details.rate', 'bill_item_details.created_at')
            ->leftJoin('bill_item_details', 'bills.id', '=', 'bill_item_details.bill_id')
            ->whereIn('bill_item_details.item_id', $itemId)
            ->where('bill_item_details.rate', '>', 0)
            ->where('bills.vendor_id', $vendorId)
            ->whereNotIn('bills.status', ['draft','void'])
            ->orderBy('bills.created_at', 'desc')
            ->orderBy('bill_item_details.rate', 'desc')
            ->where("bill_item_details.created_at", "=" ,
                DB::raw("(SELECT MAX(created_at) FROM bill_item_details p2 WHERE p2.item_id = bill_item_details.item_id 
                        and rate > 0 and organization_id = bill_item_details.organization_id AND bill_id IN (SELECT id FROM bills 
                        WHERE vendor_id = ".$vendorId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
            ->groupBy('bill_item_details.item_id')
            ->get();
        if($bill)
        {
            return $bill;
        }
        else
        {
            return 0;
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
        return $this->getContacts($view,$search,$contactId,1,$orgId,$module);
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
