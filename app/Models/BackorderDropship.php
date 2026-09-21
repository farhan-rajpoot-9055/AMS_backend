<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class BackorderDropship extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'backorder_dropship';

    /**
     * @var array
     */
    protected $fillable = [
        'purchase_order_id',
        'purchase_order_item_detail_id',
        'sales_order_id',
        'sales_order_item_detail_id',
        'item_id',
        'quantity',
        'type',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    public function salesOrder()
    {
        return $this->hasOne('App\Models\SalesOrder\SalesOrder', 'id', 'sales_order_id')->with('contact');
    }

    public function purchaseOrder()
    {
        return $this->hasOne('App\Models\PurchaseOrder\PurchaseOrder', 'id', 'purchase_order_id');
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
