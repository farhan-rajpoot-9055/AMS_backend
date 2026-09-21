<?php

namespace App\Models\Trip;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class TripTrainRent extends BaseModel
{
    use SoftDeletes;

    protected $table = 'trip_train_rents';

    protected $fillable = [
        'trip_id',
        'depart_place_name',
        'depart_city',
        'depart_country',
        'depart_date',
        'arrive_place_name',
        'arrive_city',
        'arrive_country',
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
