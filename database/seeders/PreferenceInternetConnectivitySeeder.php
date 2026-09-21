<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Preference;
use App\Models\Organization\Organization;

use Carbon\Carbon;
use DB;

class PreferenceInternetConnectivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        /**
         * internet connectivity preference
         */
        $organizations = Organization::all();
        foreach ($organizations as $orgKey => $organization) {
        $internetConnectivity = Preference::where(['type' => 'internet_connectivity', 'organization_id' => $organization['id']])->first();
        if(!$internetConnectivity) {
            DB::table('preferences')->insert([
                'type' => 'internet_connectivity',
                'preferences' => json_encode(
                    [
                        "show_status" => true,
                        "no_of_intervals" => 3,
                        "waiting_time" => 10,
                        "slug" => 'internet_connectivity',
                        "status" => 'active',
                        "sortorder" => 1
                    ]
                ),
                'created_by' => $organization['owner_id'],
                'updated_by' => $organization['owner_id'],
                'organization_id' => $organization['id'],
                "platform_type" => config('app.platform_type'),
            ]);
                echo 'org_name => '.$organization['name'] . ' Inserted!';
                echo "\n\r";
        }
    }
}

    
}
