<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ExpenseDepartment extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'expense_departments';

    protected $fillable = [
        'name',
        'is_active',
        'deletable',
        'head_id',
        'created_by',
        'organization_id',
        'sortorder'
    ];

    /**
     * Find expense department id for a specific organization
     *
     * @param  integer $expenseDepartmentId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($expenseDepartmentId, $organizationId)
    {
        return self::where('id', $expenseDepartmentId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    // public static function defaultExpenseDepartments()
    // {
    //     return [
    //         [
    //             'id' => 1,
    //             'name' => 'Operations'
    //         ],
    //         [
    //             'id' => 2,
    //             'name' => 'Services'
    //         ]
    //     ];
    // }
}
