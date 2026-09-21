<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;

class ActivityLogPlatformUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = ActivityLog::pluck('organization_id')->toArray();


        foreach (array_unique($organizations) as $organizationId){
            if($organizationId == null || $organizationId == 0){
                continue;
            }
            $organization = Organization::where('id',$organizationId)->first();
            if(!$organization){
               continue;
            }
            ActivityLog::where('organization_id',$organizationId)->update(['platform_type' => $organization->created_by_platform]);
            echo $organization->name." with id ".$organizationId." platform type updated with ".$organization->created_by_platform.  "\r\n";
        }
    }
}
