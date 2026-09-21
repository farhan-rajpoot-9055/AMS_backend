<?php

namespace Database\Seeders;

use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;
use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;

class ChartsOfAccountsModuleUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $slugs = ['accounts'];
        foreach ($slugs as $slug) {
            $generalModules = GeneralModules::where('slug', $slug)->first();
            $generalModules->update([
                'status' => 1
            ]);
            $accounts = ModulesPermissions::where('slug','accounts')->get();
            foreach ($accounts as $account){
                $account->update(['set_status'=>1]);
            }
        }
    }
}
