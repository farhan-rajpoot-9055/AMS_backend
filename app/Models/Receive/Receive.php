<?php

namespace App\Models\Receive;

use App\Models\BaseModel;
use App\Models\Bill\BillReceive;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receive extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'receives';
    protected $appends = ['is_billed'];

    /**
     * @var array
     */
    protected $fillable = [
        'receive_no',
        'purchase_order_id',
        'receive_date',
        'warehouse_id',
        'created_by',
        'organization_id',
        'is_active',
        'is_received_from_bill',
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
     * Sets receive date
     *
     * @param $value
     */
    /*public function setReceiveDateAttribute($value)
    {
        $this->attributes['receive_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of receive date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getReceiveDateAttribute($value){
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor for is_converted_to_bill attribute
     *
     * @return bool
     */
    public function getIsBilledAttribute()
    {
        return BillReceive::where('receive_id', $this->id)
            ->whereNotNull('bill_id')
            ->exists();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function purchaseOrder()
    {
        return $this->hasOne('App\Models\PurchaseOrder\PurchaseOrder', 'id', 'purchase_order_id')->with(['vendor']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function receiveItemDetails()
    {
        return $this->hasMany('App\Models\Receive\ReceiveItemDetail', 'receive_id', 'id')->with('item');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function billReceives()
    {
        return $this->hasMany('App\Models\Bill\BillReceive', 'receive_id', 'id')->with('bill');
    }

}
