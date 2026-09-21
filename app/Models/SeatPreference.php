<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class SeatPreference extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'seat_preferences';

    protected $fillable = [
        'name',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder'
    ];

    /**
     * Find seat preference id for a specific organization
     *
     * @param  integer $seatPreferenceId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($seatPreferenceId, $organizationId)
    {
        return self::where('id', $seatPreferenceId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultSeatPreferences()
    {
        return [
            [
                
                'name' => 'None'
            ],
            [
                
                'name' => 'Window'
            ],
            [
                
                'name' => 'Middle'
            ],
            [
                
                'name' => 'Aisle'
            ]
        ];
    }
}
