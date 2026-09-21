<?php


namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use Illuminate\Database\Seeder;

class GeneralModulesPlatformTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        GeneralModules::where('module_type','expense')->delete();

        $generalModules = GeneralModules::where('module_type','shared')->get();
        foreach ($generalModules as $generalModule){
            $generalModule->update(['platform_type' => '["ims","books"]']);
        }
    }
}
