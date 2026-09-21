<?php

use App\Models\Item\ItemUnit;
use Illuminate\Database\Seeder;

class ItemUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @param null|integer $userId
     * @param null|integer $organizationId
     * @return void
     */
    public function run($userId = null, $organizationId = null)
    {

        DB::table('item_units')->insert([
            [

                'name' => 'kg',
                'created_by' => $userId ?: 1,
                'organization_id' => $organizationId ?: 1,
                'platform_type' => config('app.platform_type')
            ],
            [
                'name' => 'piece',
                'created_by' => $userId ?: 1,
                'organization_id' => $organizationId ?: 1,
                'platform_type' => config('app.platform_type')
            ],
            [

                'name' => 'litre',
                'created_by' => $userId ?: 1,
                'organization_id' => $organizationId ?: 1,
                'platform_type' => config('app.platform_type')
            ]
        ]);

    }
}
