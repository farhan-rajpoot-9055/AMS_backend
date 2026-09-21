<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;

class ModulesPermissionsNameSlugUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $allGeneralModules = GeneralModules::all();
                if($allGeneralModules){
                    foreach ($allGeneralModules as $generalModule) {
                        ModulesPermissions::where('general_modules_id', $generalModule->id)->update([
                            'name' => $generalModule->name,
                            'slug' => $generalModule->slug,
                            'updated_by' => 'user',
                        ]);
                        echo $generalModule->id.' ---> '.$generalModule->name.' and '.$generalModule->slug."\r\n";
                        echo "\t"."name and slug updated. \r\n";
                    }
                }
    }
}
