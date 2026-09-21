<?php

namespace App\Models\Account;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class BasicAccountSubType extends BaseModel
{
    use SoftDeletes;

    protected $table = 'basic_account_sub_types';

    protected $fillable = [ 'name', 'slug', 'sort_order', 'is_active', 'created_by' ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];
}
