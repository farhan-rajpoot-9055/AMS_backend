<?php

namespace App\Models\PackagePlan;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;

class OrganizationPackagePlan extends BaseModel
{
    use SoftDeletes;
    protected $table = 'organization_package_plan';
    protected $fillable = [
        'organization_id',
        'package_plan_id',
        'user_id',
        'name',
        'slug',
        'price',
        'package_duration',
        'start_time',
        'expire_time',
        'month_start',
        'month_end',
        'description',
        'warehouses_limit',
        'organization_users_limit',
        'orders_limit',
        'purchase_orders_limit',
        'invoices_limit',
        'bills_limit',
        'sales_orders_limit',
        'items_limit',
        'contacts_limit',
        'enabled',
        'status',
        'is_trial',
        'is_trial_availed',
        'is_down_grade_plan',
        'is_up_grade_plan',
        'purchase_in_trial',
        'set_by_admin',
        'package_plan_page_visibility',
        'discount_type',
        'discount'
    ];

    public function user() {
        return $this->belongsTo('App\Models\User', 'user_id', 'id');
    }

    /*public function package_plan() {
        return $this->belongsTo('App\Models\PackagePlan\PackagePlan', 'package_plan_id', 'id');
    }*/

    public function package_plan() {
        return $this->hasOne('App\Models\PackagePlan\PackagePlan', 'id', 'package_plan_id');
    }

    public function organization() {
        return $this->belongsTo('App\Models\Organization\Organization', 'organization_id', 'id');
    }
}
