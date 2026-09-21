<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\ExpenseType;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $catcount = 1;
        $expenseCategories = ExpenseCategory::defaultExpenseCategories();

        foreach ($expenseCategories as $expenseCategory) {
            if($expenseCategory['expensetype'] !== NULL){
                $expenseType = ExpenseType::where(['name'=>trim(str_replace('"', "", $expenseCategory['expensetype']))])->get();
                if($expenseType !== NULL && isset($expenseType[0]->id)){
                    $expenseCategory['expense_type_id'] = $expenseType[0]->id;
                }
            }

            if($catcount <= 10){
                $expenseCategory['is_active'] = 1;
                ExpenseCategory::firstOrCreate($expenseCategory);
            }else{
                $expenseCategory['is_active'] = 0;
                ExpenseCategory::firstOrCreate($expenseCategory);
            }
            $catcount++;
        }

//        $this->command->warn('Added Default Expense Categories :)');
    }
}
