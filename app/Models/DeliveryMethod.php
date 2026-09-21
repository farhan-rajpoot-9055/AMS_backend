<?php

namespace App\Models;

use App\Models\BaseModel;
//use App\Models\SalesOrder\SalesOrder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeliveryMethod extends BaseModel
{
    use SoftDeletes, HasFactory ;

    protected $table = 'delivery_methods';

    protected $fillable = [
        'name',
        'created_by',
        'organization_id',
        'sortorder',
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
     * Find delivery method id for a specific organization
     *
     * @param  integer $deliveryMethodsId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($deliveryMethodsId, $organizationId)
    {
        return self::where('id', $deliveryMethodsId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Check that delivery method is already used in any of a specific organization
     *
     * @param  integer $deliveryMethodsId
     * @param  integer $organizationId
     * @return bool
     */
    public static function hasUsed($deliveryMethodsId, $organizationId)
    {
        if (SalesOrder::where('organization_id', $organizationId)
                ->where('delivery_method_id', $deliveryMethodsId)->first()
        ) {
            return true;
        }

        return false;
    }

    public static function defaultDeliveryMethods()
    {
        return [
            [
                
                'name' => 'DHL',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'FedEx',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Pathao',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ]
        ];
    }
}
