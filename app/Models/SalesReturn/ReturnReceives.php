<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReturnReceives extends BaseModel
{
    use SoftDeletes;

    protected $table = "return_receives";

    protected $fillable = [
        'sale_order_id',
        'sales_return_id',
        'return_receives_no',
        'customer_id',
        'created_by',
        'organization_id',
        'return_receive_status',
        'return_receive_date',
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

    public function returnReceivesDetails()
    {
      return $this->hasMany('App\Models\SalesReturn\ReturnReceiveDetails', 'return_receive_id', 'id')->with(['items'])->orderBy('sort_order');
    }

    public function customer()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    public function organization()
    {
        return $this->hasOne('App\Models\Organization\Organization', 'id', 'organization_id');
    }

    public function salesOrder()
    {
        return $this->hasOne('App\Models\SalesOrder\SalesOrder', 'id', 'sale_order_id');
    }

    /**
     * Sets return_receive_date
     *
     * @param $value
     */
    /*public function setReturnReceiveDateAttribute($value)
    {
        $this->attributes['return_receive_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/
}
