<?php

namespace Database\Seeders;

use App\Models\Organization\DefaultUserOrganization;
use Illuminate\Database\Seeder;
use DB;

class CreatedByPlatformInDefaultUserOrganizationsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organization = DB::table('organizations')->select('id', 'name', 'created_by_platform')->get();
        foreach($organization as $org) {
            $org_user = DefaultUserOrganization::where('default_organization_id', $org->id);
            $org_user->update(['created_by_platform'=>$org->created_by_platform]);

        }
    }
}
