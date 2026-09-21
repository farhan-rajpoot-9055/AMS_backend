<?php

namespace App\Models\SalesOrder;

use App\Models\Organization\Organization;
use App\Models\BaseModel;
use App\Models\Stock;
use App\Services\NumberPreferenceService;
use App\Services\PreferenceService;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Package\Package;
use App\Models\Package\Shipment;

use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\SalesOrder\SalesOrderItemDetail;
use Illuminate\Support\Facades\DB;

use App\Models\SalesReturn\SaleReturn;
use App\Models\Preference;

class SalesOrder extends BaseModel
{
//    use Searchable;
    use SoftDeletes;

    protected $table = "sales_orders";

    /**
     * @var string
     */
    protected $indexConfigurator = SalesOrderIndexConfigurator::class;

    protected $fillable = [
        'sales_order_no',
        'status',
        'order_date',
        'expected_shipment_date',
        'reference',
        'discount_level',
        'discount_transaction_level',
        'discount_type',
        'shipping_charge',
        'shipping_tax',
        'adjustment',
        'total',
        'customer_note',
        'terms_and_condition',
        'backorder_status',
        'dropship_status',
        'clone_status',
        'warehouse_id',
        'customer_id',
        'billing_address_id',
        'billing_address',
        'shipping_address_id',
        'shipping_address',
        'delivery_method_id',
        'currency_id',
        'sales_person_id',
        'created_by',
        'organization_id',
        'display_name',
        'platform_type',
        'estimate_id'
    ];

    public $appends = ['itemStock', 'sales_return_status'];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'sales_order_no' => strtolower($this->sales_order_no),
            'reference' => strtolower($this->reference),
            'customer' => isset($this->contact['display_name']) ? strtolower($this->contact['display_name']) : null,
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'sales_order_no' => ['type' => 'text'],
        'reference' => ['type' => 'text'],
        'customer' => ['type' => 'text'],
        'organization_id' => ['type' => 'integer']
      ]
    ];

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
     * Sets expected shipment date
     *
     * @param $value
     */
    /*public function setExpectedShipmentDateAttribute($value)
    {
        $this->attributes['expected_shipment_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of expected shipment date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getExpectedShipmentDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        )->with(['getCurrency', 'country']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    public function dropshipments()
    {
        return $this->belongsToMany(
            'App\Models\PurchaseOrder\PurchaseOrder',
            'backorder_dropship',
            'sales_order_id',
            'purchase_order_id'
        )->where('backorder_dropship.type', 'dropship')->distinct();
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

    public function contact()
    {
        return $this->belongsTo('App\Models\Contact\Contact', 'customer_id', 'id')->with('contactAddresses');
    }

    public function itemTransactionContact()
    {
        return $this->belongsTo('App\Models\Contact\Contact', 'customer_id', 'id')->select('id', 'display_name');
    }

    public function warehouse()
    {
        return $this->belongsTo( 'App\Models\Warehouse', 'warehouse_id', 'id');
    }

    public function salesPerson()
    {
        return $this->belongsTo('App\Models\User', 'sales_person_id', 'id');
    }

    public function saleReturn(){
        return $this->hasMany('App\Models\SalesReturn\SaleReturn', 'sale_order_id', 'id')->with("returnReceives")->with("salesReturnDetails");
    }

    Public function saleReturnHavingReceived($sale_order_no){
        $salesReturn = SaleReturn::where(['organization_id' => request()->_current_user->current_organization_id])
          ->where('sale_order_id', $sale_order_no)
          ->whereIn('sales_return_status', ['receiving', 'closed'])
          ->with("salesReturnDetails")
          ->with("returnReceives")
          ->get();
        return $salesReturn;
    }

    public function salesOrderDetails()
    {
        return $this->hasMany('App\Models\SalesOrder\SalesOrderItemDetail', 'sales_order_id', 'id')->with(['items', 'tax'])->orderBy('sort_order', 'asc');
    }

    public function salesOrderDetailsForItemTransaction()
    {
        return $this->hasMany('App\Models\SalesOrder\SalesOrderItemDetail', 'sales_order_id', 'id')->orderBy('sort_order', 'asc');
    }

    public function getSalesReturnStatusAttribute(){
        return SaleReturn::where('sale_order_id', $this->id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    public function getItemStockAttribute(){
        $saleOrderDetails = $this->salesOrderDetailsForItemTransaction()->get();
        $quantity = array();
        $quantity['out_of_stock'] = false;
        $preference = with(new PreferenceService())->getStockPreference();
        foreach($saleOrderDetails as $saleOrderItem) {
            $quantity['out_of_stock'] = false;
            if ($saleOrderItem->invoiced > 0 || $saleOrderItem->packed > 0) {
                continue;
            }
            $warehouseId = $saleOrderItem->warehouse_id;
            $order_quantity = $saleOrderItem->quantity;
            $stock = Stock::where(['item_id' => $saleOrderItem->item_id, 'warehouse_id'=>$warehouseId])->first();
            if($stock){
                if (isset($preference) && $preference->physical == true) {
                    if (isset($stock->physical_quantity) && $stock->physical_quantity > 0) {
                        if ($stock->physical_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                        continue;
                    } else if (isset($stock->physical_quantity) && $stock->physical_quantity <= 0) {
                        if ($stock->physical_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                    }
                }
                else{
                    if (isset($stock->accounting_quantity) && $stock->accounting_quantity > 0) {
                        if ($stock->accounting_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                        continue;
                    } else if (isset($stock->accounting_quantity) && $stock->accounting_quantity <= 0) {
                        if ($stock->accounting_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                    }
                }
            }
        }
        return $quantity;
    }

    public function shipments()
    {
        return $this->hasMany('App\Models\Package\Shipment', 'sales_order_id', 'id');
    }

    public function deliveryMethod()
    {
        return $this->belongsTo('App\Models\DeliveryMethod', 'delivery_method_id', 'id');
    }

    public function billingAddress()
    {
        return $this->belongsTo('App\Models\Contact\ContactAddress', 'billing_address_id', 'id');
    }

    public function shippingAddress()
    {
        return $this->belongsTo('App\Models\Contact\ContactAddress', 'shipping_address_id', 'id');
    }

    public function sync_order()
    {
        return $this->hasOne('App\Models\SyncOrder\SyncOrder', 'sales_orders_id', 'id')->with('store');
    }
    public function association()
    {
        return $this->hasMany('App\Models\SyncOrder\SyncOrder', 'sales_orders_id', 'id')->with('store');
    }

    // public static function salesOrderEditable($salesOrderId, $organizationId)
    // {
    //     if (
    //         Package::where('organization_id', $organizationId)->where('sales_order_id', $salesOrderId)->first() ||
    //         Invoice::where('organization_id', $organizationId)->where('sales_order_id', $salesOrderId)->first()
    //     ) {
    //         return false;
    //     }
    //     return true;
    // }

    /**
     * @param $value
     * @return float
     */
    public function getDiscountTransactionLevelAttribute($value)
    {
        return $this->discount_type == 'percent' ? formatNumber($value, 'percent') : formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getShippingChargeAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getAdjustmentAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getTotalAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Total quantity to be invoiced
     *
     * @return integer
     */
    public static function toBeInvoicedQuantity()
    {
        $quantityToBeInvoiced = self::select(
            DB::raw('SUM(sales_order_item_details.quantity - sales_order_item_details.invoiced) AS final')
        )
            ->leftJoin('sales_order_item_details', function ($join) {
                $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                    ->where('sales_order_item_details.deleted_at', null)
                    ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id);
            })
            ->whereNotIn('sales_orders.status', ['draft', 'void'])
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->first()
            ->final ?: 0;
        return formatNumber($quantityToBeInvoiced, 'quantity');
    }

    public static function toBeInvoicedOrdersQuantity()
    {
      $quantityToBeInvoiced = SalesOrderItemDetail::select('sales_orders.id')
        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
        ->where(['sales_orders.organization_id' => request()->_current_user->current_organization_id])
        ->where('sales_order_item_details.deleted_at', null)
        ->where('sales_orders.deleted_at', null)
        ->whereNotIn('sales_orders.status', ['draft', 'void'])
        ->groupBy('sales_order_item_details.sales_order_id')
        ->havingRaw(DB::raw("sum(quantity) > sum(invoiced)"))
        ->pluck('sales_orders.id')->count()?:0;

      return formatNumber($quantityToBeInvoiced, 'quantity');
    }

    /**
     * Total quantity to be packaged
     *
     * @return integer
     */
    public static function toBePackagedQuantity()
    {
        $quantityToBePacked = self::select(
            DB::raw('SUM(sales_order_item_details.quantity - sales_order_item_details.packed) AS final')
        )
            ->leftJoin('sales_order_item_details', function ($join) {
                $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                    ->where('sales_order_item_details.dropshipped', 0)
                    ->where('sales_order_item_details.deleted_at', null)
                    ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id);
            })
            ->whereNotIn('sales_orders.status', ['draft', 'void'])
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->first()
            ->final ?: 0;
        return formatNumber($quantityToBePacked, 'quantity');
    }

    public static function toBePackagedOrdersQuantity()
    {
      $quantityToBePacked = SalesOrderItemDetail::select('sales_orders.id')
        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
        ->where(['sales_orders.organization_id' => request()->_current_user->current_organization_id])
        ->where('sales_order_item_details.deleted_at', null)
        ->where('sales_order_item_details.dropshipped', 0)
        ->where('sales_orders.deleted_at', null)
        ->whereNotIn('sales_orders.status', ['draft', 'void'])
        ->groupBy('sales_order_item_details.sales_order_id')
        ->havingRaw(DB::raw("sum(quantity) > sum(packed)"))
        ->pluck('sales_orders.id')->count()?:0;

      return formatNumber($quantityToBePacked, 'quantity');
    }

    public function getStatusAttribute($value)
    {
        if ($value != 'confirmed') {
            return $value;
        }
        $salesOrderPreference = with(new PreferenceService())->getSalesOrderPreference($this->organization_id)->preferences;
        if ($salesOrderPreference->invoice && $salesOrderPreference->shipment) {
            return ($this->invoice_status == 'invoiced' && $this->shipment_status == 'delivered') ? 'closed' : $value;
        }
        if ($salesOrderPreference->invoice) {
            return ($this->invoice_status == 'invoiced') ? 'closed' : $value;
        }
        if ($salesOrderPreference->shipment) {
            return ($this->shipment_status == 'delivered') ? 'closed' : $value;
        }
        return $value;
    }

    /**
     * Returns the invoiceable confirmed sales orders item list stat for a particular customer
     *
     * @param $customerId
     * @return mixed
     */
    public static function getInvoiceableConfirmedSalesOrderItemStat($customerId)
    {
        return SalesOrderItemDetail::select(
            'sales_orders.id as sales_order_id',
            'sales_order_item_details.id as sales_order_item_detail_id',
            'sales_order_item_details.item_id as item_id',
            'items.name as item_name',
            'items.sku as item_sku',
            'items.unit as item_unit',
            'items.upc as item_upc',
            'items.mpn as item_mpn',
            'items.ean as item_ean',
            'items.isbn as item_isbn',
            'items.images as item_images',
            'items.type as item_type',
            'items.inventory_type as item_inventory_type',
            'sales_order_item_details.tax_id as tax_id',
            'sales_order_item_details.warehouse_id as sales_order_item_warehouse_id',
            'sales_order_item_details.rate as sales_order_item_unit_price',
            'sales_order_item_details.quantity as ordered_quantity',
            'sales_order_item_details.invoiced as invoiced_quantity',
            'sales_order_item_details.extra_description as extra_description',
            'sales_order_item_details.sort_order as sort_order',
            DB::raw('(sales_order_item_details.quantity - sales_order_item_details.invoiced) AS remaining_quantity'),
            'sales_order_item_details.discount_item_level',
            'sales_order_item_details.discount_type'
        )
            ->with(['tax'])
            ->where('sales_orders.customer_id', $customerId)
            ->where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
            // ->whereNotIn('sales_orders.id', SalesOrder::getSyncOrders())
            ->whereRaw('sales_order_item_details.quantity > sales_order_item_details.invoiced')
            ->where('sales_orders.status', 'confirmed')
            ->join('sales_orders', 'sales_orders.id', 'sales_order_item_details.sales_order_id')
            ->join('items', 'items.id', '=', 'sales_order_item_details.item_id')
            ->orderBy('sales_order_item_details.sort_order','asc')
            ->get()->each(function ($value) {
                $value->item_images = $value->item_images ? json_decode($value->item_images) : [];
                $value->stocks = Stock::where('item_id', $value->item_id)
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->with(['warehouse' => function ($query) {
                        $query->setEagerLoads([]);
                    }])
                    ->get();
                return $value;
            });
    }

    public static function OrganizationTotalSaleOrders($org_id)
    {
        return self::whereIn('status', ['draft','confirmed', 'packed', 'shipped', 'fulfilled','invoiced', 'closed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSODrafts($org_id)
    {
        return self::whereIn('status', ['draft'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOConfirmed($org_id)
    {
        return self::whereIn('status', ['confirmed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOClosed($org_id)
    {
        return self::whereIn('status', ['closed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOOnhold($org_id)
    {
        return self::whereIn('status', ['onhold'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOVoid($org_id)
    {
        return self::whereIn('status', ['void'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOShipped($org_id)
    {
        //return self::whereIn('shipment_status', ['delivered'])->where('organization_id', $org_id)->count();
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) = sum(shipped)"))
            ->pluck('sales_orders.id')->toArray();
        return SalesOrder::whereIn('id', $salesArray)
            ->where('status', '!=', 'draft')
            ->where('status', '!=', 'void')
            ->where('organization_id', '=', $org_id)
            ->count();
    }

    public static function OrganizationSOQuantityShipped($org_id)
    {
        $salesOrdersDetails = SalesOrderItemDetail::select('sales_order_item_details.shipped')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) = sum(shipped)"))->get();

        return formatNumber($salesOrdersDetails->sum('shipped'), 'quantity');
    }

    public static function OrganizationSODropShipped($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(dropshipped) > 0"))
            ->pluck('sales_orders.id')->toArray();
        return SalesOrder::whereIn('id', $salesArray)
            ->where('dropship_status', '=', 'dropshipped')
            ->where('organization_id', '=', $org_id)
            ->count();
    }

    public static function OrganizationSOQuantityDropShipped($org_id)
    {
        $salesOrdersDetails = SalesOrderItemDetail::select('sales_order_item_details.dropshipped')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->havingRaw(DB::raw("dropshipped > 0"))->get();

        return formatNumber($salesOrdersDetails->sum('dropshipped'), 'quantity');
    }

    public static function OrganizationSOBackordered($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(backordered) > 0"))
            ->pluck('sales_orders.id')->toArray();
        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->whereIn('backorder_status', ['partially backordered', 'backordered'])
            ->count();
    }

    public static function OrganizationSOQuantityBackordered($org_id)
    {
        $salesOrdersDetails = SalesOrderItemDetail::select('sales_order_item_details.backordered')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->havingRaw(DB::raw("backordered > 0"))->get();

        return formatNumber($salesOrdersDetails->sum('backordered'), 'quantity');
    }

    public static function OrganizationSOFulfilled($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) = sum(delivered)"))
            ->pluck('sales_orders.id')->toArray();
        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'draft')
            ->where('sales_orders.status', '!=', 'void')
            ->count();
    }

    public static function OrganizationSOInvoiced($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) >= sum(invoiced) AND sum(invoiced) > 0"))
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationSOQuantityInvoiced($org_id)
    {
        $salesOrdersDetails = SalesOrderItemDetail::select('sales_order_item_details.invoiced')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where("sales_order_item_details.quantity", ">=", "sales_order_item_details.invoiced")
            ->where("sales_order_item_details.invoiced", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('invoiced'), 'quantity');
    }

    public static function OrganizationSOPartialInvoiced($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(invoiced) AND sum(invoiced) > 0"))
            ->pluck('sales_orders.id')->toArray();
        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationSOPartialQuantityInvoiced($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(invoiced) AND sum(invoiced) > 0"))
            ->pluck('sales_orders.id')->toArray();
        $salesOrdersDetails = SalesOrderItemDetail::select('id', 'invoiced')
            ->where(['organization_id' => $org_id])
            ->whereIn('sales_order_id', $salesArray)
            ->where("invoiced", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('invoiced'), 'quantity');
    }

    public static function OrganizationSOPartialPacked($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(packed) AND sum(packed) > 0"))
            ->pluck('sales_orders.id')->toArray();
        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationSOPartialQuantityPacked($org_id)
    {
        $salesArray = SalesOrderItemDetail::select('sales_orders.id')
            ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->groupBy('sales_order_item_details.sales_order_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(packed) AND sum(packed) > 0"))
            ->pluck('sales_orders.id')->toArray();
        $salesOrdersDetails = SalesOrderItemDetail::select('id', 'packed')
            ->where(['organization_id' => $org_id])
            ->whereIn('sales_order_id', $salesArray)
            ->where("packed", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('packed'), 'quantity');
    }

    public static function OrganizationPackagesNotShipped($org_id)
    {
        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationPackagesQuantityNotShipped($org_id)
    {
        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "not shipped"])
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationPackagesShipped($org_id)
    {
        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "shipped"])
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationPackagesQuantityShipped($org_id)
    {
        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "shipped"])
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "shipped"])
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationPackagesDelivered($org_id)
    {
        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "delivered"])
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationPackagesQuantityDelivered($org_id)
    {
        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "delivered"])
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "delivered"])
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

      return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentShipped($org_id)
    {
        $salesArray = Shipment::select('sales_orders.id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["shipments.status" => "shipped"])
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityShipped($org_id)
    {
        $salesArray = Shipment::select('sales_orders.id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["shipments.status" => "shipped"])
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "shipped"])
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentDelivered($org_id)
    {
        $salesArray = Shipment::select('sales_orders.id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["shipments.status" => "delivered"])
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityDelivered($org_id)
    {
        $salesArray = Shipment::select('sales_orders.id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["shipments.status" => "delivered"])
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "delivered"])
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentNotDelivered($org_id)
    {
        $salesArray = Shipment::select('sales_orders.id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where("shipments.status", "!=", "delivered")
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityNotDelivered($org_id)
    {
        $salesArray = Shipment::select('sales_orders.id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where("shipments.status", "!=", "delivered")
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where('status', '!=', 'delivered')
            ->where('status', '=', 'shipped')
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentNotShipped($org_id)
    {
        $packagesArray = Shipment::select('shipments.package_id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->whereIn("shipments.status", ["shipped", "delivered"])
            ->pluck('shipments.package_id')->toArray();

        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->whereNotIn("packages.id", $packagesArray)
            ->pluck('sales_orders.id')->toArray();

        return SalesOrder::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityNotShipped($org_id)
    {
        $packagesArray = Shipment::select('shipments.package_id')
            ->leftJoin('sales_orders', 'shipments.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->whereIn("shipments.status", ["shipped", "delivered"])
            ->pluck('shipments.package_id')->toArray();

        $salesArray = Package::select('sales_orders.id')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->where(['sales_orders.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->whereNotIn("packages.id", $packagesArray)
            ->pluck('sales_orders.id')->toArray();

        $salesOrdersDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "not shipped"])
            ->whereIn('sales_order_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($salesOrdersDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationInvoiceDraft($org_id)
    {
        return $orgDraftInvoices = Invoice::where(["status" => "draft", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoiceSent($org_id)
    {
        return $orgSentInvoices = Invoice::where(["status" => "sent", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoicePartialPaid($org_id)
    {
        return $orgPartialPaidInvoices = Invoice::where(["status" => "partially paid", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoiceVoid($org_id)
    {
        return $orgVoidInvoices = Invoice::where(["status" => "void", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoicePaid($org_id)
    {
        return $orgPaidInvoices = Invoice::where(["status" => "paid", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoiceOverdue($org_id)
    {
        return $orgOverdueInvoices = Invoice::whereNotIn('status', ['draft', 'void', 'paid'])
            ->where('due_date', '<', date('Y-m-d H:i:s'))
            ->where(["organization_id" => $org_id])
            ->count();
    }

    public static function OrganizationInvoiceOverdueAmount($org_id)
    {
        $orgOverdueInvoicesAmount = Invoice::whereNotIn('status', ['draft', 'void', 'paid'])
            ->where('due_date', '<', date('Y-m-d H:i:s'))
            ->where(["organization_id" => $org_id])
            ->sum('payment_due');

        return formatNumber($orgOverdueInvoicesAmount, 'price');
    }

    public static function OrganizationInvoiceOverduePercentage($org_id)
    {
        $totalInvoice = Invoice::where(['organization_id' => $org_id])
            ->count();

        if($totalInvoice > 0){
            return formatNumber(((SalesOrder::OrganizationInvoiceOverdue($org_id) / $totalInvoice) * 100), 'percent');
        }
        return 0;
    }

    public static function OrganizationInvoicePaymentReceived($org_id)
    {
        $orgInvoicesPaymentReceived = InvoicePaymentRecord::where(["organization_id" => $org_id])
            ->sum('payment_made');

        return formatNumber($orgInvoicesPaymentReceived, 'price');
    }

    public static function OrganizationSOQuantityReqPacking($org_id)
    {
        $SOQuantityReqPacking = SalesOrder::select(
            DB::raw('SUM(sales_order_item_details.quantity - sales_order_item_details.packed) AS final')
        )->leftJoin('sales_order_item_details', function ($join) {
            $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                ->where('sales_order_item_details.dropshipped', 0)
                ->where('sales_order_item_details.deleted_at', null);
        })->whereNotIn('sales_orders.status', ['draft', 'void'])
            ->where('sales_orders.organization_id', $org_id)
            ->first()
            ->final ?: 0;
        return formatNumber($SOQuantityReqPacking, 'quantity');
    }

    public static function OrganizationSOQuantityReqInvoicing($org_id)
    {
        $SOQuantityReqInvoicing = SalesOrder::select(
            DB::raw('SUM(sales_order_item_details.quantity - sales_order_item_details.invoiced) AS final')
        )->leftJoin('sales_order_item_details', function ($join) {
            $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                ->where('sales_order_item_details.deleted_at', null);
        })->whereNotIn('sales_orders.status', ['draft', 'void'])
            ->where('sales_orders.organization_id', $org_id)
            ->first()
            ->final ?: 0;
        return formatNumber($SOQuantityReqInvoicing, 'quantity');
    }

    public static function OrganizationSOQuantityReqShipping($org_id)
    {
        $SOQuantityReqShipping = SalesOrderItemDetail::select(
            DB::raw('sum(packed - shipped) AS final')
        )->where('dropshipped', 0)
            ->where('organization_id', $org_id)
            ->first()
            ->final;
        return formatNumber($SOQuantityReqShipping, 'quantity');
    }

    public static function OrganizationSOQuantityReqDelivery($org_id)
    {
        $SOQuantityReqDelivery = SalesOrderItemDetail::select(
            DB::raw('sum(shipped - delivered) AS final')
        )->where('dropshipped', 0)
            ->where('organization_id', $org_id)
            ->first()
            ->final;
        return formatNumber($SOQuantityReqDelivery, 'quantity');
    }

    /**
     * Active sales orders ID's which are associate with market like woocom, shopify etc
     *
     * @return object
     */
    public static function marketplaceOrderIds()
    {
        return SalesOrder::select('sales_orders.id')->join('sync_orders', function ($join) {
            $join->on('sales_orders.id', '=', 'sync_orders.sales_orders_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id)
                //->where('sync_orders.status', 1)
                ->where('sync_orders.deleted_at', null);
        })
            //->where('sales_orders.is_active', 1)
            ->groupBy('sales_orders.id')
            ->pluck('id');
    }

    public static function woocomOrderIds($marketPlaceSlug)
    {
        return SalesOrder::select('sales_orders.id')->join('sync_orders', function ($join) {
            $join->on('sales_orders.id', '=', 'sync_orders.sales_orders_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('sync_orders.deleted_at', null);
        })
            ->where('sync_orders.market_place', $marketPlaceSlug)
            ->groupBy('sales_orders.id');
    }

    /**
     * get ids for lock orders from woocom, shopify, amazon etc
     *
     * @return object
     */
    public static function lockOrderIds()
    {
        return SalesOrder::select('sales_orders.id')->join('sync_orders', function ($join) {
            $join->on('sales_orders.id', '=', 'sync_orders.sales_orders_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('sync_orders.order_status', 1)
                ->where('sync_orders.deleted_at', null);
        })
            //->where('sales_orders.is_active', 1)
            ->groupBy('sales_orders.id')
            ->pluck('id');
    }

    public static function getSyncOrders(){
        return SalesOrder::select('sales_orders.id')
        // ->join('sync_orders', function ($join) {
        //     $join->on('sales_orders.id', '=', 'sync_orders.sales_orders_id')
        //         ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id);
        // })
            ->groupBy('sales_orders.id')
            ->pluck('id');
    }


    public static function getNextSalesOrderNo($orgId){
        $soFormat = with(new NumberPreferenceService())->getSalesOrderPreference($orgId)->preferences->soFormat;
        $salesOrderNO = SalesOrder::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $salesOrderNO = str_pad($salesOrderNO, 6, '0', STR_PAD_LEFT);
        $finalSONumber = $soFormat.'-'.$salesOrderNO;
        while(SalesOrder::getCheckSONo($finalSONumber,$orgId) === true){
            $salesOrderNO = $salesOrderNO + 1;
            $salesOrderNO = str_pad($salesOrderNO, 6, '0', STR_PAD_LEFT);
            $finalSONumber = $soFormat.'-'.$salesOrderNO;
            continue;
        }
        return $finalSONumber;
    }

    public static function getCheckSONo($no,$orgId){
        return SalesOrder::withTrashed()->where('sales_order_no', $no)->where('organization_id', $orgId)->exists();
    }
}
