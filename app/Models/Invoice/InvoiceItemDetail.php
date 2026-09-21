<?php

namespace App\Models\Invoice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Scopes\PlatformTypeScope;

class InvoiceItemDetail extends BaseModel
{
    protected $table = "invoice_item_details";
    use SoftDeletes;

    protected $fillable = [
        'invoice_id',
        'item_id',
        'item_name',
        'sales_order_id',
        'sales_order_item_detail_id',
        'warehouse_id',
        'quantity',
        'discount_item_level',
        'discount_type',
        'rate',
        'exchanged_rate',
        'exchanged_amount',
        'exchanged_tax_amount',
        'exchanged_discount_item_level',
        'tax_id',
        'tax_name',
        'tax_rate',
        'tax_amount',
        'amount',
        'created_by',
        'organization_id',
        'extra_description',
        'sort_order',
        'platform_type',
        'tax_group_id',
        'estimate_item_detail_id',
        'estimate_id'
    ];

    public function item()
    {
        return $this->belongsTo('App\Models\Item\Item', 'item_id', 'id')->with(['stocks']);
    }

    public function tax()
    {
        return $this->hasOne('App\Models\Tax', 'id', 'tax_id');
    }

    public function salesOrderItemDetail()
    {
        return $this->hasOne('App\Models\SalesOrder\SalesOrderItemDetail', 'id', 'sales_order_item_detail_id');
    }

    public function invoice(){
        return $this->hasOne('App\Models\Invoice\Invoice', 'id','invoice_id')->with('customer');
    }
    public function warehouses()
    {
        return $this->hasOne('App\Models\Warehouse','id', 'warehouse_id');
    }

    /**
     * @param $value
     * @return float
     */
    public function getQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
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
    public function getExchangedDiscountItemLevelAttribute($value)
    {
        return $this->discount_type == 'percent' ? formatNumber($value,'percent') : formatNumber($value,'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getRateAttribute($value)
    {
        return formatNumber($value, 'item_rate');
    }


    /**
     * @param $value
     * @return float
     */
    public function getExchangedRateAttribute($value)
    {
        return formatNumber($value, 'item_rate');
    }

    /**
     * @param $value
     * @return float|null
     */
    public function getTaxRateAttribute($value)
    {
        return isset($value) ? formatNumber($value, 'tax_rate') : null;
    }

    /**
     * Sets tax amount
     *
     * @param $value
     */
    public function getTaxAmountAttribute($value)
    {
        return isset($value) ? formatNumber($value, 'price') : null;
    }

    /**
     * Sets tax amount
     *
     * @param $value
     */
    public function getExchangedTaxAmountAttribute($value)
    {
        return isset($value) ? formatNumber($value, 'price') : null;
    }

    /**
     * Sets amount
     *
     * @param $value
     */
    public function getAmountAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Sets amount
     *
     * @param $value
     */
    public function getExchangedAmountAttribute($value)
    {
        return formatNumber($value, 'price');
    }
 
     /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
//        static::addGlobalScope(new PlatformTypeScope);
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

}
