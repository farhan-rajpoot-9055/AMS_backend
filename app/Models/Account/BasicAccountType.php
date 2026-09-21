<?php

namespace App\Models\Account;

use App\Models\BaseModel;

class BasicAccountType extends BaseModel
{
    protected $table = 'basic_account_types';

    protected $fillable = [ 'name', 'slug', 'sort_order', 'is_active', 'created_by' ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];
}
