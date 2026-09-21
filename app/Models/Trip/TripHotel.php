<?php

namespace App\Models\Trip;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class TripHotel extends BaseModel
{
    use SoftDeletes;

    protected $table = 'trip_hotels';

    protected $fillable = [
        'trip_id',
        'name',
        'city',
        'country',
        'checkin_date',
        'checkin_time',
        'checkout_date',
        'checkout_time',
        'description',
        'is_active',
        'sortorder',
        'created_by',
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
