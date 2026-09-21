<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessStructure extends Model
{
    use HasFactory;
// this is duplicate table of business types, so we are not using this model or table anywhere in the product.
    protected $table = 'business_structures';

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'is_deleteable',
        'created_by',
        'organization_id',
        'platform_type',
        
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];
}
