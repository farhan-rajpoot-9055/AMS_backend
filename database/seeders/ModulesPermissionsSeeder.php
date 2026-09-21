<?php

namespace Database\Seeders;

use App\Models\Modules\ModulesPermissions;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use DB;

class ModulesPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $modulesPermissions = ModulesPermissions::where(['created_by' => 1,'organization_id' => 1])->get();
        if(!count($modulesPermissions) > 0){

            DB::table('modules_permissions')->insert([
                [
                    'general_modules_id' => 1,
                    'set_status' => 1,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 2,
                    'set_status' => 1,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 3,
                    'set_status' => 1,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 5,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 6,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 7,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 8,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 9,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 12,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ],
                [
                    'general_modules_id' => 13,
                    'set_status' => 0,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => 1,
                    'created_at' => Carbon::now()
                ]
            ]);
        }
    }
}
