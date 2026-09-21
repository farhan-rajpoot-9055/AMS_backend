<?php

namespace App\Services\SalesReturn;

use App\Mail\MailTemplate;
use App\Mail\MailWithPdfAndFiles;
use App\Models\Contact\ContactPerson;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditNoteDetails;
use App\Services\ActivityLogService;
use App\Services\Ecom\EcomService;
use App\Services\EmailCheckService;
use App\Services\NumberPreferenceService;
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
use App\Services\Stock\StockService;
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

class ReturnReceivesService
{
    private $activityLogService;
    private $taxService;
    private $preferenceService;
    private $warehouseService;
    private $contactService;
    private $itemService;
    private $checkEmailService;
    // private $ecomService;

    /**
     * ReturnReceivesService constractor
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
        // $this->ecomService = new EcomService();
    }

    /**
     * logs the activity of return receives
     *
     * @param ReturnReceives $returnReceive
     * @param string $type
     * @param string $description
     */
    public function logActivity(ReturnReceives $returnReceive, $type, $description)
    {
        $title = 'Return Receives ' . $type;
        $subject_id = $returnReceive->id;
        $subject = 'return_receives';
        $model_name = 'ReturnReceives';
        $model_key = $returnReceive->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * return receives status update for invoice and package store and update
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
     * @param $search
     * @return mixed
     */
    public function list($filter, $sortBy, $orderBy, $view, $search = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        // $salesReturnPreference = request()->_current_organization_preference['sales_return_policy'];
        $salesReturn = SaleReturn::select('sales_returns.*', 'contacts.display_name')
            ->leftJoin('sales_orders', 'sales_returns.sale_order_id', '=', 'sales_orders.id')
            ->leftJoin('contacts', 'sales_returns.customer_id', '=', 'contacts.id')
            ->where('sales_returns.organization_id', $organizationId)
            ->where('sales_returns.deleted_at', null)
            ->where('sales_orders.deleted_at', null)
            ->where('contacts.deleted_at', null);
        $sortBy = "sales_returns.".$sortBy;

        switch ($filter) {
            case 'all':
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
        $salesReturn->orderBy($sortBy, $orderBy);

        if($search) {
            $salesReturn->whereIn('sales_returns.id', SaleReturn::searchIds($search));
        }
        if ($view) {
            return $salesReturn->paginate($view);
        }
        return $salesReturn->get();
    }

    /**
     * create return receives
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $userId = request()->get('_current_user')->id;

        if (!SaleReturn::where('organization_id', $organizationId)->where('id', $data['sales_return_id'])->exists()) {
            abort(422, "Sales Return not found.");
        }
        /*foreach ($data['items'] as $value) {
            var_dump($value['warehouse_id']);
        }
        dd("Testiinng");*/

        $salesReturn = SaleReturn::where([
          'organization_id'=>request()->_current_user->current_organization_id,
          'id'=>$data['sales_return_id'],
          'deleted_at'=>null
        ])
          ->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving'])
          ->with(['salesReturnDetails'])
          ->with(['returnReceives'])
          ->first();

        if (!$salesReturn) {
          abort(422, "This Sales Return is not receivable");
        }
        if ($salesReturn->sales_return_status == 'closed') {
          abort(422, "Can not create return receive when sales return is closed");
        }
        if ($salesReturn->sales_return_status == 'void') {
          abort(422, "Can not create return receive when sales return is void");
        }

        $returnReceiveUnique = ReturnReceives::where(['organization_id'=>$organizationId, 'return_receives_no'=>$data['return_receives_no']])->first();
        if($returnReceiveUnique){
          abort(422, "Return Receives no already exists");
        }

        foreach ($salesReturn->salesReturnDetails as $key => $detail){
            $wareHouseId = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
            $field = ($detail->target_warehouse_id != null) ? 'target_warehouse_id' : 'warehouse_id';
            if($detail->quantity > 0){
                $return_receive = ReturnReceiveDetails::getReturnReceiveDetail(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, null, $detail->sales_order_item_detail_id, $field);
                //var_dump($return_receive);
                if($return_receive){
                    $receivedQuantity = 0;
                    $remainingReceived = 0;
                    $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, null, $detail->sales_order_item_detail_id,$field);
                    foreach($all_return_receives as $ret){
                        $receivedQuantity = $receivedQuantity + $ret->quantity;
                    }
                    $remainingReceived = $detail->quantity - $receivedQuantity;
                    $detail->setAttribute("received_quantity", $receivedQuantity);
                    $detail->setAttribute("remaining_quantity", $remainingReceived);
                    //var_dump($receivedQuantity);
                    //var_dump($remainingReceived);
                    //dd($detail);
                }else{
                    $receivedQuantity = 0;
                    $remainingReceived = $detail->quantity;
                    $detail->setAttribute("received_quantity", $receivedQuantity);
                    $detail->setAttribute("remaining_quantity", $remainingReceived);
                    //$salesReturn->salesReturnDetails->forget($key);
                }
            }else{
                continue;
            }
        }

        $InvalidEntry = true;
        foreach ($salesReturn->salesReturnDetails as $fdetail){
            foreach ($data['items'] as $value){
                if($value['item_id'] ==  $fdetail->item_id  && $value['warehouse_id'] ==  $fdetail->warehouse_id && $value['sales_order_item_detail_id'] ==  $fdetail->sales_order_item_detail_id){
                    if($fdetail->quantity < $fdetail->received_quantity + $value['quantity']){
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
            abort(422, "Return Receive Quantity is being to exceed from Sales Return Quantity. System is blocking before mess up.");
        }
        //dd($salesReturn->salesReturnDetails);
        //dd($data['items']);
        DB::beginTransaction();
        $returnReceives = ReturnReceives::create([
            'sale_order_id' => $data['sale_order_id'],
            'sales_return_id' => $data['sales_return_id'],
            'return_receives_no' => $data['return_receives_no'],
            'customer_id' => $data['customer_id'],
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'return_receive_status' => "draft",
            'return_receive_date' => $data['return_receive_date'],
            'platform_type' => config('app.platform_type'),
        ]);
        if($returnReceives){
            $count = ReturnReceives::where(["return_receives_no" => $returnReceives->return_receives_no, "organization_id" => $returnReceives->organization_id])->count();
            if($count > 1){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $returnReceives->update(['return_receives_no' => $this->getNextReturnReceiveNo()]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        foreach ($data['items'] as $value) {
            if($value['quantity'] > 0){
                $targetWarehouseId = null;
                if(isset($value['target_warehouse_id'])){
                    $targetWarehouseId = ($value['warehouse_id'] != $value['target_warehouse_id']) ? $value['target_warehouse_id']: null;
                }
                $returnReceiveItemDetail = ReturnReceiveDetails::create([
                    'sale_order_id' => $returnReceives->sale_order_id,
                    'return_receive_id' => $returnReceives->id,
                    'sales_return_id' => $returnReceives->sales_return_id,
                    'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                    'organization_id' => $returnReceives->organization_id,
                    'item_id' => $value['item_id'],
                    'warehouse_id' => $value['warehouse_id'],
                    'target_warehouse_id' => $targetWarehouseId,
                    'status' => 1,
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                    'quantity' => $value['quantity'],
                    'damaged_reason' => isset($data['damaged_reason']) ? $data['damaged_reason'] : null,
                    'platform_type' => config('app.platform_type'),
                ]);
            }else {
                continue;
            }

        }

        if($salesReturn->sales_return_status != "closed" && $salesReturn->sales_return_status != "void"){
            $sr_quantity = 0;
            $rr_quantity = 0;
            foreach ($salesReturn->salesReturnDetails as $fdetail){
                $sr_quantity = $sr_quantity + $fdetail->quantity;
            }

            foreach ($salesReturn->salesReturnDetails as $fdetail) {
                $targetWarehouse = ($fdetail->target_warehouse_id !== null) ? $fdetail->target_warehouse_id : $fdetail->warehouse_id;
                $fieldName = ($fdetail->target_warehouse_id !== null) ? 'target_warehouse_id' : 'warehouse_id';
                $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id,
                    $salesReturn->id, $fdetail->item_id, $targetWarehouse, null, $fdetail->sales_order_item_detail_id, $fieldName);
                if(count($all_return_receives) > 0) {
                    foreach ($all_return_receives as $rdetail) {
                        $rr_quantity = $rr_quantity + $rdetail->quantity;
                    }
                }
            }
//            var_dump("sr_quantity---->".$sr_quantity);
//            var_dump("rr_quantity---->".$rr_quantity);
            //dd("testing");
            if($salesReturn->add_back_stock == 1){
                foreach ($data['items'] as $item){
                    foreach ($salesReturn->salesReturnDetails as $salesReturnDetail){
                        $warehouse = ($salesReturnDetail->target_warehouse_id !== null) ? $salesReturnDetail->target_warehouse_id : $salesReturnDetail->warehouse_id;
                        $arrayField = ($salesReturnDetail->target_warehouse_id !== null) ? 'target_warehouse_id' : 'warehouse_id';
                        //dd($warehouse,$item);
                        if($salesReturnDetail->item_id == $item['item_id'] && $warehouse == $item[$arrayField] && $salesReturnDetail->sales_order_item_detail_id == $item['sales_order_item_detail_id']) {
                            $this->updateStockQuantity($salesReturnDetail->organization_id, $warehouse, 'increment',
                                $item['item_id'] , $item['quantity'], $userId);
                        }
                    }
                }
            }

            if($sr_quantity != 0 && $rr_quantity != 0){
                if($sr_quantity == $rr_quantity){
                    $salesReturn->sales_return_status = 'closed';
                    $salesReturn->save();
                }else{
                    if($salesReturn->sales_return_status != "receiving"){
                        $salesReturn->sales_return_status = 'receiving';
                        $salesReturn->save();
                    }
                }
            }


        }

        DB::commit();
        return $returnReceives;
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
            abort(422, "Total can not be negative.");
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
     * get return receives create data
     *
     * @return mixed
     */
    public function getCreateData()
    {
        if (request()->sales_return_id) {
            if (!SaleReturn::where('organization_id', request()->_current_user->current_organization_id)->where('id', request()->sales_return_id)->exists()) {
              abort(422, "Sales Return not found.");
            }

            $salesReturn = SaleReturn::where([
                    'organization_id'=>request()->_current_user->current_organization_id,
                    'id'=>request()->sales_return_id,
                    'deleted_at'=>null
                ])
                ->whereIn('sales_return_status', ['draft', 'confirmed', 'void', 'receiving', 'closed'])
                ->with(['salesReturnDetails'])
                ->with(['returnReceives'])
                ->first();

            if (!$salesReturn) {
                abort(422, "This Sales Return is not receivable");
            }
            /*if ($salesReturn->sales_return_status == 'closed') {
                abort(422, "Can not create return receive when sales return is closed");
            }*/
            /*if ($salesReturn->sales_return_status == 'void') {
                abort(422, "Can not create return receive when sales return is void");
            }*/

            foreach ($salesReturn->salesReturnDetails as $key => $detail){
                if($detail->quantity > 0){
                    $targetWarehouse = ($detail->target_warehouse_id !== null) ? $detail->target_warehouse_id : $detail->warehouse_id;
                    $field = ($detail->target_warehouse_id != null) ? 'target_warehouse_id' : 'warehouse_id';
                    $return_receive = ReturnReceiveDetails::getReturnReceiveDetail(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $targetWarehouse, null, $detail->sales_order_item_detail_id, $field);
                    //var_dump($return_receive);
                    if($return_receive){
                        $receivedQuantity = 0;
                        $remainingReceived = 0;
                        $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $targetWarehouse, null, $detail->sales_order_item_detail_id, $field);
                        foreach($all_return_receives as $ret){
                            $receivedQuantity = $receivedQuantity + $ret->quantity;
                        }
                        $remainingReceived = $detail->quantity - $receivedQuantity;
                        $detail->setAttribute("received_quantity", $receivedQuantity);
                        $detail->setAttribute("remaining_quantity", $remainingReceived);
                        //var_dump($receivedQuantity);
                        //var_dump($remainingReceived);
                        //dd($detail);
                    }else{
                        $receivedQuantity = 0;
                        $remainingReceived = $detail->quantity;
                        $detail->setAttribute("received_quantity", $receivedQuantity);
                        $detail->setAttribute("remaining_quantity", $remainingReceived);
                        //$salesReturn->salesReturnDetails->forget($key);
                    }
                }/*else{
                    $salesReturn->salesReturnDetails->forget($key);
                }*/
            }
            return [
                'return_receive_no' => $this->getNextReturnReceiveNo(),
                'sales_return' => $salesReturn,
                'warehouse_list' => $this->warehouseService->listByName()
            ];
        }
    }

    private function getNextReturnReceiveNo(){
        $returnReceiveNo = ReturnReceives::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
        $returnReceiveNo = str_pad($returnReceiveNo, 6, '0', STR_PAD_LEFT);
//        return request()->get('_current_organization_prefix_preference')['returnreceive']->rrFormat.'-'.$returnReceiveNo;
        return with(new NumberPreferenceService())->getReturnReceivePreference()->preferences->rrFormat.'-'.$returnReceiveNo;
    }

    /**
     * return receives list for Sales Return
     *
     * @return array
     */
    /*public function salesReturnsList()
    {
        $salesReturnList = SaleReturn::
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
            ->whereIn('sales_orders.status', ['confirmed', 'closed'])
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('sales_orders.deleted_at')
            ->distinct()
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

        return [
            'sales_order_list' => $salesList,
            'contacts' => $contacts
        ];
    }*/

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

        $returnReceive = ReturnReceives::where(['organization_id'=>$organizationId, 'deleted_at'=>null])
            ->where('id', $id)
            ->whereIn('return_receive_status', ['draft', 'received'])
            ->with(['returnReceivesDetails'])
            ->get();

        $salesReturn = null;

        if(count($returnReceive) > 0){
            $salesReturn = SaleReturn::where([
                'organization_id'=>request()->_current_user->current_organization_id,
                'id'=>$returnReceive[0]->sales_return_id,
                'deleted_at'=>null
            ])
                ->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving', 'closed'])
                ->with(['salesReturnDetails'])
                ->with(['returnReceives'])
                ->first();
            $salesReturn->setAttribute("returnReceives", $returnReceive);

            foreach ($salesReturn->salesReturnDetails as $key => $detail){
                if($detail->quantity > 0){
                    $targetWarehouse = ($detail->target_warehouse_id != null && $detail->target_warehouse_id != $detail->warehouse_id) ? $detail->target_warehouse_id : $detail->warehouse_id;
                    $field = ($detail->target_warehouse_id != null && $detail->target_warehouse_id != $detail->warehouse_id) ? 'target_warehouse_id' : 'warehouse_id';
                    $return_receive = ReturnReceiveDetails::getReturnReceiveDetail(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $targetWarehouse, $id, $detail->sales_order_item_detail_id, $field);
                    if($return_receive){
                        //var_dump($return_receive->id);
                        //var_dump($detail->item_id);
                        $receivedQuantity = 0;
                        $remainingReceived = 0;
                        $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $targetWarehouse, null, $detail->sales_order_item_detail_id, $field);
                        $current_return_receive = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $targetWarehouse, $id, $detail->sales_order_item_detail_id, $field);
                        //var_dump($current_return_receive);
                        foreach($all_return_receives as $ret){
                            $receivedQuantity = $receivedQuantity + $ret->quantity;
                        }
                        $remainingReceived = $detail->quantity - $receivedQuantity;
                        $detail->setAttribute("received_quantity", $receivedQuantity);
                        $detail->setAttribute("remaining_quantity", $remainingReceived);
                        if(isset($current_return_receive[0]->quantity)){
                            $detail->setAttribute("current_quantity", $current_return_receive[0]->quantity);
                        }else{
                            $detail->setAttribute("current_quantity", 0);
                        }
                        //var_dump($receivedQuantity);
                        //var_dump($remainingReceived);
                        //dd($detail);
                    }else{
                        $salesReturn->salesReturnDetails->forget($key);
                    }
                }else{
                    $salesReturn->salesReturnDetails->forget($key);
                }
            }

            $maxKey = 0;
            foreach($salesReturn->salesReturnDetails as $key=>$det){
                if($key > $maxKey){
                    $maxKey = $key;
                }
            }

            $forChange = array();
            for($i=0; $i <= $maxKey; $i++){
                if(isset($salesReturn->salesReturnDetails[$i])){
                    $forChange[] = $salesReturn->salesReturnDetails[$i];
                }else{
                    continue;
                }
            }
            $final = array_values($forChange);
            $salesReturn->salesReturnDetails = $final;
        }
        //dd("Testing");
        if (count($returnReceive) == 0) {
            abort(404, "Return Receives not found.");
        }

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
        /*if ( $salesOrder->invoice_status || $salesOrder->package_status){
            abort(422, "Sales order can not be updated when there are transactions.");
        }
        if ($salesOrder->dropship_status != null) {
            abort(422, "Dropshipped return receives can not be edited.");
        }
        if ($salesOrder->status == 'onhold') {
            abort(422, "Onhold return receives can not be edited.");
        }*/
        if ($salesReturn->sales_return_status == 'void') {
            abort(422, "Void Sale Return can not be edited.");
        }

        return ([
            'warehouse_list' => $this->warehouseService->listByName(),
            'sales_Return' => $salesReturn,
        ]);
    }

    /**
     * get data for sales return view
     *
     * @param integer $id
     * @return mixed
     */
    public function getViewData($id)
    {
        $salesReturn = $this->show($id);
        return ([
            'warehouse_list' => $this->warehouseService->listByName(),
            'sales_Return' => $salesReturn,
        ]);
    }

    public function getAllViewDataWithSaleReturn()
    {
      if (request()->sales_return_id) {
        if (!SaleReturn::where('organization_id', request()->_current_user->current_organization_id)->where('id', request()->sales_return_id)->exists()) {
          abort(422, "Sales Return not found.");
        }

        $salesReturn = SaleReturn::where([
          'organization_id'=>request()->_current_user->current_organization_id,
          'id'=>request()->sales_return_id,
          'deleted_at'=>null
        ])
          ->whereIn('sales_return_status', ['draft', 'confirmed', 'void', 'receiving', 'closed'])
          ->with(['salesReturnDetails'])
          ->with(['returnReceives'])
          ->first();

        if (!$salesReturn) {
          abort(422, "This Sales Return is not receivable");
        }
        /*if ($salesReturn->sales_return_status == 'closed') {
            abort(422, "Can not create return receive when sales return is closed");
        }*/
        /*if ($salesReturn->sales_return_status == 'void') {
            abort(422, "Can not create return receive when sales return is void");
        }*/

        foreach ($salesReturn->salesReturnDetails as $key => $detail){
          if($detail->quantity > 0){
              $wareHouseId = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
              $field = ($detail->target_warehouse_id != null) ? 'target_warehouse_id' : 'warehouse_id';
            $return_receive = ReturnReceiveDetails::getReturnReceiveDetail(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, null, $detail->sales_order_item_detail_id, $field);
            //var_dump($return_receive);
            if($return_receive){
              $receivedQuantity = 0;
              $remainingReceived = 0;

              $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, null, $detail->sales_order_item_detail_id, $field);
              foreach($all_return_receives as $ret){
                $receivedQuantity = $receivedQuantity + $ret->quantity;
              }
              $remainingReceived = $detail->quantity - $receivedQuantity;
              $detail->setAttribute("received_quantity", $receivedQuantity);
              $detail->setAttribute("remaining_quantity", $remainingReceived);
              //var_dump($receivedQuantity);
              //var_dump($remainingReceived);
              //dd($detail);
            }else{
              $receivedQuantity = 0;
              $remainingReceived = $detail->quantity;
              $detail->setAttribute("received_quantity", $receivedQuantity);
              $detail->setAttribute("remaining_quantity", $remainingReceived);
              //$salesReturn->salesReturnDetails->forget($key);
            }
          }/*else{
                      $salesReturn->salesReturnDetails->forget($key);
                  }*/
        }

        return [
          'return_receive_no' => $this->getNextReturnReceiveNo(),
          'sales_return' => $salesReturn,
          'warehouse_list' => $this->warehouseService->listByName()
        ];
      }
    }



    /**
     * Updates stock quantity
     *
     * @param $itemId
     * @param $warehouseId
     * @param $adjustmentType
     * @param $org_id
     * @param $adjustedQuantity
     * @param $userId
     */
    public function updateStockQuantity($org_id, $warehouseId, $adjustmentType,  $itemId, $adjustedQuantity, $userId)
    {
        //var_dump($adjustedQuantity);
        $stock = Stock::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('organization_id', $org_id)
            ->first();
        if($stock != null){
            if ($adjustmentType == 'increment') {
                $stock->update([
                    'physical_quantity' =>  $stock->physical_quantity + $adjustedQuantity,
                    //'accounting_quantity' => $stock->accounting_quantity + $adjustedQuantity
                ]);
            }else if ($adjustmentType == 'decrement') {
                $stock->update([
                    'physical_quantity' => $stock->physical_quantity - $adjustedQuantity ,
                    //'accounting_quantity' => $stock->accounting_quantity - $adjustedQuantity
                ]);
            }
        }
        else{
            // when targeted ware house has no item in stock then create stock first and $adjustmentType in stock
            with(new StockService())->createEmptyStock($itemId,$warehouseId,$org_id);
            $stock = Stock::where('item_id', $itemId)
                ->where('warehouse_id', $warehouseId)
                ->where('organization_id', $org_id)
                ->first();
            if($stock){
                if ($adjustmentType == 'increment') {
                    $stock->update([
                        'physical_quantity' =>  $stock->physical_quantity + $adjustedQuantity,
                        //'accounting_quantity' => $stock->accounting_quantity + $adjustedQuantity
                    ]);
                }else if ($adjustmentType == 'decrement') {
                    $stock->update([
                        'physical_quantity' => $stock->physical_quantity - $adjustedQuantity ,
                        //'accounting_quantity' => $stock->accounting_quantity - $adjustedQuantity
                    ]);
                }
            }
        }
        Item::updateItemAvailableForSaleStock($itemId,$adjustedQuantity,$adjustmentType);
        // $this->ecomService->updateItemStockOnWocomFromSalesReturn($itemId,$org_id,$userId,$adjustmentType);
        // $this->ecomService->updateItemStockOnShopifyFromSalesReturn($itemId,$org_id,$userId,$adjustmentType);
    }

    /**
     * get return receives item list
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
     * update return receive
     *
     * @param array $data
     * @param integer $returnReceivesId
     * @return mixed
     */
    public function update($data, $returnReceivesId)
    {
        $oldReturnReceive = ReturnReceives::where('id', $returnReceivesId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if ($oldReturnReceive->return_receive_status == 'void') {
            abort(422, "Void Return Receives can not be edited.");
        }
        $organizationId = request()->_current_user->current_organization_id;

        $returnReceive = ReturnReceives::where([
            'organization_id'=>request()->_current_user->current_organization_id,
            'deleted_at'=>null
        ])
            ->where('id', $returnReceivesId)
            ->whereIn('return_receive_status', ['draft', 'received'])
            ->with(['returnReceivesDetails'])
            ->get();

        $oldsalesReturn = null;

        if(count($returnReceive) > 0){
            $oldsalesReturn = SaleReturn::where([
              'organization_id'=>request()->_current_user->current_organization_id,
              'id'=>$returnReceive[0]->sales_return_id,
              'deleted_at'=>null
            ])
              ->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving'])
              ->first();

            $salesReturn = SaleReturn::where([
                'organization_id'=>request()->_current_user->current_organization_id,
                'id'=>$returnReceive[0]->sales_return_id,
                'deleted_at'=>null
            ])
                ->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving'])
                ->with(['salesReturnDetails'])
                ->with(['returnReceives'])
                ->first();
            $salesReturn->setAttribute("returnReceives", $returnReceive);



            foreach ($salesReturn->salesReturnDetails as $key => $detail){
                if($detail->quantity > 0){
                    $wareHouseId = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
                    $field = ($detail->target_warehouse_id != null) ? 'target_warehouse_id' : 'warehouse_id';
                    $return_receive = ReturnReceiveDetails::getReturnReceiveDetail(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, $returnReceivesId, $detail->sales_order_item_detail_id, $field);
                    //var_dump($return_receive);
                    if($return_receive){
                        $receivedQuantity = 0;
                        $remainingReceived = 0;

                        $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, null, $detail->sales_order_item_detail_id, $field);
                        $current_return_receive = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $wareHouseId, $returnReceivesId, $detail->sales_order_item_detail_id, $field);
                        foreach($all_return_receives as $ret){
                            $receivedQuantity = $receivedQuantity + $ret->quantity;
                        }
                        $remainingReceived = $detail->quantity - $receivedQuantity;
                        $detail->setAttribute("received_quantity", $receivedQuantity);
                        $detail->setAttribute("remaining_quantity", $remainingReceived);
                        $detail->setAttribute("current_rr", $current_return_receive);
                        //var_dump($receivedQuantity);
                        //var_dump($remainingReceived);
                        //dd($detail);
                    }else{
                        $salesReturn->salesReturnDetails->forget($key);
                    }
                }else{
                    $salesReturn->salesReturnDetails->forget($key);
                }
            }

            $maxKey = 0;
            foreach($salesReturn->salesReturnDetails as $key=>$det){
                if($key > $maxKey){
                    $maxKey = $key;
                }
            }

            $forChange = array();
            for($i=0; $i <= $maxKey; $i++){
                if(isset($salesReturn->salesReturnDetails[$i])){
                    $forChange[] = $salesReturn->salesReturnDetails[$i];
                }else{
                    continue;
                }
            }
            $final = array_values($forChange);
            $salesReturn->salesReturnDetails = $final;

            $InvalidEntry = true;

            foreach ($salesReturn->salesReturnDetails as $fdetail){
                foreach ($data['items'] as $value){
                    if($value['item_id'] ==  $fdetail->item_id  && $value['warehouse_id'] ==  $fdetail->warehouse_id){
                        if(isset($fdetail->current_rr[0]->quantity)){
                            if($fdetail->quantity < $fdetail->received_quantity - $fdetail->current_rr[0]->quantity + $value['quantity']){
                                $InvalidEntry = false;
                                break;
                            }
                        }/*else if($fdetail->quantity < $fdetail->received_quantity + $value['quantity']){
                            $InvalidEntry = false;
                            break;
                        }*/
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
                abort(422, "Return Receive Quantity is being to exceed from Sales Return Quantity. System is blocking before mess up.");
            }
        }

        DB::beginTransaction();
        $oldReturnReceive->update([
            'return_receive_date' => $data['return_receive_date'],
            //'updated_at' => date('Y-m-d H:i:s')
        ]);

        $items = ReturnReceiveDetails::where('return_receive_id', $returnReceivesId)->get();
        foreach($items as $item){
            if($salesReturn->add_back_stock == 1){
                foreach ($salesReturn->salesReturnDetails as $salesReturnDetail){
                    if($salesReturnDetail->item_id == $item->item_id && $salesReturnDetail->warehouse_id == $item->warehouse_id) {
                        $this->updateStockQuantity($salesReturnDetail->organization_id, $salesReturnDetail->warehouse_id,
                            'decrement' , $item->item_id , $item->quantity ,request()->_current_user->id);
                    }
                }
            }
            $item->delete();
        }

        foreach ($data['items'] as $value) {
            if($value['quantity'] > 0) {
                $targetWarehouseId = null;
                if (isset($value['target_warehouse_id'])) {
                    $targetWarehouseId = ($value['warehouse_id'] != $value['target_warehouse_id']) ? $value['target_warehouse_id'] : null;
                }
                $salesReturnItemDetail = ReturnReceiveDetails::create([
                    'sale_order_id' => $oldReturnReceive->sale_order_id,
                    'return_receive_id' => $oldReturnReceive->id,
                    'sales_return_id' => $oldReturnReceive->sales_return_id,
                    'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                    'organization_id' => $oldReturnReceive->organization_id,
                    'item_id' => $value['item_id'],
                    'warehouse_id' => $value['warehouse_id'],
                    'target_warehouse_id' => $targetWarehouseId,
                    'status' => 1,
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                    'quantity' => $value['quantity'],
                    'platform_type' => config('app.platform_type'),
                ]);

                if ($salesReturn->add_back_stock == 1) {
                    foreach ($salesReturn->salesReturnDetails as $salesReturnDetail) {
                        if ($salesReturnDetail->item_id == $item['item_id'] && $salesReturnDetail->warehouse_id == $item['warehouse_id']) {
                            $this->updateStockQuantity($salesReturnDetail->organization_id, $salesReturnDetail->warehouse_id,
                                'increment', $value['item_id'], $value['quantity'],request()->_current_user->id);
                        }
                    }
                }
            }
        }

        if($salesReturn->sales_return_status != "void"){
            $sr_quantity = 0;
            $rr_quantity = 0;
            foreach ($salesReturn->salesReturnDetails as $fdetail){
                $sr_quantity = $sr_quantity + $fdetail->quantity;
            }

            foreach ($salesReturn->salesReturnDetails as $fdetail) {
                $wareHouseId = ($fdetail->target_warehouse_id != null) ? $fdetail->target_warehouse_id : $fdetail->warehouse_id;
                $field = ($fdetail->target_warehouse_id != null) ? 'target_warehouse_id' : 'warehouse_id';
                $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $fdetail->item_id, $wareHouseId, null, $detail->sales_order_item_detail_id, $field);
                if(count($all_return_receives) > 0) {
                    foreach ($all_return_receives as $rdetail) {
                      $rr_quantity = $rr_quantity + $rdetail->quantity;
                    }
                }
            }
            if($sr_quantity != 0 && $rr_quantity == 0) {
                $oldsalesReturn->sales_return_status = 'confirmed';
                $oldsalesReturn->save();
            }else if($sr_quantity != 0 && $rr_quantity < $sr_quantity && $rr_quantity != 0){
                $oldsalesReturn->sales_return_status = 'receiving';
                $oldsalesReturn->save();
            }else if($sr_quantity == $rr_quantity && $sr_quantity != 0 && $rr_quantity != 0){
                $oldsalesReturn->sales_return_status = 'closed';
                $oldsalesReturn->save();
            }
        }
        $this->activityLogService->store
        ('Return Receive updated',
            'updated',
            $oldReturnReceive->id,
            'return_receives',
            'Return Receive ' . $oldReturnReceive->return_receives_no . ' updated',
            'ReturnReceives',
            $oldReturnReceive->customer_id);
        DB::commit();
        return $oldReturnReceive;
    }

    /**
     * delete return receives
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $returnReceive = ReturnReceives::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$returnReceive) {
            abort(422, "Return Receive not found.");
        }
        $returnReceiveOld = $returnReceive;

        $credit = CreditNoteDetails::where(['organization_id' => request()->_current_user->current_organization_id, 'return_receive_id' => $returnReceive->id])->get();

        if(count($credit) > 0){
            abort(422, "Rreturn recevice can not be deleted when they have credit transactions.");
        }

        if($returnReceive->return_receive_status != 'draft'){
            abort(422, "Return receive can not be deleted when it has other than draft status.");
        }else{
            DB::beginTransaction();
            $salesReturn = SaleReturn::where([
                'organization_id'=>request()->_current_user->current_organization_id,
                'id'=>$returnReceive->sales_return_id,
                'deleted_at'=>null
            ])
                ->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving', 'closed'])
                ->with(['salesReturnDetails'])
                ->with(['returnReceives'])
                ->first();

            if($salesReturn->add_back_stock == 1){
                $ReturnReceiveDetails = ReturnReceiveDetails::where('return_receive_id', $id)->get();
                foreach ($ReturnReceiveDetails as $returnReceiveItem){
                    $returnReceiveWareHouse = ($returnReceiveItem->target_warehouse_id != null) ? $returnReceiveItem->target_warehouse_id : $returnReceiveItem->warehouse_id;
                    foreach ($salesReturn->salesReturnDetails as $salesReturnDetail){
                        $saleReturnWareHouse = ($salesReturnDetail->target_warehouse_id != null) ? $salesReturnDetail->target_warehouse_id : $salesReturnDetail->warehouse_id;
                        if($salesReturnDetail->item_id == $returnReceiveItem->item_id && $saleReturnWareHouse == $returnReceiveWareHouse && $salesReturnDetail->sales_order_item_detail_id == $returnReceiveItem->sales_order_item_detail_id) {
                            $this->updateStockQuantity($salesReturnDetail->organization_id, $returnReceiveWareHouse, 'decrement',
                                $returnReceiveItem->item_id, $returnReceiveItem->quantity, request()->_current_user->id);
                        }
                    }
                    $returnReceiveItem->delete();
                }
            }else{
                ReturnReceiveDetails::where('return_receive_id', $id)->get()->each(function ($returnReceivesItem) {
                    $returnReceivesItem->delete();
                });
            }

            ReturnReceives::find($returnReceive->id)->delete();

            if($salesReturn->sales_return_status != "void"){
                $sr_quantity = 0;
                $rr_quantity = 0;
                foreach ($salesReturn->salesReturnDetails as $fdetail){
                    $sr_quantity = $sr_quantity + $fdetail->quantity;
                }

                foreach ($salesReturn->salesReturnDetails as $fdetail) {
                    $wareHouseId = ($fdetail->target_warehouse_id != null) ? $fdetail->target_warehouse_id : $fdetail->warehouse_id;
                    $field = ($fdetail->target_warehouse_id != null) ? 'target_warehouse_id' : 'warehouse_id';
                    $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id,
                        $salesReturn->id, $fdetail->item_id, $wareHouseId, null, $fdetail->sales_order_item_detail_id, $field);
                    if(count($all_return_receives) > 0) {
                        foreach ($all_return_receives as $rdetail) {
                            $rr_quantity = $rr_quantity + $rdetail->quantity;
                        }
                    }
                }
                if($sr_quantity != 0 && $rr_quantity == 0) {
                    $salesReturn->sales_return_status = 'confirmed';
                    $salesReturn->save();
                }else if($sr_quantity != 0 && $rr_quantity < $sr_quantity && $rr_quantity != 0){
                    $salesReturn->sales_return_status = 'receiving';
                    $salesReturn->save();
                }
            }
            DB::commit();
        }

        return true;
    }

    /**
     * handle return receivess invoice and shipment status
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
            if ($salesReturn->sales_return_status != 'closed') {
                SalesReturnDetails::where('sales_return_id', $id)->get()->each(function ($salesReturnItem) {
                    $salesReturnItem->delete();
                });
                SaleReturn::find($salesReturn->id)->delete();
            }
            $count++;
        }
        DB::commit();
        if($count == 0 ) {
            abort(400, 'Cannot delete Return Receives that have been closed.');
        }
        if (count($data['ids']) != $count) {
            return ['message' => 'Successfully deleted your selected Return Receives that have not closed. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected Return Receives.'];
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
            abort(422, "Return Receive not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as void when they have transactions.");
        }*/
        if ($salesReturn->sales_return_status == 'confirmed' && $salesReturn->sales_return_status != 'draft' && $salesReturn->sales_return_status != 'closed') {
            DB::beginTransaction();
            SaleReturn::find($id)->update([
                'sales_return_status' => 'void'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Return Receive can not be mark as void.");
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
            abort(422, "Return Receive not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as confirmed when they have transactions.");
        }*/
        if (($salesReturn->sales_return_status == 'draft' || $salesReturn->sales_return_status == 'void') && $salesReturn->sales_return_status != 'closed') {
            DB::beginTransaction();
            SaleReturn::find($id)->update([
                'sales_return_status' => 'confirmed'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Return Receive can not be mark as confirmed.");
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
            if (in_array($salesReturn->sales_return_status, ['draft', 'void'])) {
                SaleReturn::find($id)->update([
                    'sales_return_status' => 'confirmed'
                ]);
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'You can only confirm draft or void Return Receives.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully confirmed all your selected Return Receives that are either draft or void. Could not confirm the rest'];
        }
        return ['message' => 'Successfully confirmed all of your selected Return Receives.'];
    }

    /**
     * return receives dropship items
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
            abort(422, 'Void and closed sales order can not be dropshipped');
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
            abort(422, 'Void and closed sales order can not be backorder');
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
     * get return receives clone data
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
     * @param integer $id
     * @return mixed
     */
    public function pdf($id)
    {
        $returnReceive = $this->show($id);
        $otherDetails = ReturnReceives::where('id', $id)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name'])
                        ->setEagerLoads([]);
                },
                'salesOrder',
                'organization'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$returnReceive) {
            abort(422, 'Return Receive ID not found');
        };
        $returnReceive->organization = $otherDetails->organization;
        $returnReceive->customer = $otherDetails->customer;
        $returnReceive->salesOrder = $otherDetails->salesOrder;
        return \PDF::loadView('new-pdf.return-receive-pdf', [
            'returnReceive' => $returnReceive->toArray(),
        ])->download('return_receives');
    }

    /**
     * Ready mail
     *
     * @param integer $returnReceiveId
     * @return array
     * @throws \Throwable
     */
    public function readyMail($returnReceiveId)
    {
        $returnReceive = $this->show($returnReceiveId);

        if (!$returnReceive) {
            abort(422, 'Return Receive ID not found');
        };
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->with('baseCurrency')->first();

        $returnReceive->contact = Contact::where('id',$returnReceive->customer_id)->with('currency')->first();
        $returnReceive->contact->currency = $returnReceive->contact->currency_id > 0 ?
            $returnReceive->contact->currency->symbol : $organization->baseCurrency->symbol;
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->where('email','!=','')
            ->whereNotNull('email')->where('email','!=','')->where('contact_id', $returnReceive->customer_id)->get();
        if($returnReceive->contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$returnReceive->contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        $returnReceive->total_Received_items = 0;
        foreach($returnReceive->returnReceives[0]->returnReceivesDetails as $rr){
            $returnReceive->total_Received_items = $returnReceive->total_Received_items + $rr->quantity;
        }
        return [
            'email' => $returnReceive->contact->email,
            'subject' => 'Return Receive ' . $returnReceive->returnReceives[0]->return_receives_no . ' from ' . $organization->name,
            'body' => view('emails.returnReceiveEmailTemplate')
        ->with(['returnReceive' => $returnReceive, 'organization' => $organization, 'contact' => $returnReceive->contact])->render(),
            'defaultFileName' => 'Return Receive - ' . $returnReceive->returnReceives[0]->return_receives_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $returnReceiveId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($returnReceiveId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $returnReceive = ReturnReceives::where('id',  $returnReceiveId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        /*if ($salesOrder->status == 'draft') {
           $salesOrder->status = 'confirmed';
           $salesOrder->save();
       }*/

        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($returnReceiveId,'pdf');
            $pdfFileName = 'Return Receive - ' . $returnReceive->return_receives_no;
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

        return 'Sent';
    }

    /**
     * return receives invoice list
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
     * return receives package list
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
     * return receives item previous sold price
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
 }
