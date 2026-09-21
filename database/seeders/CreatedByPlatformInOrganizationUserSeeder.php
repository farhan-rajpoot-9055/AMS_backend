<?php

namespace Database\Seeders;

use App\Models\Organization\OrganizationUser;
use Illuminate\Database\Seeder;
use DB;

class CreatedByPlatformInOrganizationUserSeeder extends Seeder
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
            $org_user = OrganizationUser::where('organization_id', $org->id);
            $org_user->update(['created_by_platform'=>$org->created_by_platform]);

        }
    }
}
