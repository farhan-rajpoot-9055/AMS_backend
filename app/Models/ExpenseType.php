<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ExpenseType extends BaseModel
{
    use SoftDeletes, HasFactory ;

    protected $table = 'expense_types';

    protected $fillable = [
        'name',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder',
        'platform_type'
    ];
 
     /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
        // static::addGlobalScope(new PlatformTypeScope);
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
     * Find expense type id for a specific organization
     *
     * @param  integer $expenseTypeId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($expenseTypeId, $organizationId)
    {
        return self::where('id', $expenseTypeId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

}
