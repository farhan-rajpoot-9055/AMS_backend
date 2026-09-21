<?php

namespace Database\Seeders;

use App\Models\Invoice\Invoice;
use Illuminate\Database\Seeder;

class StatusChangeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $invoices = Invoice::where('status',"")->get();
        foreach ($invoices as $invoice){
            $invoice->update(['status' => 'draft']);
        }
    }
}
