<?php

namespace Database\Seeders;

use App\Models\Invoice\InvoiceTerm;
use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CreateInvoiceTermsToOrganizations extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizationIds = Organization::pluck('id')->toArray();
        $invoiceTermOrganizationIds = InvoiceTerm::pluck('organization_id')->toArray();
        $invoiceTermOrganizationIds = array_unique($invoiceTermOrganizationIds);
        $orgIds = array_diff($organizationIds, $invoiceTermOrganizationIds);
        if(count($orgIds) > 0){
            foreach ($orgIds as $orgId) {
                $org = Organization::where('id', $orgId)->first();
                $userId = $org->owner_id;
                DB::table('invoice_terms')->insert([
                    [
                        "name" => "Custom",
                        "value" => "custom",
                        "deletable" => 0,
                        'platform_type' => $org->platform_type,
                        'created_by' => $userId,
                        'organization_id' => $orgId
                    ],
                    [
                        "name" => "Net 30",
                        "value" => "30",
                        "deletable" => 1,
                        'platform_type' => $org->platform_type,
                        'created_by' => $userId,
                        'organization_id' => $orgId
                    ],
                    [
                        "name" => "Net 60",
                        "value" => "60",
                        "deletable" => 1,
                        'platform_type' => $org->platform_type,
                        'created_by' => $userId,
                        'organization_id' => $orgId
                    ],
                    [
                        "name" => "Due On Receipt",
                        "value" => "receipt",
                        "deletable" => 0,
                        'platform_type' => $org->platform_type,
                        'created_by' => $userId,
                        'organization_id' => $orgId
                    ],
                    [
                        "name" => "Due End of Next Month",
                        "value" => "next month",
                        "deletable" => 0,
                        'platform_type' => $org->platform_type,
                        'created_by' => $userId,
                        'organization_id' => $orgId
                    ],
                    [
                        "name" => "Due End of This Month",
                        "value" => "this month",
                        "deletable" => 0,
                        'platform_type' => $org->platform_type,
                        'created_by' => $userId,
                        'organization_id' => $orgId
                    ]
                ]);
                echo "Invoice Term Created for Organization ".$org->name." with id ".$org->id."\r\n";
            }
        }
    }
}
