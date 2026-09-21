<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class CarType extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'car_types';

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
     * Find car type id for a specific organization
     *
     * @param  integer $carTypeId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($carTypeId, $organizationId)
    {
        return self::where('id', $carTypeId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function defaultCarTypes()
    {
        return [
            [
                
                'name' => 'Small'
            ],
            [
                
                'name' => 'Medium'
            ],
            [
                
                'name' => 'Large'
            ],
            [
                
                'name' => 'Estate'
            ],
            [
                
                'name' => 'Premium'
            ],
            [
                
                'name' => 'People Carrier'
            ],
            [
                
                'name' => 'SUV'
            ]
        ];
    }
}
