<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization\Organization;

class ModulePermissionsUpdateForBooks3OnlySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $platformTypes = ['["ims"]','["books"]'];
        $imsOrganizations = Organization::all();

        foreach ($platformTypes as $platformType){
            foreach ($imsOrganizations as $imsOrganization) {
                $generalModules = \App\Models\Modules\GeneralModules::where('active', 1)->get();

                foreach ($generalModules as $gModule) {
                    \App\Models\Modules\ModulesPermissions::updateOrCreate([
                        'general_modules_id' => $gModule->id,
                        'organization_id'    => $imsOrganization->id,
                        'platform_type'      => $platformType,
                    ], [
                        'name'            => $gModule->name,
                        'slug'            => $gModule->slug,
                        'set_status'      => 1,
                        'created_by'      => $imsOrganization->owner_id,
                    ]);
                }

                echo "Module permission for Organization {$imsOrganization->name} (ID: {$imsOrganization->id}) has been updated\r\n";
            }
        }

    }


}
