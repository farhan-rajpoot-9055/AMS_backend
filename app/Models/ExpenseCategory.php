<?php

namespace App\Models;

use App\Models\BaseModel;
use App\Models\Expense\ExpenseDetails;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class ExpenseCategory extends BaseModel
{
    use SoftDeletes, HasFactory ;

    protected $table = 'expense_categories';

    protected $fillable = [
        'name',
        'icon',
        'expensetype',
        'expense_type_id',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder',
        'platform_type'
    ];

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    /**
     * Find expense category id for a specific organization
     *
     * @param  integer $expenseCategoryId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($expenseCategoryId, $organizationId)
    {
        return self::where('id', $expenseCategoryId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultExpenseCategories()
    {
        return [
            [
                
                'name' => 'Automobile Expense',
                'expensetype' => 'Taxi'
            ],
            [
                
                'name' => 'Fuel/Mileage Expenses',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'IT and Internet Expenses',
                'expensetype' => 'Services'
            ],
            [
                
                'name' => 'Lodging',
                'expensetype' => 'Lodging'
            ],
            [
                
                'name' => 'Meals and Entertainment',
                'expensetype' => 'Food'
            ],
            [
                
                'name' => 'Office Supplies',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Other Expenses',
                'expensetype' => 'Others'
            ],
            [
                
                'name' => 'Parking',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Telephone Expense',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Travel Expense',
                'expensetype' => 'Air Travel'
            ],
            [
                
                'name' => 'Advertising And Marketing',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Bad Debt',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Bank Fees and Charges',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Consultant Expense',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Cost of Goods Sold',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Credit Card Charges',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Depreciation Expense',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Exchange Gain or Loss',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Janitorial Expense',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Postage',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Printing and Stationery',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Purchase Discounts',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Rent Expense',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Repairs and Maintenance',
                'expensetype' => 'NULL'
            ],
            [
                
                'name' => 'Salaries and Employee Wages',
                'expensetype' => 'NULL'
            ]
        ];
    }

    /**
     * Make relation with expenseDetails Model.
     */
    public function expenseDetails()
    {
        return $this->hasMany(ExpenseDetails::class);
    }
}
