<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Warehouse;
use DB;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $warehouses = [
            [
                
                'name' => 'FEDEX SUPERHUB',
                'address' => '1120 N Street Sacramento',
                'city' => 'Sacramento',
                'state' => 'Sacramento',
                'country_id' => '1',
                'zip_code' => '3342',
                'phone' => '7074456600',
                'email' => 'fedex@gmail.com',
                'is_active' => 1,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 03:44:25',
                'updated_at' => '2017-10-11 03:44:25',
                'deleted_at' => null
            ],
            [
                
                'name' => 'EASTERN DIPLOMATIC',
                'address' => '3700 Eureka, CA 95502',
                'city' => 'Scranton',
                'state' => 'Scranton',
                'country_id' => '2',
                'zip_code' => '3242',
                'phone' => '8074256600',
                'email' => 'eastern_diplomatic@gmail.com',
                'is_active' => 1,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2018-10-11 02:33:25',
                'updated_at' => '2018-10-11 02:33:25',
                'deleted_at' => null
            ],
            [
                
                'name' => 'DACCA WAREHOUSE LTD',
                'address' => '1657 Riverside Drive Redding',
                'city' => 'Ohio',
                'state' => 'Ohio',
                'country_id' => '3',
                'zip_code' => '5742',
                'phone' => '1074456600',
                'email' => 'dacca_warehouse@gmail.com',
                'is_active' => 1,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-11-11 06:44:25',
                'updated_at' => '2017-11-11 06:44:25',
                'deleted_at' => null
            ],
            [
                
                'name' => 'UPS WORLDPORT',
                'address' => '7100 Athens Place',
                'city' => 'Washington',
                'state' => 'Washington',
                'country_id' => '4',
                'zip_code' => '1242',
                'phone' => '5574456600',
                'email' => 'ups_worldport@gmail.com',
                'is_active' => 1,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-03-11 03:44:25',
                'updated_at' => '2017-03-11 03:44:25',
                'deleted_at' => null
            ]

        ];
        foreach ($warehouses as $warehouse) {
            Warehouse::firstOrCreate($warehouse);
        }
    }
}
