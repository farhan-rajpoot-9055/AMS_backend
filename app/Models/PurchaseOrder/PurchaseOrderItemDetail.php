<?php

namespace App\Models\PurchaseOrder;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrderItemDetail extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'purchase_order_item_details';

    /**
     * @var array
     */
    protected $fillable = [
        'purchase_order_id',
        'item_id',
        'item_name',
        'rate',
        'quantity',
        'billed_quantity',
        'received_quantity',
        'cancelled_quantity',
        'amount',
        'tax_id',
        'tax_group_id',
        'tax_name',
        'tax_rate',
        'tax_amount',
        'account_id',
        'created_by',
        'organization_id',
        'direct_purchase',
        'extra_description',
        'sort_order',
        'platform_type'
    ];

    /**
     * Returns the formatted quantity
     *
     * @param $value
     * @return string
     */
    public function getQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
    }

    /**
     * Returns the formatted billed quantity
     *
     * @param $value
     * @return float
     */
    public function getBilledQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
    }

    /**
     * Returns the formatted received quantity
     *
     * @param $value
     * @return float
     */
    public function getReceivedQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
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
     * Returns the formatted cancelled quantity
     *
     * @param $value
     * @return float
     */
    public function getCancelledQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
    }

    /**
     * Returns formatted rate
     *
     * @param $value
     * @return float
     */
    public function getRateAttribute($value)
    {
        return formatNumber($value, 'item_rate');
    }

    /**
     * Returns formatted tax rate
     *
     * @param $value
     * @return float|null
     */
    public function getTaxRateAttribute($value)
    {
        return isset($value) ? formatNumber($value, 'tax_rate') : null;
    }

    /**
     * Returns formatted tax amount
     *
     * @param $value
     * @return float|null
     */
    public function getTaxAmountAttribute($value)
    {
        return isset($value) ? formatNumber($value, 'price') : null;
    }

    /**
     * Returns the formatted amount
     *
     * @param $value
     * @return float
     */
    public function getAmountAttribute($value)
    {
        return formatNumber($value, 'price');
    }


    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function tax()
    {
        return $this->hasOne('App\Models\Tax', 'id', 'tax_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function purchaseOrder()
    {
        return $this->hasOne('App\Models\PurchaseOrder\PurchaseOrder', 'id', 'purchase_order_id');
    }

    public function purchaseOrderForItem()
    {
        return $this->hasOne('App\Models\PurchaseOrder\PurchaseOrder', 'id', 'purchase_order_id')->with('vendorName');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function item()
    {
        return $this->hasOne('App\Models\Item\Item', 'id', 'item_id')->with('stocks');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function account()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'account_id')->with('accountGroup');
    }

}
