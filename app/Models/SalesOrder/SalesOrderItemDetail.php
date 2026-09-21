<?php

namespace App\Models\SalesOrder;

use App\Models\Organization\Organization;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class SalesOrderItemDetail extends BaseModel
{
    protected $table = 'sales_order_item_details';

    use SoftDeletes;

    protected $fillable = [
        'sales_order_id',
        'item_id',
        'item_name',
        'warehouse_id',
        'quantity',
        'invoiced',
        'packed',
        'shipped',
        'delivered',
        'dropshipped',
        'backordered',
        'discount_item_level',
        'discount_type',
        'rate',
        'sales_tax',
        'tax_id',
        'tax_name',
        'tax_rate',
        'tax_amount',
        'amount',
        'created_by',
        'organization_id',
        'clone_status',
        'direct_sale',
        'extra_description',
        'sort_order',
        'platform_type',
        'tax_group_id'
    ];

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

    public function items()
    {
        return $this->belongsTo('App\Models\Item\Item', 'item_id', 'id')->with(['stocks']);
    }

    public function warehouses()
    {
        return $this->hasOne('App\Models\Warehouse','id', 'warehouse_id');
    }

    public function tax()
    {
        return $this->hasOne('App\Models\Tax', 'id', 'tax_id');
    }

    public function salesOrder()
    {
        return $this->belongsTo('App\Models\SalesOrder\SalesOrder', 'sales_order_id', 'id')->with(['contact']);
    }

    /**
     * @param $value
     * @return float
     */
    public function getQuantityAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getInvoicedAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getPackedAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getShippedAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getDeliveredAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getDropshippedAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getBackorderedAttribute($value)
    {
        return formatNumber($value,'quantity');
    }

    /**
     * @param $value
     * @return float
     */
    public function getDiscountItemLevelAttribute($value)
    {
        return $this->discount_type == 'percent' ? formatNumber($value,'percent') : formatNumber($value,'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getRateAttribute($value)
    {
        return formatNumber($value,'item_rate');
    }

    /**
     * @param $value
     * @return float|null
     */
    public function getTaxRateAttribute($value)
    {
        return isset($value) ? formatNumber($value,'tax_rate') : null;
    }

    /**
     * @param $value
     * @return float|null
     */
    public function getTaxAmountAttribute($value)
    {
        return isset($value) ? formatNumber($value,'price') : null;
    }

    /**
     * @param $value
     * @return float
     */
    public function getAmountAttribute($value)
    {
        return formatNumber($value,'price');
    }

    /**Total quantity to be shipped
     *
     * @return float
     */
    public static function toBeShippedQuantity()
    {
        $quantityToBeShipped = self::select(
            DB::raw('sum(packed - shipped) AS final')
        )
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first()
            ->final;
        return formatNumber($quantityToBeShipped, 'quantity');
    }

    public static function toBeShippedOrdersQuantity()
    {
      $quantityToBeShipped = self::select('sales_orders.id')
        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
        ->where(['sales_orders.organization_id' => request()->_current_user->current_organization_id])
        ->where('sales_order_item_details.deleted_at', null)
        //->where('sales_order_item_details.dropshipped', 0)
        ->where('sales_orders.deleted_at', null)
        ->whereNotIn('sales_orders.status', ['draft', 'void'])
        ->groupBy('sales_order_item_details.sales_order_id')
        ->havingRaw(DB::raw("sum(packed) > sum(shipped)"))
        ->pluck('sales_orders.id')->count()?:0;

      return formatNumber($quantityToBeShipped, 'quantity');
    }

    /**
     * Total quantity to be delivered
     *
     * @return float
     */
    public static function toBeDeliveredQuantity()
    {
        $quantityToBeDelivered = self::select(
            DB::raw('sum(shipped - delivered) AS final')
        )
            ->where('dropshipped', 0)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first()
            ->final; 
        return formatNumber($quantityToBeDelivered,'quantity');
    }

    public static function toBeDeliveredOrdersQuantity()
    {
      $quantityToBeDelivered = self::select('sales_orders.id')
        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
        ->where(['sales_orders.organization_id' => request()->_current_user->current_organization_id])
        ->where('sales_order_item_details.deleted_at', null)
        ->where('sales_order_item_details.dropshipped', 0)
        ->where('sales_orders.deleted_at', null)
        ->whereNotIn('sales_orders.status', ['draft', 'void'])
        ->groupBy('sales_order_item_details.sales_order_id')
        ->havingRaw(DB::raw("sum(shipped) > sum(delivered)"))
        ->pluck('sales_orders.id')->count()?:0;

      return formatNumber($quantityToBeDelivered,'quantity');
    }
}
