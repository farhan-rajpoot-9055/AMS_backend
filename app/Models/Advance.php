<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class Advance extends BaseModel
{
    use SoftDeletes;

    protected $table = 'advances';

    protected $fillable = [
        'amount',
        'date',
        'paid_through',
        'ref_number',
        'notes',
        'is_active',
        'sortorder',
        'trip_id',
        'created_by',
        'organization_id'
    ];

    /**
     * Find advance id for a specific organization
     *
     * @param  integer $advanceId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($advanceId, $organizationId)
    {
        return self::where('id', $advanceId)
            ->where('organization_id', $organizationId)
            ->exists();
    }
}
