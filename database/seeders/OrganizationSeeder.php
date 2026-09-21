<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Organization\Organization;
use DB;

class OrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Organization::firstOrCreate([
                'name' => 'Apple',
                'organization_type_id' => 1,
                'company_street' => '221 baker street',
                'company_province' => 'London',
                'company_postal_code' => '1209',
                'company_city' => 'London',
                'country_id' => 1,
                'company_website' => 'www.apple.tk',
                'primary_contact_name' => null,
                'primary_contact_email' => null,
                'primary_warehouse_id' => 1,
                'inventory_start_date' => '2017-10-05 00:00:00',
                'fiscal_year_id' => 2,
                'time_zone' => 'Asia/Dhaka',
                'phone' => '83839229',
                'base_currency_id' => 1,
                'is_active' => 1,
                'owner_id' => 1,
                'platform_type' => config('app.platform_type'),
                'created_by_platform' => config('app.platform_type'),
                'created_at' => '2017-10-02 23:01:46',
                'updated_at' => '2017-10-02 23:03:12',
                'deleted_at' => null
        ]);
    }
}
