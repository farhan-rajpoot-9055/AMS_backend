<?php

namespace App\Models\Expense;

use App\Models\BaseModel;
use App\Models\ExpenseCategory;
use App\Models\ExpenseTags;
use App\Models\Tax;
use App\Models\Tag\Tag;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class ExpenseDetails extends BaseModel
{
    use SoftDeletes;

    protected $table = 'expense_details';

    protected $fillable = [
        'expense_id',
        'category_id',
        'expense_account_id',
        'description',
        'amount',
        'tax_id',
        'tax_inclusive',
        'tax_value',
        'tax_type',
        'tax_amount',
        'expense_tag_id',
        'is_active',
        'sortorder',
        'created_by',
        'organization_id'
    ];

    protected $hidden = [
        'date',
        'tax_inclusive',
        'distance_odometer',
        'start_reading',
        'end_reading',
        'distance',
    ];

    /**
     * Find expense id for a specific organization
     *
     * @param  integer $expenseId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($expenseId, $organizationId)
    {
        return self::where('id', $expenseId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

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
     * Make relation with expense Model.
     */
    public function expense()
    {
        return $this->belongsTo(Expense::class, 'expense_id');
    }

    /**
     * Make relation with expenseCategory Model.
     */
    public function expenseCategory()
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    /**
     * Make relation with tax Model.
     */
    public function tax()
    {
        return $this->belongsTo(tax::class, 'tax_id');
    }

    /**
     * Make relation with Tags Model.
     */
    public function expenseTags()
    {
        return $this->hasMany(ExpenseTags::class);
    }
    public function expenseAccount()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'expense_account_id');
    }
}
