<?php

namespace App\Models\Item;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
class ItemAdjustmentDetail extends BaseModel
{
    use SoftDeletes;

    protected $table = 'item_adjustment_details';

    protected $fillable = [
        'item_adjustment_id',
        'item_id',
        'amount',
        'created_by',
        'organization_id',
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
    
    public function item()
    {
        return $this->hasOne('App\Models\Item\Item', 'id', 'item_id');
    }

    public function itemAdjustment()
    {
        return $this->hasOne('App\Models\Item\ItemAdjustment', 'id', 'item_adjustment_id');
    }

}
