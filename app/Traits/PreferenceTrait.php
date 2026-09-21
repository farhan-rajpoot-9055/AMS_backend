<?php

namespace App\Traits;

use App\Models\Preference;
// use App\Model\V1\PurchaseOrder\PurchaseOrderPreference;

trait PreferenceTrait
{

    public function saveDefaultPreference($createdBy, $organizationId)
    {
        $data = [
            [
                "type" => 'SalesOrder',
                "preferences" => '{"closed": {"both": 1, "invoice": 0, "shipment": 0},"terms": "terms and condition"}',
                "created_by" => $createdBy,
                "organization_id" => $organizationId,
            ],
            [
                "type" => 'StockTracking',
                "preferences" => '{"stock": {"physical": 1, "accounting": 0}}',
                "created_by" => $createdBy,
                "organization_id" => $organizationId,
            ],
            [
                "type" => 'Discount',
                "preferences" => '{"discount": {"no_discount": 1, "at_individual_item_level": 0, "at_transaction_level": 0}}',
                "created_by" => $createdBy,
                "organization_id" => $organizationId,
            ],
            [
                "type" => 'Invoice',
                "preferences" => '{"display_invoice_status": 0}',
                "created_by" => $createdBy,
                "organization_id" => $organizationId,
            ],
            [
                "type" => 'PurchaseOrder',
                "preferences" => '{"closed": {"both": 1, "invoice": 0, "shipment": 0},"terms": "terms and condition"}',
                "created_by" => $createdBy,
                "organization_id" => $organizationId,
            ],

        ];

        Preference::insert($data);

    }
}