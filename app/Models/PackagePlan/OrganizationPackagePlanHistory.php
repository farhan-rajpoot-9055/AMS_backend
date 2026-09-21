<?php

namespace App\Models\PackagePlan;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationPackagePlanHistory extends BaseModel
{
    use SoftDeletes;
    protected $table = 'organization_package_plan_history';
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
        'transaction_id',
        'enabled',
        'status',
        'is_trial',
        'purchase_in_trial',
        'is_down_grade_plan',
        'is_up_grade_plan',
        'set_by_admin',
        'discount',
        'discount_type'
    ];

    public function user() {
        return $this->belongsTo('App\Models\User', 'user_id', 'id');
    }

    public function package_plan() {
        return $this->belongsTo('App\Models\PackagePlan', 'package_plan_id', 'id');
    }

    public function organization() {
        return $this->belongsTo('App\Models\Organization\Organization', 'organization_id', 'id');
    }
}
