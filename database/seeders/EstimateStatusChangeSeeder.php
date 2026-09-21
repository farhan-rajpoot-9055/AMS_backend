<?php

namespace Database\Seeders;

use App\Models\Estimates\Estimates;
use Illuminate\Database\Seeder;

class EstimateStatusChangeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $estimates = Estimates::where('status',"")->get();
       foreach ($estimates as $estimate){
           $estimate->update(['status' => 'draft']);
       }
    }
}
