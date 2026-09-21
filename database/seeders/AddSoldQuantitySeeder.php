<?php

namespace Database\Seeders;

use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Item\Item;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditNoteDetails;
use Illuminate\Database\Seeder;

class AddSoldQuantitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = Organization::get();
        foreach ($organizations as $organization) {
            $items = Item::where('organization_id', $organization->id)->get();

            foreach ($items as $item) {
                $soldQuantity = 0;
                $saleOrderItemDetail = SalesOrderItemDetail::where(['item_id' => $item->id, 'organization_id' => $organization->id])
                    ->whereHas('salesOrder', function ($query) {
                        $query->whereNotIn('status', ['draft', 'void']);
                        $query->whereNull('deleted_at');
                    })->sum('quantity');
                $soldQuantity = $soldQuantity + $saleOrderItemDetail;

                $invoiceItemDetails = InvoiceItemDetail::where(['item_id' => $item->id, 'organization_id' => $organization->id,'sales_order_id'=>null])
                    ->whereHas('invoice', function ($query) {
                        $query->whereNotIn('status', ['draft', 'void']);
                        $query->whereNull('deleted_at');
                    })->sum('quantity');
                $soldQuantity = $soldQuantity+$invoiceItemDetails;

                $cNItemDetails = CreditNoteDetails::where(['item_id' => $item->id, 'organization_id' => $organization->id])
                    ->whereHas('credit_note', function ($query) {
                        $query->whereNotIn('status', ['draft', 'void']);
                        $query->whereNull('deleted_at');

                    })->sum('quantity_processed');
                $soldQuantity = $soldQuantity - $cNItemDetails;

                $item->update(['sold_quantity' => $soldQuantity]);
            }
        }
    }
}
