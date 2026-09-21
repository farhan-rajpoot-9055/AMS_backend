<?php

namespace App\Models\PackagePlan;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackagePlan extends BaseModel
{
    use SoftDeletes;

    protected $table = 'package_plans';
    protected $fillable = [
        'name',
        'slug',
        'price',
        'duration',
        'description',
        'warehouses_limit',
        'organization_users_limit',
        'orders_limit',
        'purchase_orders_limit',
        'invoices_limit',
        'bills_limit',
        'sales_orders_limit',
        'status',
        'enabled',
        'admin_user_id',
        'items_limit',
        'contacts_limit',
        'priority',
        'sort_order',
        'trial_package',
        'discount',
        'discount_type',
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

}
