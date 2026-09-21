<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TimePreference extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'time_preferences';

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
     * Find time preference id for a specific organization
     *
     * @param  integer $timePreferenceId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($timePreferenceId, $organizationId)
    {
        return self::where('id', $timePreferenceId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultTimePreferences()
    {
        return [
            [
                
                'name' => '12AM - 8AM'
            ],
            [
                
                'name' => '8AM - 12PM'
            ],
            [
                
                'name' => '12PM - 8PM'
            ],
            [
                
                'name' => '8PM - 12AM'
            ]
        ];
    }
}
