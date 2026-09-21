<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TripType extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'trip_types';

    protected $fillable = [
        'name',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder'
    ];

    /**
     * Find trip type id for a specific organization
     *
     * @param  integer $tripTypeId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($tripTypeId, $organizationId)
    {
        return self::where('id', $tripTypeId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultTripTypes()
    {
        return [
            [
                
                'name' => 'One Way'
            ],
            [
                
                'name' => 'Round Trip'
            ],
            [
                
                'name' => 'Multi-city'
            ]
        ];
    }
}
