<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;
use Illuminate\Database\Seeder;

class GeneralModuleHideUnusedModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $slugs = ['expense','purchase-order','sales-order','recurring-invoices','recurring-bills','package'];
        foreach ($slugs as $slug){
            $generalModules = GeneralModules::where('slug',$slug)->first();
            if($generalModules){
                $modulePermissions = ModulesPermissions::where('general_modules_id',$generalModules->id)
                    ->wherejsoncontains('platform_type',config('app.platformtype_name'))->get();
                foreach ($modulePermissions as $modulePermission){
                    echo $modulePermission->id ."------------------->\n\r";
                    ModulesPermissions::where('id',$modulePermission->id)->forceDelete();
                }
            }
            GeneralModules::where('slug',$slug)->forceDelete();
        }
        $package = GeneralModules::where('slug','package')->where('module_type','shared')->first();
        if($package){
            $data =[
                'module_type' => 'ims',
                'platform_type' => '["ims"]'
            ];
            GeneralModules::where('id',$package->id)->update($data);
        }

        $PR  = GeneralModules::where('slug','payment-received')->first();
        if($PR){
            $data =[
                'name' => 'Payment Reciepts'
            ];

            GeneralModules::where('id',$PR->id)->update($data);
        }
        $modulesPermissionPR = ModulesPermissions::where('slug','payment-received')->get();
        foreach ($modulesPermissionPR as $modulePermissionPR){
            $data =[
                'name' => 'Payment Reciepts'
            ];

            ModulesPermissions::where('id',$modulePermissionPR->id)->update($data);
        }

    }
}
