<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Country extends BaseModel
{
//    use SoftDeletes;
    use HasFactory;

    protected $table = 'countries';
    public $timestamps = false;

    protected $fillable = [
        'country_code', 'country_name', 'is_active', 'sortorder'
    ];
}
