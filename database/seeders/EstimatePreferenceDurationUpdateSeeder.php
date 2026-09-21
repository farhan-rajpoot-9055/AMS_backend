<?php

namespace Database\Seeders;
use App\Models\Organization\Organization;
use App\Models\Preference;
use Illuminate\Database\Seeder;
class EstimatePreferenceDurationUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizationIds = Organization::whereJsonContains('platform_type',config('app.platformtype_name'))->pluck('id')->toArray();
        foreach ($organizationIds as $organizationId){
            $estimatePreference = Preference::where(['type'=>'estimates','organization_id'=>$organizationId,
                'platform_type'=>config('app.platform_type')])->first();
            if($estimatePreference){
                $preference = json_decode($estimatePreference->preferences);
                $maximum_estimate_age = EstimatePreferenceDurationUpdate($preference->maximum_estimate_age);
                $estimate_expiry_age = EstimatePreferenceDurationUpdate($preference->estimate_expiry_age);
                $preference->maximum_estimate_age = $maximum_estimate_age;
                $preference->estimate_expiry_age = $estimate_expiry_age;
                $pref = json_encode($preference);
                $estimatePreference->update(['preferences' => $pref]);
                echo "Estimate preference of organization id ".$organizationId." updated. \r\n";
            }
        }
    }
}