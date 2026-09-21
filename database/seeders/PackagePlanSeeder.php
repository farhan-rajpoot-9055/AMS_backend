<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

use App\Models\PackagePlan\PackagePlan;
use Carbon\Carbon;

class PackagePlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $package_plan = PackagePlan::where(['slug' => 'basic-package-three-months','slug' => 'standard-package-three-months','slug' => 'professional-package-three-months'])->first();
        if(!$package_plan) {
            $packagePlans = [
                [
                    'name' => 'Free Package',
                    'slug' => 'free-package',
                    'price' => 0.00,
                    'duration' => '1 Months',
                    'description' => NULL,
                    'warehouses_limit' => 2,
                    'organization_users_limit' => 2,
                    'orders_limit' => NULL,
                    'purchase_orders_limit' => NULL,
                    'invoices_limit' => 15,
                    'bills_limit' => 1,
                    'sales_orders_limit' => NULL,
                    'items_limit' => 500,
                    'contacts_limit' => 500,
//                    'status' => NULL,
                    'enabled' => 1,
                    'sort_order' => 1,
                    'priority' => 1,
                    'admin_user_id' => 1,
                    'trial_package' => 0,
                ],
                [
                    'name' => 'Basic Package',
                    'slug' => 'basic-package-three-months',
                    'price' => 103.50,
                    'duration' => '3 Months',
                    'description' => NULL,
                    'warehouses_limit' => 5,
                    'organization_users_limit' => 10,
                    'orders_limit' => NULL,
                    'purchase_orders_limit' => NULL,
                    'invoices_limit' => 2000,
                    'bills_limit' => 2000,
                    'sales_orders_limit' => NULL,
                    'items_limit' => NULL,
                    'contacts_limit' => NULL,
//                    'status' => NULL,
                    'enabled' => 1,
                    'sort_order' => 2,
                    'priority' => 2,
                    'admin_user_id' => 1,
                    'trial_package' => 0,
                ],
                [
                    'name' => 'Standard Package',
                    'slug' => 'standard-package-three-months',
                    'price' => 178.50,
                    'duration' => '3 Months',
                    'description' => NULL,
                    'warehouses_limit' => 5,
                    'organization_users_limit' => 15,
                    'orders_limit' => NULL,
                    'purchase_orders_limit' => NULL,
                    'invoices_limit' => 10000,
                    'bills_limit' => 10000,
                    'sales_orders_limit' => NULL,
                    'items_limit' => NULL,
                    'contacts_limit' => NULL,
//                    'status' => NULL,
                    'enabled' => 1,
                    'sort_order' => 3,
                    'priority' => 3,
                    'trial_package' => 0,
                    'admin_user_id' => 1,
                ],
                [
                    'name' => 'Professional Package',
                    'slug' => 'professional-package-three-months',
                    'price' => 343.50,
                    'duration' => '3 Months',
                    'description' => NULL,
                    'warehouses_limit' => 10,
                    'organization_users_limit' => 20,
                    'orders_limit' => NULL,
                    'purchase_orders_limit' => NULL,
                    'invoices_limit' => 30000,
                    'bills_limit' => 30000,
                    'sales_orders_limit' => NULL,
                    'items_limit' => NULL,
                    'contacts_limit' => NULL,
//                    'status' => NULL,
                    'enabled' => 1,
                    'sort_order' => 4,
                    'priority' => 4,
                    'trial_package' => 1,
                    'admin_user_id' => 1,
                ]
            ];
            PackagePlan::insert($packagePlans);
        }
    }
}
