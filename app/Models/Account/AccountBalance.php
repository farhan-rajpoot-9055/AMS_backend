<?php

namespace App\Models\Account;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountBalance extends BaseModel
{
    use SoftDeletes;
    
    protected $table = 'account_balances';

    protected $fillable = [
        'account_id',
        'balance',
        'type',
        'duration',
        'balance_date',
        'description',
        'organization_id',
        'added_by',
        'created_by',
        'platform_type'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];
}
