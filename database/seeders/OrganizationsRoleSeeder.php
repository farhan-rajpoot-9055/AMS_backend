<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization\Organization;
use App\Models\Preference;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationsRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    use SoftDeletes;

    public function run()
    {
        $preferencesTypeNullCheck = Preference::whereNull('type')->orWhere('type', '')->get();
        if (count($preferencesTypeNullCheck) > 0) {
            foreach ($preferencesTypeNullCheck as $typeNullCheck) {
                $typeNullCheck->delete();
            }
        }
        $allOrganizations = Organization::all();
        foreach ($allOrganizations as $organization) {
            if($organization){
                echo $organization->id.' ---- '.$organization->name."\r\n";
                $preferencesCheck = Preference::where('organization_id',$organization->id)
                    ->where('type', 'roles')
                    ->first();
                if(!$preferencesCheck){
                    $userId =  $organization->owner_id;
                    $data = [
                        "type" => 'roles',
                        "preferences" => '[{"name": "General Sales Manager", "slug": "general_sales_manager", "status": "inactive", "sortorder": 1},
                        {"name": "National Sales Manager", "slug": "national_sales_manager", "status": "inactive", "sortorder": 2},
                        {"name": "Regional Sales Manager", "slug": "regional_sales_manager", "status": "inactive", "sortorder": 3},
                        {"name": "Sales Manager", "slug": "sales_manager", "status": "active", "sortorder": 4},
                        {"name": "Sales Person", "slug": "sales_person", "status": "active", "sortorder": 5}]',
                        "terms" => '',
                        "created_by" => $userId,
                        "organization_id" => $organization->id,
                        'platform_type'   => config('app.platform_type'),
                    ];
                    $pref = Preference::create($data);
                    echo "\t Preference not found and created. \r\n";
                }
                else{
                    echo "\t Preference already created. \r\n";
                }
            }
        }
    }
}
