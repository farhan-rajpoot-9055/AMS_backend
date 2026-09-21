<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;
use App\Models\Organization\Organization;
use App\Services\Modules\ModulesPermissionsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class RemoveModulePermissionsWithNullNameAndSlug extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizationIds = Organization::whereJsonContains('platform_type',config('app.platformtype_name'))
            ->pluck('id')->toArray();
        $generalModules = GeneralModules::whereJsonContains('platform_type',config('app.platformtype_name'))
            ->where('active',1);
        $generalModuleIds = $generalModules->pluck('id')->toArray();
        $generalData = $generalModules->get();

        //update ModulePermission name and slug
        $allGeneralModules = GeneralModules::all();
        if($allGeneralModules){
            foreach ($allGeneralModules as $generalModule) {
                ModulesPermissions::where('general_modules_id', $generalModule->id)->update([
                    'name' => $generalModule->name,
                    'slug' => $generalModule->slug,
                ]);
                echo $generalModule->id.' ---> '.$generalModule->name.' and '.$generalModule->slug."\r\n";
                echo "\t"."name and slug updated. \r\n";
            }
        }

        //remove duplicate entries and if there is no entry against an organization then create entries
        foreach ($organizationIds as $organizationId) {
            $organization = Organization::where('id', $organizationId)->first();
            $organizationOwner = $organization->owner_id;
            foreach ($generalModuleIds as $generalModuleId) {
                $modulePermissions = ModulesPermissions::where('organization_id',$organizationId)
                    ->where('general_modules_id',$generalModuleId)
                    ->whereJsonContains('platform_type',config('app.platformtype_name'))->get();
                if(count($modulePermissions) > 0){
                    $firstIndexModule = $modulePermissions[0]['id'];
                    ModulesPermissions::where('id', '!=' , $firstIndexModule)
                        ->where('name',$modulePermissions[0]['name'])
                        ->where('organization_id', $organizationId)
                        ->forceDelete();
                }else{
                    with(new ModulesPermissionsService())->storeModulesPermissions( $organizationOwner, $organizationId,$generalData);
                    break;
                }
            }
        }
    }
}
