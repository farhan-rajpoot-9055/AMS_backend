<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Stock extends BaseModel
{
    use SoftDeletes;

    protected $table = 'stocks';

    protected $fillable = [
        'item_id',
        'warehouse_id',
        'opening_quantity',
        'physical_quantity',
        'accounting_quantity',
        'is_active',
        'created_by',
        'organization_id',
        'created_at',
        'updated_at',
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
     * @param $value
     */
    public function setOpeningQuantityAttribute($value)
    {
        $this->attributes['opening_quantity'] = formatNumber($value, 'quantity');
    }

    /**
     * @param $value
     */
    public function setPhysicalQuantityAttribute($value)
    {
        $this->attributes['physical_quantity'] = formatNumber($value, 'quantity');
    }

    /**
     * @param $value
     */
    public function setAccountingQuantityAttribute($value)
    {
        $this->attributes['accounting_quantity'] = formatNumber($value, 'quantity');
    }

    public function warehouse()
    {
        return $this->hasOne('App\Models\Warehouse', 'id', 'warehouse_id')->with(['country']);
    }

    public function item()
    {
        return $this->hasOne('App\Models\Item\Item', 'id', 'item_id');
    }

}
