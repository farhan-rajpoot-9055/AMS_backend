<?php

namespace App\Models\Account;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountSubType extends BaseModel
{
    use SoftDeletes;
    protected $table = 'account_sub_types';

    protected $fillable = [ 'account_type_id', 'name', 'reserved', 'basic_account_sub_type_id', 'description', 'is_active', 'is_deleteable',
        'created_by', 'organization_id', 'platform_type' ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function account_type()
    {
        return $this->hasOne('App\Models\Account\AccountType', 'id', 'account_type_id');
    }

    public function basic_sub_type()
    {
        return $this->hasOne('App\Models\Account\BasicAccountSubType', 'id', 'basic_account_sub_type_id');
    }
}
