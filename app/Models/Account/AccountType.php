<?php

namespace App\Models\Account;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountType extends BaseModel
{
    use SoftDeletes;
    
    protected $table = 'account_types';

    protected $fillable = [ 'account_category_id', 'name', 'basic_account_type_id', 'non_profit', 'depreciable_assets', 'description', 'is_active', 'is_deleteable',
        'created_by', 'organization_id', 'platform_type', 'has_opening_balance' ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function account_category()
    {
        return $this->hasOne('App\Models\Account\AccountCategory', 'id', 'account_category_id');
    }

    public function basic_type()
    {
        return $this->hasOne('App\Models\Account\BasicAccountType', 'id', 'basic_account_type_id');
    }

    public function account_sub_types()
    {
        return $this->hasMany('App\Models\Account\AccountSubType', 'account_type_id', 'id');
    }
}
