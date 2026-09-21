<?php

namespace App\Models\Trip;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class TripCarRent extends BaseModel
{
    use SoftDeletes;

    protected $table = 'trip_car_rents';

    protected $fillable = [
        'trip_id',
        'pickup_place_name',
        'pickup_city',
        'pickup_country',
        'pickup_date',
        'pickup_time',
        'dropoff_place_name',
        'dropoff_city',
        'dropoff_country',
        'dropoff_date',
        'dropoff_time',
        'car_type_id',
        'with_driver',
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
