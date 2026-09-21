<?php

namespace App\Models\Bill;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillReceive extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'bill_receive';

    /**
     * @var array
     */
    protected $fillable = [
        'id',
        'purchase_order_id',
        'bill_id',
        'receive_id',
        'created_by',
        'organization_id',
        'is_active',
        'platform_type'
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function bill()
    {
        return $this->belongsTo('App\Models\Bill\Bill', 'bill_id', 'id')->with('billItemDetails');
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
