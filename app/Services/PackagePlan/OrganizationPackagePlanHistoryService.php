<?php

namespace App\Services\PackagePlan;

use App\Models\PackagePlan\OrganizationPackagePlanHistory;

class OrganizationPackagePlanHistoryService
{

    /**
     * Create a Organization Package Plan History
     *
     * @param array $data
     * @return mixed
     */
    public function store($organizationId,$ownerId,$package, $trial, $upgrade, $downgrade, $startTime, $expireTime)
    {
        return OrganizationPackagePlanHistory::create(
            [
                'organization_id' => $organizationId,
                'package_plan_id' => $package->id,
                'user_id' => $ownerId,
                'name' => $package->name,
                'slug' => $package->slug,
                'price' => $package->price,
                'package_duration' => $package->duration,
                'start_time' => $startTime,
                'expire_time' => $expireTime,
                'description' => $package->description,
                'warehouses_limit' => $package->warehouses_limit,
                'organization_users_limit' => $package->organization_users_limit,
                'orders_limit' => $package->orders_limit,
                'purchase_orders_limit' => $package->purchase_orders_limit,
                'invoices_limit' => $package->invoices_limit,
                'bills_limit' => $package->bills_limit,
                'sales_orders_limit' => $package->sales_orders_limit,
                'items_limit' => $package->items_limit,
                'contacts_limit' => $package->contacts_limit,
                'enabled' => 1,
                'status' => 1,
                'is_trial' => $trial,
                'is_down_grade_plan' => $downgrade,
                'is_up_grade_plan' => $upgrade,
                'purchase_in_trial' => 0,
                'discount' => $package->discount ? $package->discount : 0,
                'discount_type' => $package->discount_type? $package->discount_type : 'percentage',
            ]
        );
    }

}
