<?php

namespace App\Models\Bill;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillItemDetail extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'bill_item_details';

    /**
     * @var array
     */
    protected $fillable = [
        'bill_id',
        'purchase_order_id',
        'purchase_order_item_detail_id',
        'item_id',
        'item_name',
        'quantity',
        'rate',
        'amount',
        'tax_id',
        'tax_group_id',
        'tax_name',
        'tax_rate',
        'account_id',
        'warehouse_id',
        'is_active',
        'created_by',
        'organization_id',
        'extra_description',
        'sort_order',
        'platform_type'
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

    /**
     * Returns the formatted quantity
     *
     * @param $value
     * @return float
     */
    public function getQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
    }

    /**
     * Returns the formatted rate
     *
     * @param $value
     * @return float
     */
    public function getRateAttribute($value)
    {
        return formatNumber($value, 'item_rate');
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
     * Returns the formatted tax rate
     *
     * @param $value
     * @return float
     */
    public function getTaxRateAttribute($value)
    {
        return formatNumber($value, 'tax_rate');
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
    public function warehouses()
    {
        return $this->hasOne('App\Models\Warehouse','id', 'warehouse_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function purchaseOrderItemDetail()
    {
        return $this->hasOne('App\Models\PurchaseOrder\PurchaseOrderItemDetail', 'id', 'purchase_order_item_detail_id')->with('purchaseOrder');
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
    public function account()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'account_id');
    }

    public function bill(){
        return $this->hasOne('App\Models\Bill\Bill', 'id','bill_id')->with('vendor');
    }

}
