<?php

namespace Database\Seeders;

use App\Models\Preference;
use App\Services\PreferenceService;
use Illuminate\Database\Seeder;

class EstimatePreferenceTruncateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $estimatePreferences = Preference::where('type','estimates')->get();
        foreach ($estimatePreferences as $estimatePreference){
            $estimatePref = json_decode($estimatePreference['preferences'], true);
            if(!isset($estimatePref->maximum_estimate_age) || !isset($estimatePref->estimate_expiry_age)){
                $estimatePrefe =  '{"estimate_to_invoice_status":"draft","estimate_to_saleorders_status":"send","maximum_estimate_age":"1 WEEK","estimate_expiry_age":"1 WEEK"}';
                $estimatePreference['preferences'] = $estimatePrefe;
                $estimatePreference->save();
            }

        }
        $this->command->warn('All Estimate Preferences Updated :)');
    }
}
