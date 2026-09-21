<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;;

use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeneralModuleUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $generalModules = GeneralModules::all();
        foreach ($generalModules as $generalModule) {
            if ($generalModule->active == 0) {
                $generalModule->update([
                    'active' => 1
                ]);
            }
        }
        $organizations = ModulesPermissions::pluck('organization_id')->toArray();
        $organizationIds = array_unique($organizations);
        foreach ($organizationIds as $organizationId){
            $organization = Organization::where('id',$organizationId)->first();
            //ModulesPermissions::where('organization_id',$organizationId)->withTrashed()->forceDelete();
            echo $organization->id.' --> '.$organization->name. "\r\n";
            foreach ($generalModules as $generalModule) {
                $data = [
                    'general_modules_id' => $generalModule->id,
                    'name' => $generalModule->name,
                    'slug' => $generalModule->slug,
                    'set_status' => 1,
                    'organization_id' => $organizationId,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => $organization->owner_id,
                    'updated_by' => 'system',
                ];
                $modulePermissions = ModulesPermissions::where(['organization_id' => $organizationId, 'slug' => $generalModule->slug])->get();
                if(count($modulePermissions) > 0){
                    foreach ($modulePermissions as $key =>$modulePermission){
                        if($key == 0){
                            $modulePermission->update([
                                'set_status' => $modulePermission->set_status,
                            ]);
                            echo "\t".$generalModule->name.' ----> '.$generalModule->slug.' updated.'."\r\n";
                        }else{
                            $modulePermission->forceDelete();
                        }
                    }
                }else{
                    echo "\t".$generalModule->name.' ----> '.$generalModule->slug.' created.'. "\r\n";
                    ModulesPermissions::create($data);
                }
            }
        }
    }
}
