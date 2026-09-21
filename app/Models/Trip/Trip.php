<?php

namespace App\Models\Trip;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class Trip extends BaseModel
{
    use SoftDeletes;

    protected $table = 'trips';

    protected $fillable = [
        'name',
        'travel_type',
        'dest_country_id',
        'trip_type_id',
        'is_visa_require',
        'business_purpose',
        'is_active',
        'sortorder',
        'created_by',
        'approved_by',
        'organization_id'
    ];

    /**
     * Find trip id for a specific organization
     *
     * @param  integer $tripId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($tripId, $organizationId)
    {
        return self::where('id', $tripId)
            ->where('organization_id', $organizationId)
            ->exists();
    }
}
