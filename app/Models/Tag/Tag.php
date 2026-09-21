<?php

namespace App\Models\Tag;

use App\Models\BaseModel;
use App\Models\Expense\ExpenseDetails;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tag extends BaseModel
{
    use SoftDeletes;

    protected $table = 'tags';

    protected $fillable = [
        'name',
        'mandatory',
        'is_active',
        'sortorder',
        'created_by',
        'organization_id'
    ];

    /**
     * Find expense id for a specific organization
     *
     * @param  integer $tagId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($tagId, $organizationId)
    {
        return self::where('id', $tagId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Make relation with expenseDetails Model.
     */
    public function tagDetails()
    {
        return $this->hasMany(TagDetails::class)->select('*', DB::raw('(name) AS label'));
    }

    /**
     * Make relation with expense Model.
     */
    public function expenseDetails()
    {
        return $this->hasMany(ExpenseDetails::class);
    }
}
