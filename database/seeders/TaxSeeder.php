<?php

use Illuminate\Database\Seeder;
use App\Models\Tax;

class TaxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        DB::table('taxes')->insert([
            [
                
                'name' => '10 percent',
                'rate' => 10,
                'authority' => 'Government',
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 03:44:25',
                'updated_at' => '2017-10-11 03:44:25',
                'deleted_at' => null
            ],
            [
                
                'name' => '20 percent',
                'rate' => 20,
                'authority' => 'Government',
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 03:48:56',
                'updated_at' => '2017-10-11 03:48:56',
                'deleted_at' => null
            ],
            [
                
                'name' => '15 percent',
                'rate' => 15,
                'authority' => 'Government',
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 03:49:25',
                'updated_at' => '2017-10-11 03:49:25',
                'deleted_at' => null
            ],
            [
                
                'name' => '5 percent',
                'rate' => 5,
                'authority' => 'Government',
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 04:44:25',
                'updated_at' => '2017-10-11 04:44:25',
                'deleted_at' => null
            ]

        ]);
    }
}
