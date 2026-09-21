<?php

namespace App\Models\PurchaseOrder;

use App\Models\BaseModel;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Receive\ReceiveItemDetail;
use App\Services\PreferenceService;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class PurchaseOrder extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = "purchase_orders";

    /**
     * @var string
     */
//    protected $indexConfigurator = PurchaseOrderIndexConfigurator::class;

    /**
     * @var array
     */
    protected $fillable = [
        'purchase_order_no',
        'status',
        'receive_status',
        'bill_status',
        'type',
        'discount_type',
        'discount_transaction_level',
        'adjustment',
        'total',
        'order_date',
        'expected_delivery_date',
        'reference',
        'is_item_cancelled',
        'is_active',
        'billing_address_id',
        'billing_address',
        'currency_id',
        'vendor_id',
        'warehouse_id',
        'created_by',
        'organization_id',
        'terms_and_conditions',
        'clone_status',
        'shipping_address_id',
        'shipping_address',
        'platform_type',
        'tax_id',
        'tax_group_id'
    ];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'purchase_order_no' => strtolower($this->purchase_order_no),
            'reference' => strtolower($this->reference),
            'vendor' => strtolower($this->vendor['display_name']),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'purchase_order_no' => ['type' => 'text'],
        'reference' => ['type' => 'text'],
        'vendor' => ['type' => 'text'],
        'organization_id' => ['type' => 'integer']
      ]
    ];

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        )->with(['getCurrency', 'country']);
    }

    /**
     * Sets order date
     *
     * @param $value
     */
    /*public function setOrderDateAttribute($value)
    {
        $this->attributes['order_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of order date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getOrderDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Sets expected delivery date
     *
     * @param $value
     */
    /*public function setExpectedDeliveryDateAttribute($value)
    {
        $this->attributes['expected_delivery_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of expected delivery date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getExpectedDeliveryDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of status attribute
     *
     * @param $value
     * @return string
     */
    public function getStatusAttribute($value)
    {
        if ($value != 'issued') {
            return $value;
        }
        if ($this->type == 'dropship') {
            return $this->bill_status == 'billed' ? 'closed' : $value;
        }
//        $purchaseOrderPreference = request()->get('_current_organization_preference')['purchase_order'];
        $purchaseOrderPreference = with(new PreferenceService())->getPurchaseOrderPreference()->preferences;
        if ($purchaseOrderPreference->bill && $purchaseOrderPreference->receive) {
            return ($this->bill_status == 'billed' && $this->receive_status == 'received') ? 'closed' : $value;
        }
        if ($purchaseOrderPreference->bill) {
            return ($this->bill_status == 'billed') ? 'closed' : $value;
        }
        if ($purchaseOrderPreference->receive) {
            return ($this->receive_status == 'received') ? 'closed' : $value;
        }
        return $value;
    }

    /**
     * Returns the formatted discount transaction level
     *
     * @param $value
     * @return float
     */
    public function getDiscountTransactionLevelAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    /**
     * Returns the formatted adjustment
     *
     * @param $value
     * @return float
     */
    public function getAdjustmentAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Returns the formatted total
     *
     * @param $value
     * @return float
     */
    public function getTotalAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function purchaseOrderCreatedBy()
    {
        return $this->hasOne('App\Models\User', 'id', 'created_by');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function vendor()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'vendor_id')->with('contactAddresses');
    }

    public function itemTransactionContact()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'vendor_id')->select('id', 'display_name', 'contact_type_id');
    }

    public function vendorName()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'vendor_id')->select('id','display_name');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function purchaseOrderItemDetails()
    {
        return $this->hasMany('App\Models\PurchaseOrder\PurchaseOrderItemDetail', 'purchase_order_id', 'id')->with(['item', 'account', 'tax'])->orderBy('sort_order', 'ASC');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function warehouse()
    {
        return $this->hasOne('App\Models\Warehouse', 'id', 'warehouse_id');
    }

    /**
     * Returns the overall stat of purchase order items
     *
     * @param $purchaseOrderId
     * @param null $purchaseOrderItemDetailId
     * @return mixed
     */
    public static function getPurchaseOrderItemListStat($purchaseOrderId, $purchaseOrderItemDetailId = null)
    {

        $purchaseOrderItemDetail = PurchaseOrderItemDetail::select(
            'purchase_order_item_details.purchase_order_id as purchase_order_id',
            'purchase_order_item_details.id as purchase_order_item_detail_id',
            'purchase_order_item_details.item_id as item_id',
            'items.name as item_name',
            'items.sku as item_sku',
            'items.upc as item_upc',
            'items.mpn as item_mpn',
            'items.ean as item_ean',
            'items.isbn as item_isbn',
            'items.unit as item_unit',
            'items.images as item_images',
            'items.type as item_type',
            'items.inventory_type as item_inventory_type',
            'items.tax_id as item_tax_id',
            'purchase_order_item_details.tax_id as purchase_order_item_tax_id',
            'items.purchase_account_id as item_account_id',
            'purchase_order_item_details.account_id as purchase_order_item_account_id',
            'purchase_orders.warehouse_id as purchase_order_item_warehouse_id',
            'items.purchase_unit_price as item_unit_price',
            'purchase_order_item_details.rate as purchase_order_item_unit_price',
            'purchase_order_item_details.quantity as quantity_ordered',
            'purchase_order_item_details.billed_quantity as billed_quantity',
            'purchase_order_item_details.received_quantity as received_quantity',
            'purchase_order_item_details.cancelled_quantity as cancelled_quantity',
            'purchase_order_item_details.extra_description as extra_description',
            'purchase_order_item_details.sort_order as sort_order'
        )
            ->join('items', 'items.id', '=', 'purchase_order_item_details.item_id')
            ->join('purchase_orders', 'purchase_orders.id', 'purchase_order_item_details.purchase_order_id')
            ->where('purchase_order_item_details.purchase_order_id', $purchaseOrderId);
        if ($purchaseOrderItemDetailId) {
            $purchaseOrderItemDetail->where('purchase_order_item_details.id', $purchaseOrderItemDetailId);
        }
        $purchaseOrderItemDetail = $purchaseOrderItemDetail->orderBy('purchase_order_item_details.sort_order','asc')->get();


        $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId = ReceiveItemDetail::join('receives', 'receives.id', '=', 'receive_item_details.receive_id')
            ->where('receives.is_received_from_bill', 1)
            ->where('receive_item_details.purchase_order_id', $purchaseOrderId);
        if ($purchaseOrderItemDetailId) {
            $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId->where('receive_item_details.purchase_order_item_detail_id', $purchaseOrderItemDetailId);
        }
        $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId = $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId->get()->groupBy('purchase_order_item_detail_id');


        $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId = BillItemDetail::join('bills', 'bills.id', '=', 'bill_item_details.bill_id')
            ->where('bills.is_billed_from_receive', 1)
            ->where('bill_item_details.purchase_order_id', $purchaseOrderId);
        if ($purchaseOrderItemDetailId) {
            $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId->where('bill_item_details.purchase_order_item_detail_id', $purchaseOrderItemDetailId);
        }
        $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId = $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId->get()->groupBy('purchase_order_item_detail_id');

        $receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId = [];
        $billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId = [];


        foreach ($purchaseOrderItemDetail as $purchaseOrderItem) {
            $purchaseOrderItem->item_images = $purchaseOrderItem->item_images ? json_decode($purchaseOrderItem->item_images) : [];
            $purchaseOrderItem->purchase_order_item_warehouse_id = $purchaseOrderItem->item_inventory_type == 'inventory' ? $purchaseOrderItem->purchase_order_item_warehouse_id : null;
            if (isset($receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id])) {
                $receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] =
                    $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]
                        ->sum('quantity');

            }
            if (isset($billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id])) {
                $billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] =
                    $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]
                        ->sum('quantity');
            }

            $billedQuantitiesReceived = isset($receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]) ?
                $receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] : 0;
            $receivedQuantitiesBilled = isset($billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]) ?
                $billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] : 0;

            $purchaseOrderItem->purchase_unit_price = formatNumber($purchaseOrderItem->purchase_unit_price, 'price');
            $purchaseOrderItem->bill_receive_quantity = $billedQuantitiesReceived + $receivedQuantitiesBilled;
            $purchaseOrderItem->bill_receive_quantity = formatNumber($purchaseOrderItem->bill_receive_quantity, 'quantity');
            $purchaseOrderItem->quantity_billable = $purchaseOrderItem->quantity_ordered - $purchaseOrderItem->cancelled_quantity - $purchaseOrderItem->billed_quantity;
            $purchaseOrderItem->quantity_billable = formatNumber($purchaseOrderItem->quantity_billable, 'quantity');
            $purchaseOrderItem->quantity_billable_without_received = $purchaseOrderItem->quantity_billable -
                ($purchaseOrderItem->received_quantity - ($billedQuantitiesReceived + $receivedQuantitiesBilled));
            $purchaseOrderItem->quantity_billable_without_received = formatNumber($purchaseOrderItem->quantity_billable_without_received, 'quantity');
            $purchaseOrderItem->quantity_receivable = $purchaseOrderItem->quantity_ordered - $purchaseOrderItem->cancelled_quantity - $purchaseOrderItem->received_quantity;
            $purchaseOrderItem->quantity_receivable = formatNumber($purchaseOrderItem->quantity_receivable, 'quantity');
            $purchaseOrderItem->quantity_receivable_without_billed = $purchaseOrderItem->quantity_receivable -
                ($purchaseOrderItem->billed_quantity - ($billedQuantitiesReceived + $receivedQuantitiesBilled));
            $purchaseOrderItem->quantity_receivable_without_billed = formatNumber($purchaseOrderItem->quantity_receivable_without_billed, 'quantity');
            $purchaseOrderItem->quantity_cancellable = $purchaseOrderItem->quantity_ordered - $purchaseOrderItem->cancelled_quantity - ($purchaseOrderItem->billed_quantity +
                    $purchaseOrderItem->received_quantity - ($billedQuantitiesReceived + $receivedQuantitiesBilled));
            $purchaseOrderItem->quantity_cancellable = formatNumber($purchaseOrderItem->quantity_cancellable, 'quantity');
        }
        return $purchaseOrderItemDetail;
    }

    /**
     * Returns the billable issued purchase orders item list stat of a particular vendor
     *
     * @param $vendorId
     * @return mixed
     */
    public static function getBillAbleIssuedPurchaseOrdersItemListStat($vendorId)
    {
        $purchaseOrderItemDetail = PurchaseOrderItemDetail::select(
            'purchase_order_item_details.purchase_order_id as purchase_order_id',
            'purchase_order_item_details.id as purchase_order_item_detail_id',
            'purchase_order_item_details.item_id as item_id',
            'items.name as item_name',
            'items.sku as item_sku',
            'items.unit as item_unit',
            'items.images as item_images',
            'items.type as item_type',
            'items.inventory_type as item_inventory_type',
            'purchase_order_item_details.tax_id',
            'purchase_order_item_details.account_id',
            'purchase_orders.warehouse_id as purchase_order_item_warehouse_id',
            'purchase_order_item_details.rate as purchase_order_item_unit_price',
            'purchase_order_item_details.quantity as quantity_ordered',
            'purchase_order_item_details.billed_quantity as billed_quantity',
            'purchase_order_item_details.received_quantity as received_quantity',
            'purchase_order_item_details.cancelled_quantity as cancelled_quantity',
            'purchase_order_item_details.extra_description as extra_description',
            'purchase_order_item_details.sort_order as sort_order'
        )
            ->with(['tax', 'account'])
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_item_details.purchase_order_id')
            ->join('items', 'items.id', '=', 'purchase_order_item_details.item_id')
            ->where('purchase_orders.status', 'issued')
            ->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'")
            ->where('purchase_orders.vendor_id', $vendorId)
            ->orderBy('purchase_order_item_details.sort_order','asc')
            ->get();

        $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId = ReceiveItemDetail::join('receives', 'receives.id', '=', 'receive_item_details.receive_id')
            ->where('receives.is_received_from_bill', 1)
            ->whereIn('receive_item_details.purchase_order_id', $purchaseOrderItemDetail->pluck('purchase_order_id'))
            ->get()->groupBy('purchase_order_item_detail_id');


        $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId = BillItemDetail::join('bills', 'bills.id', '=', 'bill_item_details.bill_id')
            ->where('bills.is_billed_from_receive', 1)
            ->whereIn('bill_item_details.purchase_order_id', $purchaseOrderItemDetail->pluck('purchase_order_id'))
            ->get()->groupBy('purchase_order_item_detail_id');


        $receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId = [];
        $billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId = [];


        foreach ($purchaseOrderItemDetail as $purchaseOrderItem) {
            $purchaseOrderItem->item_images = $purchaseOrderItem->item_images ? json_decode($purchaseOrderItem->item_images) : [];
            $purchaseOrderItem->purchase_order_item_warehouse_id = $purchaseOrderItem->item_inventory_type == 'inventory' ? $purchaseOrderItem->purchase_order_item_warehouse_id : null;
            if (isset($receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id])) {
                $receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] =
                    $receivedItemDetailsFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]
                        ->sum('quantity');

            }
            if (isset($billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id])) {
                $billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] =
                    $billedItemDetailsFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]
                        ->sum('quantity');
            }

            $billedQuantitiesReceived = isset($receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]) ?
                $receivedItemTotalQuantityFromBillGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] : 0;
            $receivedQuantitiesBilled = isset($billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id]) ?
                $billedItemTotalQuantityFromReceiveGroupByPurchaseOrderItemDetailId[$purchaseOrderItem->purchase_order_item_detail_id] : 0;

            $purchaseOrderItem->purchase_unit_price = formatNumber($purchaseOrderItem->purchase_unit_price, 'price');
            $purchaseOrderItem->bill_receive_quantity = $billedQuantitiesReceived + $receivedQuantitiesBilled;
            $purchaseOrderItem->bill_receive_quantity = formatNumber($purchaseOrderItem->bill_receive_quantity, 'quantity');
            $purchaseOrderItem->quantity_billable = $purchaseOrderItem->quantity_ordered - $purchaseOrderItem->cancelled_quantity - $purchaseOrderItem->billed_quantity;
            $purchaseOrderItem->quantity_billable = formatNumber($purchaseOrderItem->quantity_billable, 'quantity');
            $purchaseOrderItem->quantity_billable_without_received = $purchaseOrderItem->quantity_billable -
                ($purchaseOrderItem->received_quantity - ($billedQuantitiesReceived + $receivedQuantitiesBilled));
            $purchaseOrderItem->quantity_billable_without_received = formatNumber($purchaseOrderItem->quantity_billable_without_received, 'quantity');
            $purchaseOrderItem->quantity_receivable = $purchaseOrderItem->quantity_ordered - $purchaseOrderItem->cancelled_quantity - $purchaseOrderItem->received_quantity;
            $purchaseOrderItem->quantity_receivable = formatNumber($purchaseOrderItem->quantity_receivable, 'quantity');
            $purchaseOrderItem->quantity_receivable_without_billed = $purchaseOrderItem->quantity_receivable -
                ($purchaseOrderItem->billed_quantity - ($billedQuantitiesReceived + $receivedQuantitiesBilled));
            $purchaseOrderItem->quantity_receivable_without_billed = formatNumber($purchaseOrderItem->quantity_receivable_without_billed, 'quantity');
            $purchaseOrderItem->quantity_cancellable = $purchaseOrderItem->quantity_ordered - $purchaseOrderItem->cancelled_quantity - ($purchaseOrderItem->billed_quantity +
                    $purchaseOrderItem->received_quantity - ($billedQuantitiesReceived + $receivedQuantitiesBilled));
            $purchaseOrderItem->quantity_cancellable = formatNumber($purchaseOrderItem->quantity_cancellable, 'quantity');
        }
        return $purchaseOrderItemDetail;
    }

    public static function totalQuantityToBeReceived()
    {
        $organizationId = request()->_current_user->current_organization_id;
        $purchaseOrderIds = PurchaseOrder::whereIn('status', ['issued', 'partially received', 'closed'])
            ->where('organization_id', $organizationId)
            ->pluck('id');

        $orderedQuantity = (int)PurchaseOrderItemDetail::select(DB::raw('(SUM(quantity) - SUM(IFNULL(cancelled_quantity, 0))  ) as quantity'))
            ->whereIn('purchase_order_id', $purchaseOrderIds)
            ->where('organization_id', $organizationId)
            ->first()
            ->quantity;

        $receivedQuantity = PurchaseOrderItemDetail::whereIn('purchase_order_id', $purchaseOrderIds)
            ->where('organization_id', $organizationId)
            ->sum('received_quantity');

        return formatNumber($orderedQuantity - $receivedQuantity, 'quantity');
    }

    public static function OrganizationTotalPurchaseOrders($org_id)
    {
        return PurchaseOrder::whereIn('status', ['draft', 'issued', 'billed', 'received', 'partially received', 'closed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationPORequireBill($org_id)
    {
        $total_PO = PurchaseOrder::whereIn('status', ['draft', 'issued', 'received', 'partially received', 'closed'])
            ->where('organization_id', $org_id)->count();

        $billed_PO = PurchaseOrder::whereIn('bill_status', ['billed'])
            ->where('organization_id', $org_id)->count();

        return $total_PO - $billed_PO;
    }

    public static function OrganizationPORequireReceive($org_id)
    {
        $total_PO = PurchaseOrder::whereIn('status', ['draft', 'issued', 'received', 'partially received', 'closed'])
            ->where('organization_id', $org_id)->count();

        $received_PO = PurchaseOrder::whereIn('receive_status', ['received'])
            ->where('organization_id', $org_id)->count();

        return $total_PO - $received_PO;
    }

    public static function OrganizationPODraft($org_id)
    {
        $total_PO_drafts = PurchaseOrder::where(["status" => "draft"])
            ->where('organization_id', $org_id)->count();
        return $total_PO_drafts;
    }

    public static function OrganizationPOIssued($org_id)
    {
        $total_PO_issued = PurchaseOrder::where(["status" => "issued", 'organization_id'=>$org_id])
            ->get();
        $count = 0;
        foreach($total_PO_issued as $po){
            if($po->bill_status == 'billed' && $po->receive_status == 'received'){
                continue;
            }else{
                $count++;
            }
        }
        return $count;
    }

    public static function OrganizationPOPartialReceived($org_id)
    {
        $total_PO_partial_received = PurchaseOrder::where(["receive_status" => "partially received"])
            ->where('organization_id', $org_id)->count();
        return $total_PO_partial_received;
    }

    public static function OrganizationPOReceived($org_id)
    {
        $total_PO_received = PurchaseOrder::where(["receive_status" => "received"])
            ->where('organization_id', $org_id)->count();
        return $total_PO_received;
    }

    public static function OrganizationPOCancelled($org_id)
    {
        $total_PO_cancelled = PurchaseOrder::where(["status" => "cancelled"])
            ->where('organization_id', $org_id)->count();
        return $total_PO_cancelled;
    }

    public static function OrganizationPOClosed($org_id)
    {
        $total_PO_closed = PurchaseOrder::where('organization_id', $org_id)->get();
        $count = 0;
        foreach ($total_PO_closed as $record){
            if($record->type == "dropship" && $record->bill_status == "billed"){
                $count++;
            }else if($record->bill_status == 'billed' && $record->receive_status == 'received'){
                $count++;
            }
        }
        return $count;
    }

    public static function OrganizationPODropshipped($org_id)
    {
        $total_PO_dropshipped = PurchaseOrder::where(["type" => "dropship"])
            ->where('organization_id', $org_id)->count();
        return $total_PO_dropshipped;
    }

    public static function OrganizationPOBackordered($org_id)
    {
        $total_PO_dropshipped = PurchaseOrder::where(["type" => "backorder"])
            ->where('organization_id', $org_id)->count();
        return $total_PO_dropshipped;
    }

    public static function OrganizationPONotFullReceived($org_id)
    {
        $total_PO_not_full_received = PurchaseOrder::whereNotIn("status",["draft", "received", "closed", "cancelled"])
            ->where('organization_id', $org_id)->get();
        $count = 0;
        foreach ($total_PO_not_full_received as $record){
            if($record->type == "dropship" && $record->bill_status == "billed"){
                continue;
            }else if($record->type == "backorder") {
                continue;
            }else if($record->bill_status == 'billed' && $record->receive_status == 'received'){
                continue;
            }else if($record->receive_status == "received"){
                continue;
            }else{
                $count++;
            }
        }
        return $count;
    }

    public static function getCurrentBillStatus($id)
    {
       $status = '';
        $purchaseOrderBillIds = BillItemDetail::where('purchase_order_id', $id)->get()->pluck('bill_id')->toArray();
        $bills = Bill::whereIn('id', $purchaseOrderBillIds)->orderBy('created_at', 'DESC')->get();
        if(count($bills) > 0) {
            $status = $bills[0]->status;
        }

        return $status;
    }

}
