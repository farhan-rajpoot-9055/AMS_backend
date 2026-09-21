<?php

namespace Database\Seeders;

use App\Models\Modules\ModulesPermissions;
use Illuminate\Database\Seeder;

class ModulePermissionUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $modulePermissions = ModulesPermissions::all()->map->only('created_by','organization_id');
        $modulePermissionsUnique = $modulePermissions->unique('organization_id');
        $modulePermissionsUnique->values()->all();
        foreach ($modulePermissionsUnique as $modulePermission){
            ModulesPermissions::firstOrCreate([
                'general_modules_id' => 4,
                'set_status' => 0,
                'organization_id' =>$modulePermission['organization_id'],
                'platform_type' => '["books"]',
                'created_by' => $modulePermission['created_by']
            ]);

        }

    }
}
