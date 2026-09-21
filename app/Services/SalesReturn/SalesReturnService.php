<?php

namespace App\Services\SalesReturn;

use App\Mail\MailTemplate;
use App\Services\NumberPreferenceService;
use Illuminate\Support\Facades\File;
use App\Mail\MailWithPdfAndFiles;
use App\Models\Contact\ContactPerson;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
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
use App\Models\Item\Item;
use App\Models\BackorderDropship;
use App\Models\Stock;
use App\Services\OrganizationService;
use App\Models\Contact\Contact;
use Illuminate\Support\Facades\Mail;
use App\Models\Invoice\Invoice;
use App\Models\Package\Package;
use phpDocumentor\Reflection\Types\Integer;
use App\Models\Contact\ContactAddress;
use App\Models\Warehouse;

use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use App\Models\SalesReturn\ReturnReceives;
use App\Models\SalesReturn\ReturnReceiveDetails;
use App\Services\Stock\StockService;
use App\Services\SalesReturn\ReturnReceivesService;

class SalesReturnService
{
    private $activityLogService;
    private $taxService;
    private $warehouseService;
    private $preferenceService;
    private $contactService;
    private $itemService;
    private $checkEmailService;
    private $returnReceivesService;
    /**
     * SalesReturnService constractor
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
        $this->returnReceivesService = new ReturnReceivesService();
    }

    /**
     * logs the activity of sales order
     *
     * @param SaleReturn $salesReturn
     * @param string $type
     * @param string $description
     */
    public function logActivity(SaleReturn $salesReturn, $type, $description)
    {
        $title = 'Sales Return ' . $type;
        $subject_id = $salesReturn->id;
        $subject = 'sales_return';
        $model_name = 'SaleReturn';
        $model_key = $salesReturn->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * sales order status update for invoice and package store and update
     *
     */
    /*public function salesReturnConfirmStatusForInvoiceAndPackage($salesOrderId)
    {
        $salesOrder = SalesOrder::where('id', $salesOrderId)->first();
        if ($salesOrder->status == 'draft') {
            $salesOrder->update([
                'status' => 'confirmed'
            ]);
        }
    }*/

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
     * @return mixed
     */
    public function list($filter, $sortBy, $orderBy, $view, $page, $search = null, $start = null, $end = null, $contactId = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        // $salesReturnPreference = request()->_current_organization_preference['sales_return_policy'];
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $salesReturn = SaleReturn::select('sales_returns.*', 'contacts.display_name as display_name', 'sales_orders.sales_order_no')
            ->leftJoin('sales_orders', 'sales_returns.sale_order_id', '=', 'sales_orders.id')
            ->leftJoin('contacts', 'sales_returns.customer_id', '=', 'contacts.id')
            ->where('sales_returns.organization_id', $organizationId)
            ->where('sales_returns.deleted_at', null)
            ->where('sales_orders.deleted_at', null)
            ->where('contacts.deleted_at', null);
        //$sortBy = ($sortBy == 'contacts.display_name') ? 'display_name' : "sales_returns.".$sortBy;
        //dd($sortBy);
        if($sortBy == 'contacts.display_name') {
            $sortBy = 'display_name';
        }
        elseif($sortBy == 'sales_order_no'){
            $sortBy = 'sales_order_no';
        }
        elseif($sortBy == 'return_quantity') {
            $sortBy = "return_quantity";
        }
        elseif($sortBy == 'return_items') {
            $sortBy = "return_items";
        }
        else {
            $sortBy = "sales_returns.".$sortBy;
        }

        switch ($filter) {
            case 'all':
                if($start && $end){
                    //$today = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone);
                    $salesReturn->where(DB::raw("CONVERT_TZ(sales_return_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(sales_return_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)))
                        ->whereNotIn('sales_return_status',['draft','void']);
                }
                break;
            /*case 'invoiced':
                $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                    ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                    ->groupBy('sales_order_item_details.sales_order_id')
                    ->havingRaw(DB::raw("sum(quantity) = sum(invoiced)"))
                    ->pluck('sales_orders.id')->toArray();
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;*/
            /*case 'not fully invoiced':
                $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                    ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                    ->groupBy('sales_order_item_details.sales_order_id')
                    ->havingRaw(DB::raw("sum(quantity) != sum(invoiced)"))
                    ->pluck('sales_orders.id')->toArray();
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;*/
            /*case 'not fully packed':
                $salesArray = SalesOrderItemDetail::select('sales_orders.id')
                    ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                    ->groupBy('sales_order_item_details.sales_order_id')
                    ->havingRaw(DB::raw("sum(quantity) != sum(packed)"))
                    ->pluck('sales_orders.id')->toArray();
                $salesOrder->whereIn('sales_orders.id', $salesArray)
                    ->where('sales_orders.status', '!=', 'draft')
                    ->where('sales_orders.status', '!=', 'void');
                break;*/
            /*case 'shipped':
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
                $salesOrder->where('sales_orders.backorder_status', 'backordered')
                    ->orWhere('sales_orders.backorder_status', 'partially backordered');
                break;
            case 'dropshipped':
                $salesOrder->where('sales_orders.dropship_status', 'dropshipped')
                    ->orWhere('sales_orders.dropship_status', 'partially dropshipped');
                break;*/
            case 'confirmed':
                $salesReturn->where('sales_returns.sales_return_status', 'confirmed');
                // $salesOrder->where( 'sales_orders.invoice_status','<>', 'invoiced')
                //         ->orWhereNull( 'sales_orders.invoice_status');
                /*if ($salesOrderPreference->invoice && $salesOrderPreference->shipment) {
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
                }*/
                break;
            case 'closed':
                $salesReturn->where('sales_returns.sales_return_status', 'closed');
                /*if ($salesOrderPreference->invoice) {
                    $salesOrder->where('sales_orders.invoice_status', 'invoiced');
                }
                if ($salesOrderPreference->shipment) {
                    $salesOrder->where('sales_orders.shipment_status', 'delivered');
                }*/
                break;
            default:
                $salesReturn->where('sales_returns.sales_return_status', $filter);
        }
        if($salesReturn) {
            $salesReturn->with(['salesReturnDetails' => function ($query) {
                $query->setEagerLoads([]);
            }]);
        }

        if($search) {
            $salesReturn->whereIn('sales_returns.id', SaleReturn::searchIds($search));
        }
        if($contactId){
            $salesReturn->where('sales_returns.customer_id', $contactId);
        }
        //dd($sortBy);
        if($sortBy !== 'return_quantity' && $sortBy !== 'return_items' && $sortBy !== 'sales_returns.sales_return_status'){
            if($search && $sortBy == "sales_returns.created_at") {
                $salesReturn->orderByRaw('CASE
                        WHEN sales_returns.sales_return_no LIKE "'.$search.'%" THEN 1 
                        WHEN sales_returns.sales_return_no LIKE "%'.$search.'%" THEN 2
                        WHEN sales_orders.sales_order_no LIKE "'.$search.'%" THEN 3 
                        WHEN sales_orders.sales_order_no LIKE "%'.$search.'%" THEN 4                     
                        WHEN contacts.display_name LIKE "'.$search.'%" THEN 5
                        WHEN contacts.display_name LIKE "%'.$search.'%" THEN 6                        
                        ELSE 7 
                        END');
            }
            $salesReturn->orderBy($sortBy, $orderBy);

            if ($view) {
                return $salesReturn->paginate($view);
            }
            return $salesReturn->get();
        }else {
            /*if($search && $sortBy == "sales_returns.created_at") {
                $salesReturn->orderByRaw('CASE
                          WHEN sales_returns.sales_return_no LIKE "'.$search.'%" THEN 1 
                          WHEN sales_returns.sales_return_no LIKE "%'.$search.'%" THEN 2
                          WHEN sales_orders.sales_order_no LIKE "'.$search.'%" THEN 3 
                          WHEN sales_orders.sales_order_no LIKE "%'.$search.'%" THEN 4                     
                          WHEN contacts.display_name LIKE "'.$search.'%" THEN 5
                          WHEN contacts.display_name LIKE "%'.$search.'%" THEN 6                        
                          ELSE 7 
                          END');
            }*/
            //dd($sortBy);
            if($sortBy != "return_items"){
              $salesReturn->orderBy($sortBy, $orderBy);
            }

            $salesReturn = $salesReturn->get();
            foreach($salesReturn as $key => $sr){
                if($sr->sales_return_status === 'closed'){
                    $salesReturn[$key]->sales_return_status_new = 'received';
                }else if($sr->sales_return_status === 'receiving'){
                    $salesReturn[$key]->sales_return_status_new = 'prtl received';
                }else{
                    $salesReturn[$key]->sales_return_status_new = $sr->sales_return_status;
                }
            }
            $data = $salesReturn->toArray();
            //dd($data);
            if($sortBy == 'sales_returns.sales_return_status'){
              $sortBy = 'sales_return_status_new';
            }
            $keys = array_column($data, $sortBy);
            //dd($keys);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $data) :
                array_multisort($keys, SORT_ASC, $data);
            return GetCustomPagination($data,$page,$view);
        }

    }

  /**
   * handle Sales Return created
   *
   * @param SaleReturn $salesReturn
   *
   */
  public function handleSaleReturnCreated(SaleReturn $salesReturn, $items)
  {
    //echo "<pre>";
    //var_dump($salesReturn);
    //echo "</ pre>";
    //exit();
    $salesReturnData = SaleReturn::where(["sales_return_no"=>$salesReturn->sales_return_no])->first();
    //echo "<pre>";
    //var_dump($salesReturnData->salesOrder->salesOrderDetails);
    //echo "</ pre>";
    foreach($salesReturnData->salesOrder->salesOrderDetails as $detail){
      foreach($items as $reqItem){
        if($detail->id == $reqItem['sales_order_item_detail_id']){
          //echo "<pre>";
          //var_dump($detail->items->name);
          //echo "</ pre>";
          if($detail->items->inventory_type == 'inventory' && $salesReturnData->add_back_stock === 1)
          {
            //var_dump($detail->items->name."---->Update it");
            if (!StockService::doesStockExist($detail->item_id, $reqItem['targetWarehouseId'])) {
              StockService::createEmptyStock($detail->item_id, $reqItem['targetWarehouseId']);
            }
            StockService::updateStockQuantity(
              $detail->item_id,
              $reqItem['targetWarehouseId'],
              'increment',
              'accounting',
              $reqItem['quantity']
            );
          }
        }
      }
    }
  }

  /**
   * handle Sales Return updated
   *
   * @param SaleReturn $salesReturn
   *
   */
  public function handleSaleReturnUpdated(SaleReturn $salesReturn, $items)
  {
    /*echo "<pre>";
    var_dump($salesReturn);
    echo "</ pre>";
    exit();*/
    $salesReturnData = SaleReturn::where(["sales_return_no"=>$salesReturn->sales_return_no])->first();
    //echo "<pre>";
    //var_dump($salesReturnData->salesOrder->salesOrderDetails);
    //echo "</ pre>";
    foreach($salesReturnData->salesOrder->salesOrderDetails as $detail){
      foreach($items as $reqItem){
        if($detail->id == $reqItem['sales_order_item_detail_id']){
          //echo "<pre>";
          //var_dump($detail->items->name);
          //echo "</ pre>";
          if($detail->items->inventory_type == 'inventory' && $salesReturnData->add_back_stock === 1)
          {
            //var_dump($detail->items->name."---->Update it");
            /*if (StockService::doesStockExist($detail->item_id, $reqItem['oldTargetWarehouseId'])) {
              StockService::updateStockQuantity(
                $detail->item_id,
                $reqItem['oldTargetWarehouseId'],
                'decrement',
                'accounting',
                $reqItem['quantity']
              );
            }*/
            if (!StockService::doesStockExist($detail->item_id, $reqItem['targetWarehouseId'])) {
              StockService::createEmptyStock($detail->item_id, $reqItem['targetWarehouseId']);
            }
            StockService::updateStockQuantity(
              $detail->item_id,
              $reqItem['targetWarehouseId'],
              'increment',
              'accounting',
              $reqItem['quantity']
            );
          }
        }
      }
    }
  }

  /**
   * handle Sales Return deleted
   *
   * @param SaleReturn $salesReturn
   *
   */
  public function handleSaleReturnDetailDeleted(SalesReturnDetails $salesReturnDetail)
  {
    /*echo "<pre>";
    var_dump($salesReturnDetail->items);
    echo "</ pre>";
    exit();*/
    $salesReturnData = SaleReturn::where(["id"=>$salesReturnDetail->sales_return_id])->first();
    //echo "<pre>";
    //var_dump($salesReturnData->salesOrder->salesOrderDetails);
    //echo "</ pre>";
    if($salesReturnDetail->items->inventory_type == 'inventory' && $salesReturnData->add_back_stock === 1)
    {
      //var_dump($detail->items->name."---->Update it");
      $targetWarehouseID = ($salesReturnDetail->target_warehouse_id !== null) ? $salesReturnDetail->target_warehouse_id : $salesReturnDetail->warehouse_id;
      /*if (!StockService::doesStockExist($salesReturnDetail->id, $targetWarehouseID)) {
        StockService::createEmptyStock($detail->id, $targetWarehouseID);
      }*/
      if (StockService::doesStockExist($salesReturnDetail->item_id, $targetWarehouseID)) {
        StockService::updateStockQuantity(
          $salesReturnDetail->item_id,
          $targetWarehouseID,
          'decrement',
          'accounting',
          $salesReturnDetail->quantity
        );
      }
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

        $saleOrder = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)->where('id', $data['sales_order_id'])->exists();
        if(!$saleOrder){
            abort(422, "Sales order not found.");
        }

        $saleOrder = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)->where('id', $data['sales_order_id'])->first();
        if (!$saleOrder) {
            abort(422, "This sales order is not returnable");
        }
        if ($saleOrder->status == 'onhold') {
            abort(422, "cannot create sales return when sales order is onhold");
        }
        if ($saleOrder->status == 'void') {
            abort(422, "cannot create sales return when sales order is void");
        }

        $salesReturnUnique = SaleReturn::where(['organization_id'=>request()->_current_user->current_organization_id, 'sales_return_no'=>$data['sales_return_no']])->first();
        if($salesReturnUnique){
            abort(422, "Sales Return no already exists");
        }

        $salesItemDetails = SalesOrderItemDetail::
        select(
        //DB::raw('(sales_order_item_details.quantity - sales_order_item_details.shipped) AS remaining_quantity'),
            DB::raw('0 AS remaining_quantity'),
            'quantity',
            'warehouse_id',
            'packed',
            'shipped',
            'item_id',
            'dropshipped',
            'backordered',
            'id'
        )
            ->where('sales_order_id', $saleOrder->id)
            ->where('dropshipped', 0)
            ->whereRaw('quantity >= shipped ')
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads(['stocks' => function ($query) {
                            $query->setEagerLoads([]);
                            $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity']);
                        }]);
                        $query->select(['id', 'name', 'sku', 'unit', 'type', 'images', 'inventory_type']);
                    }, 'tax:id,name,rate,authority'
            ])
            ->get();

        $salesItemDetails->each(function ($value, $key) {
            return formatNumber($value->remaining_quantity, 'quantity');
        });

        if ( !count($salesItemDetails)) {
            abort(422, "This Sale Order is not available to add sales return");
        }
        $saleOrder->sales_order_details = $salesItemDetails;

        foreach ($saleOrder->sales_order_details as $key => $detail){
            if($detail->shipped > 0) {
                if($detail->warehouse_id == null){
                    $detail->warehouse_id = $saleOrder->warehouse_id;
                }
                $sale_return = SalesReturnDetails::getSaleReturn(request()->get('_current_user')->current_organization_id, $saleOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                $returnAddedQuantity = 0;
                $remainingQuantity = 0;
                if($sale_return){
                    $all_sale_returns = SalesReturnDetails::getAllSaleReturns(request()->get('_current_user')->current_organization_id, $saleOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                    foreach($all_sale_returns as $ret){
                        $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                    }
                }
                //var_dump($returnAddedQuantity);
                $remainingQuantity = $detail->shipped - $returnAddedQuantity;

                $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                $detail->setAttribute("sale_return", $sale_return);
            }else{
                $saleOrder->sales_order_details->forget($key);
            }
        }
        //var_dump(count($saleOrder->sales_order_details));
        //dd("count dd");
        $maxKey = 0;
        foreach($saleOrder->sales_order_details as $key=>$det){
            if($key > $maxKey){
                $maxKey = $key;
            }
        }

        $forChange = array();
        for($i=0; $i <= $maxKey; $i++){
            if(isset($saleOrder->sales_order_details[$i])){
                $forChange[] = $saleOrder->sales_order_details[$i];
            }else{
                continue;
            }
        }
        $final = array_values($forChange);
        $saleOrder->sales_order_details = $final;
        $InvalidEntry = true;
        foreach ($saleOrder->sales_order_details as $fdetail){
            //var_dump($fdetail->id);
            //echo "fdetail->item_id----->".$fdetail->item_id."---->".$fdetail->warehouse_id."\r\n";
            foreach ($data['items'] as $value){
                //var_dump($value);
                if($value['id'] ==  $fdetail->item_id && $value['sales_order_item_detail_id'] ==  $fdetail->id && $value['warehouse_id'] ==  $fdetail->warehouse_id){
                    //echo "value['quantity'] ---->".$value['id']."---->".$value['warehouse_id']."---->".$fdetail->item_id."------>".$fdetail->shipped."----->".$fdetail->return_quantity_added."----->".$value['quantity']."\r\n";
                    if($fdetail->shipped < $fdetail->return_quantity_added + $value['quantity']){
                        $InvalidEntry = false;
                        break;
                    }
                }else{
                    continue;
                }
            }
            if($InvalidEntry === false){
                break;
            }
        }
        //var_dump($InvalidEntry);
        //exit();
        if($InvalidEntry === false){
            abort(422, "Sales Return Quantity is being to exceed from Shipped Quantity. System is blocking before mess up.");
        }
        //dd($data);
        DB::beginTransaction();
        $salesReturn = SaleReturn::create([
            'sale_order_id' => $data['sales_order_id'],
            'sales_return_no' => $data['sales_return_no'],
            'customer_id' => $data['contact_person'],
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'sales_return_status' => "draft",
            'sales_return_date' => $data['return_date'],
            'add_back_stock' => ($data['back_to_stock'] === true || $data['back_to_stock'] === 1) ? 1 : 0,
            'return_reason' => isset($data['return_note']) ? $data['return_note'] : null,
            'return_reason_description' => isset($data['return_reason_description']) ? $data['return_reason_description'] : null,
            'shipped_id' => $data['shipment_id'],
            'platform_type' => config('app.platform_type'),
        ]);
        if($salesReturn){
            $count = SaleReturn::where(["sales_return_no" =>$salesReturn->sales_return_no, "organization_id" => $salesReturn->organization_id])->count();
            if($count > 1){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $salesReturn->update(['sales_return_no' => $this->getNextSalesReturnNo()]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        foreach ($data['items'] as $value) {
            $salesReturnItemDetail = SalesReturnDetails::create([
                'sale_order_id' => $salesReturn->sale_order_id,
                'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                'sales_return_id' => $salesReturn->id,
                'organization_id' => $salesReturn->organization_id,
                'item_id' => $value['id'],
                'status' => 1,
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'quantity' => $value['quantity'],
                'warehouse_id' => $value['warehouse_id'],
                'target_warehouse_id' => ($value['warehouse_id'] != $value['targetWarehouseId']) ? $value['targetWarehouseId'] : null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        /*if($data['back_to_stock'] === true || $data['back_to_stock'] === 1){
          $this->handleSaleReturnCreated($salesReturn, $data['items']);
        }*/
        DB::commit();
        return $salesReturn;
    }

    /**
     * process item details before store and update
     *
     * @param array $data
     * @return mixed
     */
    /*private function preProcessItems($data)
    {
        // dd($data);
        $itemUniqueTaxIds = array_unique(array_filter(collect($data['items'])->pluck('tax_id')->toArray()));
        $itemIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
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
            $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
            $temp['tax_name'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
            $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
            $temp['tax_amount'] = isset($value['tax_id']) ? ($value['rate'] * $value['quantity'] * $temp['tax_rate']) / 100 : null;
            $temp['discount_item_level'] = isset($value['discount_item_level']) ? $value['discount_item_level'] : null;
            $temp['discount_type'] = isset($value['discount_type']) ? $value['discount_type'] : null;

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
            $temp['amount_without_tax_and_discount'] = $value['rate'] * $value['quantity'];
            $temp['amount'] = $temp['amount_without_tax_and_discount'] + $temp['tax_amount'] - $itemDiscount;
            $salesOrderItems[] = $temp;
            $salesOrderSubtotal += $temp['amount_without_tax_and_discount'];
            $salesOrderSubtotalWithTaxAndDiscount += $temp['amount'];
        }
        $transactionDiscountType = isset($data['discount_type']) ? $data['discount_type'] : null;
        $transactionDiscount = 0;

        switch ($transactionDiscountType) {
            case 'amount':
                $transactionDiscount = isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0;
                break;
            case 'percent':
                $transactionDiscount = isset($data['discount_transaction_level']) ? ($salesOrderSubtotal * $data['discount_transaction_level']) / 100 : 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ? $data['adjustment'] : 0;
        $shippingCharge = isset($data['shipping_charge']) ? $data['shipping_charge'] : 0;
        $total = $salesOrderSubtotalWithTaxAndDiscount - $transactionDiscount + $adjustment + $shippingCharge;
        if ($total < 0) {
            abort(422, "Total cannot be negative.");
        }
        return [
            'salesOrderItems' => $salesOrderItems,
            'total' => $total,
        ];
    }*/

    /**
     * check if the user is sales person or not
     *
     * @return boolean
     */
    /*public function isSalesPerson()
    {
        $currentOrgUser = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('user_id', request()->get('_current_user')->id)
            ->first();
        // dd($currentOrgUser);
        return Role::where('id', $currentOrgUser->role_id)->where('type', 'sales')->exists();
        // return json_encode(Role::where('id', $currentOrgUser->role_id)->where('type', 'sales')->exists());
    }*/

    /**
     * get sales order create data
     *
     * @return mixed
     */
    public function getCreateData()
    {
        //$salesOrderNO = SalesOrder::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
        if (request()->sales_order_id) {
            if (!SalesOrder::where('organization_id', request()->_current_user->current_organization_id)->where('id', request()->sales_order_id)->exists()) {
                abort(422, "Sales order not found.");
            }
            $salesOrder = SalesOrder::select('sales_orders.*', 'contacts.id as contactId', 'contacts.display_name as customer_name', 'shipments.id as shipmentId')
                ->leftJoin('sales_order_item_details', function ($join) {
                    $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                        ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id)
                        ->where('sales_order_item_details.deleted_at', null)
                        ->orderBy('sales_order_item_details.sort_order','asc');
                })
                ->leftJoin('contacts', 'sales_orders.customer_id', '=', 'contacts.id')
                ->where('contacts.contact_type_id', '=', 2)
                ->where('contacts.organization_id', request()->_current_user->current_organization_id)
                ->whereNull('contacts.deleted_at')
                ->leftJoin('shipments', 'sales_orders.id', '=', 'shipments.sales_order_id')
                ->where('shipments.organization_id', request()->_current_user->current_organization_id)
                ->whereIn('shipments.status', ["shipped", "delivered"])
                ->whereNull('shipments.deleted_at')
                ->whereColumn('sales_order_item_details.quantity', '>=', 'sales_order_item_details.shipped')
                ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
                // ->where('sales_orders.status', '!=', 'onhold')
                // ->where('sales_orders.status', '!=', 'void')
                ->whereIn('sales_orders.status', ['confirmed', 'closed'])
                ->where('sales_orders.id', request()->sales_order_id)
                ->whereNull('sales_orders.deleted_at')
                ->first();
            if (!$salesOrder) {
                abort(422, "This sales order is not returnable");
            }
            if ($salesOrder->status == 'onhold') {
                abort(422, "cannot create sales return when sales order is onhold");
            }
            if ($salesOrder->status == 'void') {
                abort(422, "cannot create sales return when sales order is void");
            }
            $salesItemDetails = SalesOrderItemDetail::
            select(
            //DB::raw('(sales_order_item_details.quantity - sales_order_item_details.shipped) AS remaining_quantity'),
                DB::raw('0 AS remaining_quantity'),
                'quantity',
                'warehouse_id',
                'packed',
                'shipped',
                'item_id',
                'dropshipped',
                'backordered',
                'id',
                'sort_order'
            )
                ->where('sales_order_id', request()->sales_order_id)
                ->where('dropshipped', 0)
                ->whereRaw('quantity >= shipped ')
                ->with([
                    'items' =>
                        function ($query) {
                            $query->setEagerLoads(['stocks' => function ($query) {
                                $query->setEagerLoads([]);
                                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity']);
                            }]);
                            $query->select(['id', 'name', 'sku', 'unit', 'type', 'images', 'inventory_type']);
                        }, 'tax:id,name,rate,authority'
                ])
                ->orderBy('sort_order','asc')
                ->get();
            $salesItemDetails->each(function ($value, $key) {
                return formatNumber($value->remaining_quantity, 'quantity');
            });

            if ( !count($salesItemDetails)) {
                abort(422, "No Sale Order available for this sales return");
            }
            $salesOrder->sales_order_details = $salesItemDetails;
            foreach ($salesOrder->sales_order_details as $key => $detail){
                if($detail->shipped > 0) {
                    if($detail->warehouse_id == null){
                        $detail->warehouse_id = $salesOrder->warehouse_id;
                    }
                    $sale_return = SalesReturnDetails::getSaleReturn(request()->get('_current_user')->current_organization_id, $salesOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                    $returnAddedQuantity = 0;
                    $remainingQuantity = 0;
                    if($sale_return){
                        $all_sale_returns = SalesReturnDetails::getAllSaleReturns(request()->get('_current_user')->current_organization_id, $salesOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                        foreach($all_sale_returns as $ret){
                            $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                        }
                    }
                    //var_dump($returnAddedQuantity);
                    $remainingQuantity = $detail->shipped - $returnAddedQuantity;

                    $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                    $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                    $detail->setAttribute("sale_return", $sale_return);
                }else{
                    $salesOrder->sales_order_details->forget($key);
                }
            }
            //dd($salesOrder->sales_order_details);
            //return $salesOrder->sales_order_details;
            $maxKey = 0;
            foreach($salesOrder->sales_order_details as $key=>$det){
                if($key > $maxKey){
                    $maxKey = $key;
                }
            }
            //return array_keys($salesOrder->sales_order_details);
            $forChange = array();
            for($i=0; $i <= $maxKey; $i++){
                if(isset($salesOrder->sales_order_details[$i])){
                  if($salesOrder->sales_order_details[$i]->return_quantity_remaining > 0){
                    $forChange[] = $salesOrder->sales_order_details[$i];
                  }
                }else{
                    continue;
                }
            }
            // var_dump(count($forChange));
            $final = array_values($forChange);
            // var_dump(count($final));
            $salesOrder->sales_order_details = $final;
            return [
                'sales_return_no' => $this->getNextSalesReturnNo(),
                'sales_order' => $salesOrder,
                'warehouse_list' => $this->warehouseService->ActiveList()
            ];
        }
        return $this->salesOrderListForSalesReturn();
    }

    private function getNextSalesReturnNo(){
        $saleReturnNo = SaleReturn::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
        $saleReturnNo = str_pad($saleReturnNo, 6, '0', STR_PAD_LEFT);
//        return request()->get('_current_organization_prefix_preference')['salesreturn']->srFormat.'-'.$saleReturnNo;
        return with(new NumberPreferenceService())->getSalesReturnPreference()->preferences->srFormat.'-'.$saleReturnNo;
    }

    /**
     * sales order list for SalesReturn
     *
     * @return array
     */
    public function salesOrderListForSalesReturn()
    {
        $salesList = SalesOrder::select(
            'sales_orders.id',
            'sales_orders.sales_order_no',
            'sales_orders.discount_level',
            'sales_orders.discount_transaction_level',
            'sales_orders.discount_type',
            'sales_orders.customer_id'
        )
            ->leftJoin('sales_order_item_details', function ($join) {
                $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                    ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id)
                    ->where('sales_order_item_details.deleted_at', null);
            })
            ->leftJoin('shipments', 'sales_orders.id', '=', 'shipments.sales_order_id')
            ->where('shipments.organization_id', request()->_current_user->current_organization_id)
            ->whereIn('shipments.status', ["shipped", "delivered"])
            ->whereNull('shipments.deleted_at')
            ->whereColumn('sales_order_item_details.dropshipped', '!=', 'sales_order_item_details.quantity')
            ->whereColumn('sales_order_item_details.quantity', '>=', 'sales_order_item_details.shipped')
            //->whereColumn('sales_order_item_details.quantity', '>', 'sales_order_item_details.shipped')
            ->whereIn('sales_orders.status', ['confirmed', 'closed'])
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('sales_orders.deleted_at')
            ->distinct()
            ->orderBy('sales_orders.sales_order_no', 'asc')
            ->get();

        $contacts = SalesOrder::select('contacts.id', 'contacts.display_name')
            ->leftJoin('shipments', 'sales_orders.id', '=', 'shipments.sales_order_id')
            ->where('shipments.organization_id', request()->_current_user->current_organization_id)
            ->whereIn('shipments.status', ["shipped", "delivered"])
            ->whereNull('shipments.deleted_at')
            ->leftJoin('contacts', 'sales_orders.customer_id', '=', 'contacts.id')
            ->whereIn('sales_orders.status', ['confirmed', 'closed'])
            ->where('contacts.contact_type_id', '=', 2)
            ->where('contacts.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('contacts.deleted_at')
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('sales_orders.deleted_at')
            ->distinct()
            ->orderBy('contacts.display_name', 'asc')
            ->get();

        foreach($contacts as $contact){
            $sale_orders = array();
            foreach($salesList as $sl){
                if($sl->customer_id == $contact->id){
                    $sale_orders[] = $sl;
                }
            }
            $contact->setAttribute('order_list', $sale_orders);
        }
        $newContacts = [];
        // return contacts which had sales orders list for sales return
        foreach($contacts as $key=>$contact){
            if(count($contact->order_list) > 0){
                $newContacts[] = $contact;
            }
        }
        return [
            'sales_order_list' => $salesList,
            'contacts' => $newContacts
        ];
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
        // $salesReturnPreference = request()->_current_organization_preference['sales_return_policy'];
        $salesReturn = SaleReturn::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->with(['salesReturnDetails'])
            ->get();
        if(count($salesReturn) > 0){
            $saleOrder = SalesOrder::where(['id'=>$salesReturn[0]->sale_order_id, 'organization_id'=>$organizationId])->with(['salesOrderDetails', 'contact'])->first();
            if($saleOrder) {
                $remaining_items = [];
                foreach($saleOrder->salesOrderDetails as $key => $detail){
                    //echo 'key '. $key . ' name ' . $detail->item_name . "\r\n";
                    if($detail->shipped > 0) {
                        if($detail->warehouse_id == null){
                            $detail->warehouse_id = $saleOrder->warehouse_id;
                        }

                        $sale_return = SalesReturnDetails::getSaleReturn($organizationId, $saleOrder->id, $detail->item_id, $detail->warehouse_id, $salesReturn[0]->id, $detail->id);
                        if($sale_return){
                           // echo 'key when find sale return '. $key . ' name ' . $detail->item_name . "\r\n";
                            $returnAddedQuantity = 0;
                            $remainingQuantity = 0;
                            if($sale_return){
                                $all_sale_returns = SalesReturnDetails::getAllSaleReturns($organizationId, $saleOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                                foreach($all_sale_returns as $ret){
                                    $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                                }
                            }
                            //var_dump($returnAddedQuantity);
                            $remainingQuantity = $detail->shipped - $returnAddedQuantity;

                            $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                            $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                            $detail->setAttribute("sale_return", $sale_return);
                        }else{
                            //echo 'key when not find sale return '. $key . ' name ' . $detail->item_name . "\r\n";
                            $all_sale_returns = SalesReturnDetails::getAllSaleReturns($organizationId, $saleOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                            $returnAddedQuantity = 0;
                            $remainingQuantity = 0;
                            if(count($all_sale_returns) > 0){
                                //echo 'key when find in all sale return '. $key . ' name ' . $detail->item_name . "\r\n";
                                foreach($all_sale_returns as $ret){
                                    $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                                }
                                //var_dump($returnAddedQuantity);
                                $remainingQuantity = $detail->shipped - $returnAddedQuantity;
                                if($detail->shipped != $returnAddedQuantity){
                                    $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                                    $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                                    $remaining_items[] = $detail;
                                }
                            }else{
                                $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                                $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                                $remaining_items[] = $detail;
                            }

                            $saleOrder->salesOrderDetails->forget($key);
//                          $saleOrder->sales_order_details->forget($key);
                        }
                    }else{
                        $saleOrder->salesOrderDetails->forget($key);
//                      $saleOrder->sales_order_details->forget($key);
                    }
                }
                $maxKey = 0;
                foreach($saleOrder->salesOrderDetails as $key=>$det){
                    if($key > $maxKey){
                        $maxKey = $key;
                    }
                }
                $forChange = array();
                for($i=0; $i <= $maxKey; $i++){
                    if(isset($saleOrder->salesOrderDetails[$i])){
                        $saleOrder->salesOrderDetails[$i]->sort_order = $saleOrder->salesOrderDetails[$i]->sale_return->sort_order;
                        $forChange[] = $saleOrder->salesOrderDetails[$i];
                    }else{
                        continue;
                    }
                }
                $final = array_values($forChange);
                $keys = array_column($final, 'sort_order');
                array_multisort($keys, SORT_ASC, $final);
                $saleOrder->salesOrderDetails = $final;
                $saleOrder->sales_order_details = $final;
                $saleOrder->remaining_items = $remaining_items;
                $salesReturn[0]->setAttribute("sale_order", $saleOrder);
            }
        }

        if (count($salesReturn) == 0) {
            abort(404, "Sales Return not found.");
        }
        $salesReturn = $this->getReturnItemsWarehouseName($salesReturn);
        $salesReturn[0]->warehouse_list = $this->warehouseService->listByName();
        return $salesReturn;
    }

    /**
     * get data for sales return edit
     *
     * @param integer $id
     * @return mixed
     */
    public function getEditData($id)
    {
        $salesReturn = $this->show($id);
        if ($salesReturn[0]->sales_return_status == 'closed' || $salesReturn[0]->sales_return_status == 'receiving') {
            abort(422, "Sales return cannot be updated when there are transactions.");
        }
        if ($salesReturn[0]->sales_return_status == 'void') {
            abort(422, "Void sales return cannot be edited.");
        }
        //$otherData = $this->salesOrderListForSalesReturn();
        $salesOrder = SalesOrder::where('id', $salesReturn[0]->sale_order_id)->get();
        $contact = Contact::where('id', $salesReturn[0]->customer_id)->get();
        return ([
            'sales_Return' => $salesReturn[0],
            'sales_order_list' => $salesOrder,
            'contacts'=> $contact,
            'warehouse_list' => $this->warehouseService->listByName(),
        ]);
    }

    /**
     * Activity log for invoice
     *
     * @param $saleReturnId
     * @return array
     */
    public function saleReturnActivityLogById($saleReturnId)
    {
        if (!SaleReturn::find($saleReturnId)) {
            abort(422, 'Sales return not found.');
        }
        $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $saleReturnActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $saleReturnId)
            ->where('subject', 'salesReturn')
            ->get();
        $returnReceiveIdsForSaleRetrun = ReturnReceives::withTrashed()
            ->where('sales_return_id', $saleReturnId)
            ->pluck('id')
            ->toArray();
        $returnReceiveActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'ReturnReceives')
            ->whereIn('subject_id', $returnReceiveIdsForSaleRetrun)
            ->get();
        $saleReturnWithReturnReceiveActivities = $saleReturnActivities->merge($returnReceiveActivities);
        return  array_values($saleReturnWithReturnReceiveActivities->sortByDesc('created_at')->all());
    }

    /**
     * get sales order item list
     *
     * @param integer $id
     * @return mixed
     */
    /*public function getSalesReturnItemList($warehouseId)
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
            ->get();
    }*/

    /**
     * update sales Return
     *
     * @param array $data
     * @param integer $salesReturnId
     * @return mixed
     */
    public function update($data, $salesReturnId)
    {
        $oldSalesReturn = SaleReturn::where('id', $salesReturnId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if ($oldSalesReturn->sales_return_status == 'void') {
            abort(422, "Void sales return cannot be edited.");
        }
        $organizationId = request()->_current_user->current_organization_id;

        if($oldSalesReturn){
            $saleOrder = SalesOrder::where(['id'=>$oldSalesReturn->sale_order_id, 'organization_id'=>$organizationId])->with(['salesOrderDetails', 'contact'])->first();
            if($saleOrder) {
                foreach($saleOrder->salesOrderDetails as $key => $detail){
                    if($detail->shipped > 0) {
                        if($detail->warehouse_id == null){
                            $detail->warehouse_id = $saleOrder->warehouse_id;
                        }

                        $sale_return = SalesReturnDetails::getSaleReturn($organizationId, $saleOrder->id, $detail->item_id, $detail->warehouse_id, $oldSalesReturn->id, $detail->id);
                        if($sale_return){
                            $returnAddedQuantity = 0;
                            $remainingQuantity = 0;
                            if($sale_return){
                                $all_sale_returns = SalesReturnDetails::getAllSaleReturns($organizationId, $saleOrder->id, $detail->item_id, $detail->warehouse_id, null, $detail->id);
                                foreach($all_sale_returns as $ret){
                                    $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                                }
                            }
                            //var_dump($returnAddedQuantity);
                            $remainingQuantity = $detail->shipped - $returnAddedQuantity;

                            $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                            $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                            $detail->setAttribute("sale_return", $sale_return);
                        }else{
                            $saleOrder->salesOrderDetails->forget($key);
                        }
                    }else{
                        $saleOrder->salesOrderDetails->forget($key);
                    }
                }

                $maxKey = 0;
                foreach($saleOrder->salesOrderDetails as $key=>$det){
                    if($key > $maxKey){
                        $maxKey = $key;
                    }
                }

                $forChange = array();
                for($i=0; $i <= $maxKey; $i++){
                    if(isset($saleOrder->salesOrderDetails[$i])){
                        $forChange[] = $saleOrder->salesOrderDetails[$i];
                    }else{
                        continue;
                    }
                }
                $final = array_values($forChange);
                $saleOrder->salesOrderDetails = $final;
                //$oldSalesReturn->setAttribute("sale_order", $saleOrder);
            }

            $InvalidEntry = true;
            foreach ($saleOrder->salesOrderDetails as $fdetail){
                foreach ($data['items'] as $value){
                    if($value['id'] ==  $fdetail->item_id && $value['warehouse_id'] ==  $fdetail->warehouse_id){
                        if($fdetail->shipped < $fdetail->return_quantity_added - $fdetail->sale_return->quantity + $value['quantity']){
                            $InvalidEntry = false;
                            break;
                        }
                    }else{
                        continue;
                    }
                }
                if($InvalidEntry === false){
                    break;
                }
            }
            //var_dump($InvalidEntry);
            if($InvalidEntry === false){
                abort(422, "Sales Return Quantity is being to exceed from Shipped Quantity. System is blocking before mess up.");
            }
        }

        //dd($data['items']);
        DB::beginTransaction();
        $salesReturn = $oldSalesReturn->update([
            'sales_return_date' => $data['return_date'],
            'add_back_stock' => ($data['back_to_stock'] === true || $data['back_to_stock'] === 1) ? 1 : 0,
            'return_reason' => isset($data['return_note']) ? $data['return_note'] : null,
            'return_reason_description' => isset($data['return_reason_description']) ? $data['return_reason_description'] : null
        ]);

        $items = SalesReturnDetails::where('sales_return_id', $salesReturnId)->get();
        foreach($items as $item){
            $item->delete();
        }

        foreach ($data['items'] as $value) {
            $salesReturnItemDetail = SalesReturnDetails::create([
                'sale_order_id' => $oldSalesReturn->sale_order_id,
                'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                'sales_return_id' => $oldSalesReturn->id,
                'organization_id' => $oldSalesReturn->organization_id,
                'item_id' => $value['id'],
                'status' => 1,
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'quantity' => $value['quantity'],
                'warehouse_id' => $value['warehouse_id'],
                'target_warehouse_id' => ($value['warehouse_id'] != $value['targetWarehouseId']) ? $value['targetWarehouseId'] : null,
                'platform_type' => config('app.platform_type'),
            ]);
        }
        $salesReturnFinal = SaleReturn::where(['id'=>$oldSalesReturn->id])->first();
        /*if($data['back_to_stock'] === true || $data['back_to_stock'] === 1) {
          $this->handleSaleReturnUpdated($salesReturnFinal, $data['items']);
        }*/
        DB::commit();
        return $oldSalesReturn;
    }

    /**
     * delete sales order
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $salesReturn = SaleReturn::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesReturn) {
            abort(422, "Sales Return not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order cannot be deleted when they have transactions.");
        }*/
        if ($salesReturn->sales_return_status == 'closed' || $salesReturn->sales_return_status == 'receiving' ) {
            abort(422, "Sales return cannot be deleted when they have transactions.");
        }
        if ($salesReturn->sales_return_status != 'closed') {
            DB::beginTransaction();
            /*$returnReceiveDetails = ReturnReceiveDetails::where('sales_return_id', $id)->get();
            if($returnReceiveDetails){
              foreach($returnReceiveDetails as $returnReceiveItem){
                $returnReceiveItem->delete();
              }
            }*/
            $returnReceives = ReturnReceives::where('sales_return_id', $id)->get();
            if($returnReceives){
              foreach ($returnReceives as $returnReceive){
                $this->returnReceivesService->destroy($returnReceive->id);
              }
            }

            SalesReturnDetails::where('sales_return_id', $id)->get()->each(function ($salesReturnItem) {
                $salesReturnItem->delete();
            });
            SaleReturn::find($salesReturn->id)->delete();
            DB::commit();
        }

        return true;
    }

    /**
     * handle sales orders invoice and shipment status
     *
     * @param integer $id
     * @return mixed
     */
    /*public function handleSalesOrderPackageInvoiceAndShipmentStatus($id)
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
    }*/

    /**
     * sales return bulk delete
     *
     * @param array $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        $count = 0;
        DB::beginTransaction();
        foreach ($data['ids'] as $id) {
            $salesReturn = SaleReturn::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            /*if (!$salesOrder || $salesOrder->invoice_status || $salesOrder->package_status ||
                $salesOrder->shipment_status || $salesOrder->backorder_status || $salesOrder->dropship_status) {
                continue;
            }*/
            if ($salesReturn->sales_return_status != 'closed' && $salesReturn->sales_return_status != 'receiving' ) {
                SalesReturnDetails::where('sales_return_id', $id)->get()->each(function ($salesReturnItem) {
                    $salesReturnItem->delete();
                });
                SaleReturn::find($salesReturn->id)->delete();
                $count++;
            }
        }
        DB::commit();
        if($count == 0 ) {
            abort(400, 'Cannot delete Sales Returns that have been Received or PRTL Received.');
        }
        if (count($data['ids']) != $count) {
            return ['message' => 'Successfully deleted your selected Sales Returns that have not Received or PRTL Received. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected Sales Returns.'];
    }

    /**
     * salesreturn mark as void
     *
     * @param integer $id
     * @return boolean
     */
    public function marAsVoid($id)
    {
        $salesReturn = SaleReturn::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesReturn) {
            abort(422, "Sales Return not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order cannot be mark as void when they have transactions.");
        }*/
        if ($salesReturn->sales_return_status == 'confirmed' && $salesReturn->sales_return_status != 'draft'
            && $salesReturn->sales_return_status != 'closed' && $salesReturn->sales_return_status != 'receiving') {
            DB::beginTransaction();
            SaleReturn::find($id)->update([
                'sales_return_status' => 'void'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Sales Return cannot be mark as void.");
        }
    }

    /**
     * salesreturn mark as confirmed
     *
     * @param integer $id
     * @return boolean
     */
    public function markAsConfirmed($id)
    {
        $salesReturn = SaleReturn::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesReturn) {
            abort(422, "Sales Return not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order cannot be mark as confirmed when they have transactions.");
        }*/
        if($salesReturn->sales_return_status == 'confirmed'){
            abort(422, "Sales Return already mark as confirmed.");
        }
        elseif(($salesReturn->sales_return_status == 'draft' || $salesReturn->sales_return_status != 'void')
            && $salesReturn->sales_return_status != 'closed' && $salesReturn->sales_return_status != 'receiving') {
            DB::beginTransaction();
            SaleReturn::find($id)->update([
                'sales_return_status' => 'confirmed'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Sales Return cannot be mark as confirmed.");
        }
    }

    /**
     * Sales return bulk marked as confirmed
     *
     * @param $data
     * @return array
     */
    public function bulkMarkAsConfirmed($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $salesReturn = SaleReturn::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if (in_array($salesReturn->sales_return_status, ['draft'])) {
                SaleReturn::find($id)->update([
                    'sales_return_status' => 'confirmed'
                ]);
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'You can only confirm draft or void Sales Returns.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully confirmed all your selected Sales Returns that are either draft or void. Could not confirm the rest'];
        }
        return ['message' => 'Successfully confirmed all of your selected Sales Returns.'];
    }

    /**
     * salesreturn mark as confirmed
     *
     * @param integer $id
     * @return boolean
     */
    public function convertToDraft($id)
    {
        $salesReturn = SaleReturn::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesReturn) {
            abort(422, "Sales Return not found.");
        }

        if($salesReturn->sales_return_status == 'draft'){
            abort(422, "Sales Return already Draft");
        }
        elseif(($salesReturn->sales_return_status == 'void' || $salesReturn->sales_return_status != 'void')
            && $salesReturn->sales_return_status != 'closed' && $salesReturn->sales_return_status != 'receiving' && $salesReturn->sales_return_status != 'confirmed') {
            DB::beginTransaction();
            SaleReturn::find($id)->update([
                'sales_return_status' => 'draft'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Sales Return cannot convert to draft");
        }
    }
    /**
     * sales order dropship items
     *
     * @param array $data
     * @return mixed
     */
    /*public function dropshipItems($data)
    {
        // return $data;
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
            abort(422, 'Void and closed sales order cannot be dropshipped');
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select('id', 'sales_order_id', 'item_id', 'quantity', 'invoiced', 'packed')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('sales_order_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type', 'images']);
                    }
            ])
            ->get();
        $dropships = BackorderDropship::whereIn('sales_order_id', $array)->get();
        $itemArray = [];
        foreach ($salesOrderItemDetails as $salesDetail) {
            // dd($salesDetail->items['inventory_type']);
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
            }
        }
        if (!count($itemArray)) {
            abort(400, 'Sorry no item left for dropshipment.');
        }
        return [
            'sales_order_list' => collect($itemArray)->groupBy('sales_order_no')
        ];
    }*/

    /**
     * backorer items
     *
     * @param array $data
     * @return mixed
     */
    /*public function backorderItems($data)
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
            abort(422, 'Void and closed sales order cannot be backorder');
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select('id', 'sales_order_id', 'item_id', 'quantity', 'invoiced', 'packed')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('sales_order_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type']);
                    }
            ])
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

    }*/

    /**
     * sales person list
     *
     * @return mixed
     */
    /*public function salesPerson()
    {
        $role = Role::where('type', 'sales')->where('organization_id', request()->_current_user->current_organization_id)->first();
        if ($role) {
            $users = OrganizationUser::where('role_id', $role->id)->with('users')->get();
            $userIds = $users->pluck('user_id')->toArray();
            if (in_array(request()->_current_user->id, $userIds)) {
                return [];
            }
            return $users;
        }
        return [];
    }*/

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
            ->orderBy('display_name', 'asc')
            ->get();
    }

    /**
     * get sales order clone data
     *
     * @param integer $id
     * @return mixed
     */
    /*public function clone($id)
    {
        $salesOrder = $this->show($id);
        if (!$salesOrder) {
            abort(422, 'sales order not found');
        }
        $salesOrderCount = SalesOrder::withTrashed()->where('organization_id', request()->get('_current_user')
                ->current_organization_id)->count() + 1;;
        $salesOrder->sales_order_no = 'SO-' . str_pad($salesOrderCount, 6, '0', STR_PAD_LEFT);
        return ([
            'tax_list' => $this->taxService->list(),
            'sales_person' => $this->salesPerson(),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'preference_list' => [
                'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->list(),
            'customer_list' => $this->customerList(),
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->get(),
            'item_list' => Item::with(['stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
            }])
                ->select('id', 'name', 'sku', 'unit', 'images')
                ->where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'sales_order' => $salesOrder,
        ]);
    }*/

    /**
     * PDF generate
     *
     * @param integer $salesOrderId
     * @param string $type
     * @return mixed
     */
    public function pdf($salesOrderId, $type)
    {
        $salesReturn = $this->show($salesOrderId);
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->first();

        if (count($salesReturn) == 0) {
            abort(422, 'Sales return ID not found');
        };

        if($type === 'pdf') {
            return \PDF::loadView('new-pdf.sales-return-pdf', [
                'salesReturn' => $salesReturn[0]->toArray(),
                'organization' => $organization->toArray()
            ])->download('Sales-return');
        } else {
            return [
                'body' => view('new-pdf.sales-return-pdf')
                    ->with(['salesReturn' => $salesReturn[0]->toArray(),
                        'organization' => $organization->toArray()])->render()
            ];
        }
    }

    /**
     * PDF generate and store
     *
     * @param integer $invoicePaymentRecordId
     * @return mixed
     */
    public function pdfMobile($salesReturnId)
    {
//        run php artisan storage:link (edited)
        $salesReturn = $this->show($salesReturnId);
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->first();

        if (count($salesReturn) == 0) {
            abort(422, 'Sales return ID not found');
        };

        $pdf = \PDF::loadView('new-pdf.sales-return-pdf', [
                'salesReturn' => $salesReturn[0]->toArray(),
                'organization' => $organization->toArray()
            ]);

        $img_name = imagickConversion($pdf,$salesReturn[0]->sales_return_no);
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
        $salesReturn = $this->show($id);

        if (count($salesReturn) == 0) {
            abort(422, 'Sales return ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = $salesReturn[0]->sales_return_no.'_'.$user_id."_".$date;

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
     * @param integer $salesReturnId
     * @return array
     * @throws \Throwable
     */
    public function readyMail($salesReturnId)
    {
        $salesReturn = $this->show($salesReturnId);
        if (!$salesReturn) {
            abort(422, 'Sales Return ID not found');
        };
        $organization = Organization::with('baseCurrency')->where('id',request()->_current_user->current_organization_id)->first();

        $contact = $salesReturn[0]->sale_order->contact;
        $contact->currency = $contact->currency->currency_id > 0 ?
            $contact->currency->symbol : $organization->baseCurrency->symbol;
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->where('email','!=','')
            ->whereNotNull('email')->where('email','!=','')->where('contact_id', $contact->id)->get();
        if($contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        return [
            'email' => $contact->email,
            'subject' => 'Sales Return ' . $salesReturn[0]->sales_return_no . ' from ' . $organization->name,
            'body' => view('emails.salesReturnEmailTemplate')
                ->with(['salesReturn' => $salesReturn[0], 'organization' => $organization, 'contact' => $contact])->render(),
            'defaultFileName' => 'Sales Return - ' . $salesReturn[0]->sales_return_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $salesReturnrId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($salesReturnrId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $salesReturn= SaleReturn::where('id', $salesReturnrId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if ($salesReturn->sales_return_status == 'draft') {
            $salesReturn->sales_return_status = 'confirmed';
            $salesReturn->save();
        }
        //dd($pdfFile);

        //$pdfFile = $this->pdf($salesReturnrId);

        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($salesReturnrId,'pdf');
            $pdfFileName = 'Sales Return - ' . $salesReturn->sales_return_no;
        }
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();

        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;

        foreach ($allEmails as $email){
            $emailStatus = $this->checkEmailService->checkEmail($email);
            if($emailStatus['status']) {
                /*dd(new MailWithPdfAndFiles(
                  $subject,
                  $cc ?: [],
                  str_replace(array('\r\n', '\r', '\n', '\t'), '', $body),
                  $pdfFile,
                  $pdfFileName,
                  $files,
                  $organization
                ));*/
                //Mail::to($email)->send($subject);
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
        //return 'Sent';
    }

    /**
     * sales order invoice list
     *
     * @param integer $id
     * @return array
     */
    /*public function salesOrderInvoiceList($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, 'Sales order not found');
        }
        $salesOrderInvoiceIds = InvoiceItemDetail::where('sales_order_id', $id)->get()->pluck('invoice_id')->toArray();
        return Invoice::whereIn('id', $salesOrderInvoiceIds)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
                },
                'currency'
            ])
            ->orderBy('created_at', 'DESC')
            ->get();
    }*/

    /**
     * sales order package list
     *
     * @param integer $id
     * @return array
     */
    /*public function salesOrderPackageList($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, 'sales order not found');
        }
        $invoiceList = Package::where('organization_id', request()->_current_user->current_organization_id)
            ->where('sales_order_id', $id)
            ->get();
        return $invoiceList;
    }*/

    /**
     * sales order item previous sold price
     *
     * @param integer $id
     * @return object
     */
    /*public function previousSoldPrice($customerId, $itemId)
    {
        $invoice = Invoice::select(
            'invoice_item_details.rate'
        )
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->where('invoice_item_details.item_id', $itemId)
            ->where('invoices.customer_id', $customerId)
            ->orderBy('invoices.created_at', 'desc')
            ->first();
            if($invoice)
            {
                return $invoice->rate;
            }
            else 
            {
                return 0;
            }
    }*/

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
     * Activity log for sales return
     *
     * @param $id
     * @return array
     */
    public function activityLogById($id)
    {
        if (!SaleReturn::find($id)) {
            abort(422, 'Sale Return not found.');
        }
        $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $salesReturnActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $id)
            ->where('subject', 'sales_return')
            ->get();
        $returnReceiveIdsForSalesReturn = ReturnReceives::withTrashed()
            ->where('sales_return_id', $id)
            ->pluck('id')
            ->toArray();
        $returnReceiveActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'return_receives')
            ->whereIn('subject_id', $returnReceiveIdsForSalesReturn)
            ->get();
        $activities = $salesReturnActivities->merge($returnReceiveActivities);
        return array_values($activities->sortByDesc('created_at')->all());
    }

    public function getReturnItemsWarehouseName($return){
        //dd($return[0]->id);
        $return[0]->sale_order->salesReturnDetails = SalesReturnDetails::where(['sale_order_id' => $return[0]->sale_order_id, 'sales_return_id'=>$return[0]->id])->get();
        //$count = 0;
        foreach($return[0]->sale_order->salesReturnDetails as $srd){
          /*$salesOrderDetails = SalesOrderItemDetail::where(['sales_order_id' => $item->sales_order_id, 'item_id' => $pkg->item_id])->first();*/
          $srd->warehouse_name = ($srd->target_warehouse_id !== null) ?
              Warehouse::where('id',$srd->target_warehouse_id)->first()->name : (($srd->warehouse_id) ? Warehouse::where('id',$srd->warehouse_id)->first()->name : 'Untrack Item');
          //$return[0]->sales_return_details[$count]->warehouse_name = $srd->warehouse_name;
          //$return[0]->sale_order->salesReturnDetails[$count]->warehouse_id = $srd->warehouse_name;
          //$count++;
        }
        //dd($return[0]->salesReturnDetails);
        return $return;
    }

}
