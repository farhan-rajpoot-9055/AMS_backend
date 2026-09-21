<?php

namespace Database\Seeders;

use App\Models\Organization\DefaultUserOrganization;
use App\Models\Organization\Organization;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\PackagePlan\OrganizationPackagePlanHistory;
use App\Models\PackagePlan\PackagePlan;
use Illuminate\Database\Seeder;
use DB;

class OrganizationsPackagePlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizationsHavingPackagePlans=[];
        $organizationsHavingNoPackagePlans=[];
        $packagePlan = PackagePlan::where('id',1)->first();
        $organizations = Organization::with('organizationPlan')->get();
        foreach ($organizations as $organization) {
           if($organization->organizationPlan){
            $organizationsHavingPackagePlans[]=$organization->id;
           }else{
            $orgId = $organization->id;
            $userId =  $organization->owner_id;
            $organizationsHavingNoPackagePlans[]=[
                'organization_id'=>$orgId,
                'user_id'=>$userId,
                   ];
           }
        }

        
//         $results = DB::table('organizations')
//     ->select('*')
//     ->whereNotExists(function ($query) {
//         $query->from('organization_package_plan')
//             ->select('*')
//             ->where('organizations.id','=',DB::raw('organization_package_plan.organization_id'));
//     })
//     ->get();

// return $results;

        foreach ($organizationsHavingNoPackagePlans as $newPackage) {
            OrganizationPackagePlan::firstOrCreate([
                'organization_id'               => $newPackage['organization_id'],
                'package_plan_id'               => $packagePlan->id,
                'user_id'                       => $newPackage['user_id'],
                'name'                          => $packagePlan->name,
                'slug'                          => $packagePlan->slug,
                'price'                         => $packagePlan->price,
                'package_duration'              => $packagePlan->duration,
                'currency'                      => NULL,
                'start_time'                    => "2023-01-19 10:52:08",
                'expire_time'                   => "2023-02-19 23:59:59",
                'month_start'                   => "2023-01-19 10:52:08",
                'month_end'                     => "2023-02-18 23:59:59",
                'description'                   => $packagePlan->description,
                'warehouses_limit'              => $packagePlan->warehouses_limit,
                'organization_users_limit'      => $packagePlan->organization_users_limit,
                'orders_limit'                  => $packagePlan->orders_limit,
                'purchase_orders_limit'         => $packagePlan->purchase_orders_limit,
                'invoices_limit'                => $packagePlan->invoices_limit,
                'bills_limit'                   => $packagePlan->bills_limit,
                'sales_orders_limit'            => $packagePlan->sales_orders_limit,
                'contacts_limit'                => $packagePlan->contacts_limit,
                'items_limit'                   => $packagePlan->items_limit,
                'status'                        => $packagePlan->status,
                'enabled'                       => $packagePlan->enabled,
                'is_trial'                      => 0,
                'is_trial_availed'              => 0,
                'purchase_in_trial'             => 0,
                'is_down_grade_plan'            => 0,
                'is_up_grade_plan'              => 0,
                'set_by_admin'                  => 0,
                'package_plan_page_visibility'  => 0,
                'discount_type'                 => "percentage",
                'discount'                      => 0.00
    
            ]);

            OrganizationPackagePlanHistory::firstOrCreate([
                'organization_id'               => $newPackage['organization_id'],
                'package_plan_id'               => $packagePlan->id,
                'user_id'                       => $newPackage['user_id'],
                'name'                          => $packagePlan->name,
                'slug'                          => $packagePlan->slug,
                'price'                         => $packagePlan->price,
                'package_duration'              => $packagePlan->duration,
                'start_time'                    => "2023-01-19 10:52:08",
                'expire_time'                   => "2023-02-19 23:59:59",
                'description'                   => $packagePlan->description,
                'warehouses_limit'              => $packagePlan->warehouses_limit,
                'organization_users_limit'      => $packagePlan->organization_users_limit,
                'orders_limit'                  => $packagePlan->orders_limit,
                'purchase_orders_limit'         => $packagePlan->purchase_orders_limit,
                'invoices_limit'                => $packagePlan->invoices_limit,
                'bills_limit'                   => $packagePlan->bills_limit,
                'sales_orders_limit'            => $packagePlan->sales_orders_limit,
                'contacts_limit'                => $packagePlan->contacts_limit,
                'items_limit'                   => $packagePlan->items_limit,
                'status'                        => $packagePlan->status,
                'enabled'                       => $packagePlan->enabled,
                'is_trial'                      => 0,
                'purchase_in_trial'             => 0,
                'is_down_grade_plan'            => 0,
                'is_up_grade_plan'              => 0,
                'set_by_admin'                  => 0,
                'discount_type'                 => "percentage",
                'discount'                      => 0.00
    
            ]);
    
    
        }
        $this->command->info('Package Plan created.');
      
       
    }
}
