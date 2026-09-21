<?php

namespace Database\Seeders;

use App\Models\Tax;
use App\Models\Organization\Organization;
use App\Models\TaxHistory;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MapTaxesInTaxHistory extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = Organization::all();
        $taxes = Tax::all();
        $taxHistories = TaxHistory::all();
        $count = 0;
        foreach ($organizations as $orgKey => $organization) {
            foreach ($taxes as $taxKey => $tax) {
                if($tax['organization_id'] == $organization['id']){
                            TaxHistory::firstOrCreate([
                              'tax_id' => $tax['id'],
                              'name' => $tax['name'],
                              'rate' => $tax['rate'],
                              'organization_id' => $tax['organization_id'],
                            ],
                            [
                                'authority' => $tax['authority'],
                                'sortorder' => $count++,
                                'start_date' => $tax['created_at'],
                                'end_date' => null,
                                'created_by' => $tax['created_by'],
                                'platform_type' => json_encode([$tax['platform_type']]),
                                'is_active' => isset($tax['is_active']) ? $tax['is_active'] : 1,
                        ]);
                        echo '  org_name => '. $organization['name'] .' || '. 'tax_name => '. $tax['name']. ' => Inserted!';
                        echo "\n\r";
                }
            }
        }
    }
}
