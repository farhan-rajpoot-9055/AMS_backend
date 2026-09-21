<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;

class ExpenseDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB  ::table('expense_departments')->insert([
        [
            
            'name' => 'Operations'
        ],
        [
            
            'name' => 'Services'
        ]
        ]);
    }
}
