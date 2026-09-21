<?php

namespace App\Models\Trip;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class TripFlight extends BaseModel
{
    use SoftDeletes;

    protected $table = 'trip_flights';

    protected $fillable = [
        'trip_id',
        'depart_acode',
        'depart_aname',
        'depart_city',
        'depart_country',
        'round_order',
        'depart_date',
        'depart_time',
        'seat_pref_id',
        'meal_pref_id',
        'flight_pref_id',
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
