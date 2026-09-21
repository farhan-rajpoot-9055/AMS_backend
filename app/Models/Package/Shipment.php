<?php

namespace App\Models\Package;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends BaseModel
{
    use SoftDeletes;

    protected $table = "shipments";

    protected $fillable = [
        'shipment_no',
        'package_id',
        'shipment_date',
        'status',
        'carrier',
        'tracking_no',
        'shipping_charge',
        'note',
        'is_active',
        'sales_order_id',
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

    /**
     *  Sets shipment date
     *
     * @param $value
     */
   /* public function setShipmentDateAttribute($value)
    {
        $this->attributes['shipment_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of shipment date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getShipmentDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * @param $value
     * @return float
     */
    public function getShippingChargeAttribute($value)
    {
        return formatNumber($value, 'price');
    }
}
