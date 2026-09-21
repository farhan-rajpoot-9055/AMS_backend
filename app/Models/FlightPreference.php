<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class FlightPreference extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'flight_preferences';

    protected $fillable = [
        'name',
        'icon',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder'
    ];

    /**
     * Find flight preference id for a specific organization
     *
     * @param  integer $flightPreferenceId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($flightPreferenceId, $organizationId)
    {
        return self::where('id', $flightPreferenceId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultFlightPreferences()
    {
        return [
            [
                
                'name' => 'Economy'
            ],
            [
                
                'name' => 'Premium Economy'
            ],
            [
                
                'name' => 'Business'
            ],
            [
                
                'name' => 'First'
            ]
        ];
    }
}
