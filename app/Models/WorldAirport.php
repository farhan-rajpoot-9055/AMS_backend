<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorldAirport extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'world_airports';
    public $timestamps = false;

    protected $fillable = [
        'airport_id', 'name', 'city', 'country_id', 'iata_code', 'icao_code', 'latitude', 'longitude', 'altitude', 'time_zone',
      'timezone_offset', 'daylight_savings_time', 'is_active', 'sortorder', 'created_by', 'organization_id'
    ];
}
