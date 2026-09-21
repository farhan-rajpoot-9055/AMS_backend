<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;

class ExpenseTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB  ::table('expense_types')->insert([
        
            [
                
                'name' => 'Food'
            ],
            [
                
                'name' => 'Lodging'
            ],
            [
                
                'name' => 'Air Travel'
            ],
            [
                
                'name' => 'Rental'
            ],
            [
                
                'name' => 'Taxi'
            ],
            [
                
                'name' => 'Incidentals'
            ],
            [
                
                'name' => 'Goods'
            ],
            [
                
                'name' => 'Services'
            ],
            [
                
                'name' => 'Others'
            ],
            [
                
                'name' => 'Allowances'
            ],
            [
                
                'name' => 'Breakfast'
            ],
            [
                
                'name' => 'Lunch'
            ],
            [
                
                'name' => 'Dinner'
            ]
        ]);
    }
}
