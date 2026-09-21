<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use Illuminate\Support\Carbon;
use App\Models\Item\ItemUnit;
use App\Models\Invoice\InvoiceTerm;


class PlatfromTypeForItemUnitsAndInvoiceTermsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $item_unit = ItemUnit::where('organization_id',null)->where('created_by', null);
        $item_unit->update([
            'platform_type' => config('app.platform_type')
        ]);

        $Invoice_term = InvoiceTerm::where('organization_id',null)->where('created_by', null);
        $Invoice_term->update([
            'platform_type' => config('app.platform_type')
        ]);

    }
}
