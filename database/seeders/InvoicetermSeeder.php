<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Invoice\InvoiceTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoicetermSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        InvoiceTerm::firstOrCreate([
            
            "name" => "Custom",
            "value" => "custom",
            "deletable" => 0,
            "platform_type" => config('app.platform_type'),
            'created_by' => null,
        ]);

        InvoiceTerm::firstOrCreate([
            
            "name" => "Net 30",
            "value" => "30",
            "deletable" => 0,
            "platform_type" => config('app.platform_type'),
            'created_by' => null,
        ]);

        InvoiceTerm::firstOrCreate([
            
            "name" => "Net 60",
            "value" => "60",
            "deletable" => 0,
            "platform_type" => config('app.platform_type'),
            'created_by' => null
        ]);

        InvoiceTerm::firstOrCreate([
            
            "name" => "Due On Receipt",
            "value" => "receipt",
            "deletable" => 0,
            "platform_type" => config('app.platform_type'),
            'created_by' => null,
        ]);

        InvoiceTerm::firstOrCreate([
            
            "name" => "Due End of Next Month",
            "value" => "next month",
            "deletable" => 0,
            "platform_type" => config('app.platform_type'),
            'created_by' => null
        ]);

        InvoiceTerm::firstOrCreate([
            
            "name" => "Due End of This Month",
            "value" => "this month",
            "deletable" => 0,
            "platform_type" => config('app.platform_type'),
            'created_by' => null,
        ]);
    }
}
