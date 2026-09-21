<?php

namespace App\Models\Item;

use App\Models\BaseModel;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemAdjustment extends BaseModel
{
    use SoftDeletes;

    protected $table = 'item_adjustments';

    /**
     * @var string
     */
    protected $indexConfigurator = ItemAdjustmentIndexConfigurator::class;
    protected $appends = ['user_name', 'warehouse_name'];
    protected $fillable = [
        'adjustment_date',
        'type',
        'reason',
        'description',
        'reference_no',
        'is_active',
        'account_id',
        'warehouse_id',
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
     *
     * @return string
     */
    public function getUserNameAttribute()
    {
      $user = User::where('id',$this->created_by)->first();
      return $user->name;
    }

    /**
     * 
     * @return string
     */
    public function getWarehouseNameAttribute()
    {
        $warehouse = Warehouse::where('id',$this->warehouse_id)->first();
        return $warehouse->name;
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'description' => strtolower($this->description),
            'reason' => strtolower($this->reason),
            'warehouse' => strtolower($this->warehouse['name']),
            'adjusted_by' => strtolower($this->itemAdjustmentCreatedBy['name']),
            'account' => strtolower($this->account['title']),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
        'properties' => [
            'id' => ['type' => 'integer'],
            'description' => ['type' => 'text'],
            'reason' => ['type' => 'text'],
            'warehouse' => ['type' => 'text'],
            'adjusted_by' => ['type' => 'text'],
            'account' => ['type' => 'text'],
            'organization_id' => ['type' => 'integer']
        ]
    ];

    /**
     * Sets adjustment date
     *
     * @param $value
     */
    /*public function setAdjustmentDateAttribute($value)
    {
        $this->attributes['adjustment_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of adjustment date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getAdjustmentDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function itemAdjustmentDetails()
    {
        return $this->hasMany('App\Models\Item\ItemAdjustmentDetail', 'item_adjustment_id', 'id')->with(['item']);
    }

    public function itemAdjustmentCreatedBy()
    {
        return $this->hasOne('App\Models\User', 'id', 'created_by');
    }

    public function account()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'account_id')->with('accountGroup');
    }

    public function warehouse()
    {
        return $this->hasOne('App\Models\Warehouse', 'id', 'warehouse_id');
    }

    /**
     * Checks if an item adjustment exists for a given id
     *
     * @param $id
     * @param $organizationId
     * @return mixed
     */
    public static function doesItemAdjustmentExist($id, $organizationId)
    {
        return ItemAdjustment::where('id', $id)
            ->where('organization_id', $organizationId)
            ->exists();
    }

}
