<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use Illuminate\Support\Carbon;

class PlatformTypeForRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $platformType = config('app.jsonIms');
        $roles = DB::table('roles')
            ->where('platform_type',NULL)
            ->update(['platform_type'=>$platformType]);
        $this->command->warn('Platform Type in Super Admin Roles Added :)');
    }
}
