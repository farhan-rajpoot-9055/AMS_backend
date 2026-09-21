<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization\Organization;
use App\Models\Preference;
use App\Services\OrganizationService;

class UpdateOrganizationPreferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = Organization::all();
        if(count($organizations) > 0){
            foreach ($organizations as $organization){
                echo $organization->id.' ---> '.$organization->name."\r\n";
                // first get invoice preferences
                // if preference has not "show_admin_record" preference, then update this preference
                $invPrefCheck = Preference::where('organization_id',$organization->id)
                    ->where('type', 'invoice')
                    ->whereJsonContains('platform_type','books')
                    ->first();
                if($invPrefCheck){
                    echo "\t"."invoice preference found. \r\n";
                    $invoicePreference = json_decode($invPrefCheck->preferences);
                    if(!isset($invoicePreference->show_admin_records)){
                        $invoicePreference->show_admin_records = false;
                        $invPrefCheck->update(['preferences' => json_encode($invoicePreference)]);
                        echo "\t"."invoice preference update. \r\n";
                    }
                }
                else{
                    Preference::create(with(new OrganizationService())->getDefaultInvoicePreferencesArray($organization->owner_id, $organization->id));
                    echo "\t"."invoice preference not found. preference created. \r\n";
                }
                // secondly get sales order preferences
                // if preference has not "show_admin_record" preference, then update this preference
                $soPreferencesCheck = Preference::where('organization_id',$organization->id)
                    ->where('type', 'salesorder')
                    ->first();
                if($soPreferencesCheck) {
                    echo "\t"."sales order preference found. \r\n";
                    $saleOrderPreference = json_decode($soPreferencesCheck->preferences);
                    if (!isset($saleOrderPreference->show_admin_records)) {
                        $saleOrderPreference->show_admin_records = true;
                        $soPreferencesCheck->update(['preferences' => json_encode($saleOrderPreference)]);
                        echo "\t"."sales order preference update. \r\n";
                    }
                }
                else{
                    Preference::create(with(new OrganizationService())->getDefaultSalesOrderPreferencesArray($organization->owner_id, $organization->id));
                    echo "\t"."sales order preference not found. preference created. \r\n";
                }
                // thirdly get estimate preferences
                // if preference has not "show_admin_record" preference, then update this preference
                $estPreferencesCheck = Preference::where('organization_id',$organization->id)
                    ->where('type', 'estimates')
                    ->first();
                if($estPreferencesCheck) {
                    echo "\t"."estimate preference found. \r\n";
                    $estPreferences = json_decode($estPreferencesCheck->preferences);
                    if (!isset($estPreferences->show_admin_records)) {
                        $estPreferences->show_admin_records = true;
                        $estPreferencesCheck->update(['preferences' => json_encode($estPreferences)]);
                        echo "\t"."estimate preference updated. \r\n";
                    }
                }
                else{
                    Preference::create(with(new OrganizationService())->getDefaultEstimatesPreferencesArray($organization->owner_id, $organization->id));
                    echo "\t"."estimate preference not found. preference created. \r\n";
                }
            }
        }
    }
}
