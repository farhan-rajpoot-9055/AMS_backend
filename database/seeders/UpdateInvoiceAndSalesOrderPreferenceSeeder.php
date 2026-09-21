<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization\Organization;
use App\Models\Preference;
use App\Services\OrganizationService;

class UpdateInvoiceAndSalesOrderPreferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = Organization::all();
        if (count($organizations) > 0) {
            foreach ($organizations as $organization) {
                echo $organization->id . ' ---> ' . $organization->name . "\r\n";
                $invPrefCheck = Preference::where('organization_id', $organization->id)
                    ->where('type', 'invoice')
                    ->first();
                if ($invPrefCheck) {
                    echo "\t" . "invoice preference found. \r\n";
                    $invoicePreference = json_decode($invPrefCheck->preferences);
                    if (!isset($invoicePreference->show_sales_rep_record)) {
                        $invoicePreference->show_sales_rep_record = false;
                        $invPrefCheck->update(['preferences' => json_encode($invoicePreference)]);
                        echo "\t" . "invoice preference update. \r\n";
                    }
                } else {
                    Preference::create(with(new OrganizationService())
                        ->getDefaultInvoicePreferencesArray($organization->owner_id, $organization->id));
                    echo "\t" . "invoice preference not found. preference created. \r\n";
                }
            }
        }
    }
}
