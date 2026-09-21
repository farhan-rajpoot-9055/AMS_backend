<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessType extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'business_types';
    protected $fillable = [
        'name',
        'slug',
        'form',
        'description',
        'is_active',
        'sort_order',
        'created_by',
        'is_deleteable',
        'platform_type',
        'organization_id'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    // protected $casts = [
    //     'form' => 'integer',
    // ];

}
