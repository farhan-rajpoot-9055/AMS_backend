<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Account\AccountGroup;
use DB;

class AccountGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $accountGroups = [
            [
                
                'name' => 'General IAS',
                'type' => 'sales',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ],
            [
                
                'name' => 'General Periodic Supplier Statement',
                'type' => 'sales',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ],
            [
                
                'name' => 'General A-ONE Suppliers',
                'type' => 'purchase',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ],
            [
                
                'name' => 'General Best Suppliers',
                'type' => 'purchase',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ],
            [

                'name' => 'Bank',
                'type' => 'paid_through',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ],
            [

                'name' => 'Cash',
                'type' => 'paid_through',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ],
            [

                'name' => 'Other Current Liability',
                'type' => 'paid_through',
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => 1,
                'organization_id' => 1
            ]
        ];
        foreach ($accountGroups as $accountGroup) {
            AccountGroup::firstOrCreate($accountGroup);
        }
    }
}
