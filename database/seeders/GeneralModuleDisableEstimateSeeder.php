<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use Illuminate\Database\Seeder;

class GeneralModuleDisableEstimateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $generalModule = GeneralModules::where('slug','estimates')->first();
        if($generalModule){
            $generalModule->update([
                'status' =>  0
            ]);
        }
    }
}
