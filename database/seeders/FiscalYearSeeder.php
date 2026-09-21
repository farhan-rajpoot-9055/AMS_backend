<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\FiscalYear;

class FiscalYearSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        FiscalYear::insert([
            [
                
                'fiscal_year' => 'January - December'
            ],
            [
                
                'fiscal_year' => 'February - January'
            ],
            [
                
                'fiscal_year' => 'March - February'
            ],
            [
                
                'fiscal_year' => 'April - March'
            ],
            [
                
                'fiscal_year' => 'May - April'
            ],
            [
                
                'fiscal_year' => 'June - May'
            ],
            [
                
                'fiscal_year' => 'July - June'
            ],
            [
                
                'fiscal_year' => 'August - July'
            ],
            [
                
                'fiscal_year' => 'September - August'
            ],
            [
                
                'fiscal_year' => 'October - September'
            ],
            [
                
                'fiscal_year' => 'November - October'
            ],
            [
                
                'fiscal_year' => 'December - November'
            ]
        ]);
    }
}
