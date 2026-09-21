<?php

namespace App\Models\Receive;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceiveItemDetail extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'receive_item_details';

    /**
     * @var array
     */
    protected $fillable = [
        'receive_id',
        'purchase_order_id',
        'purchase_order_item_detail_id',
        'item_id',
        'item_name',
        'quantity',
        'created_by',
        'organization_id',
        'is_active',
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
     * Returns formatted quantity
     *
     * @param $value
     * @return float
     */
    public function getQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function item()
    {
        return $this->belongsTo('App\Models\Item\Item', 'item_id', 'id')->with(['purchaseAccount', 'vendor','stocks']);
    }

    public function purchase_order_item_detail(){
        return $this->hasOne('App\Models\PurchaseOrder\PurchaseOrderItemDetail', 'id','purchase_order_item_detail_id')->with(['account','tax']);
    }
}
