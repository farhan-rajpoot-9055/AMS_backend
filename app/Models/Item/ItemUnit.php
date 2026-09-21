<?php

namespace App\Models\Item;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ItemUnit extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'item_units';

    protected $fillable = [
        'name',
        'created_by',
        'organization_id',
        'sortorder',
        'platform_type'
    ];

    /**
     * Find unit for a specific organization
     *
     * @param string $name
     * @param integer $organizationId
     * @return mixed
     */
    public static function nameExists($name, $organizationId)
    {
        return self::where('name', $name)
            ->where(function($query) use ($organizationId){
                $query->where('organization_id', $organizationId)
                    ->whereNull('organization_id');
            })
            ->exists();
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

    public static function defaultItemUnits()
    {
        return [
            [
                
                'name' => 'kg',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'piece',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'litre',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ]
        ];
    }
}
