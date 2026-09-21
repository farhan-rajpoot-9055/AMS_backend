<?php

namespace App\Models\Account;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountCategory extends BaseModel
{
    use SoftDeletes;
    
    protected $table = 'account_categories';

    protected $fillable = [ 'name', 'debit', 'balance_sheet', 'bank_account', 'description', 'organization_id', 'is_active', 'is_deleteable', 'created_by', 'platform_type' ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function account_types(){
        return $this->hasMany('App\Models\Account\AccountType', 'account_category_id', 'id');
    }
}
