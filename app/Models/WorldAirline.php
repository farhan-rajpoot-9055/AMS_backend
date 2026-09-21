<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorldAirline extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'world_airlines';
    public $timestamps = false;

    protected $fillable = [
        'open_flight_id', 'name', 'short_name', 'country_id', 'iata_code', 'icao_code', 'call_sign', 'operational', 'is_active', 'sortorder', 'created_by', 'organization_id'
    ];
}
