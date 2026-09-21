<?php

namespace App\Models\Account;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdminAccount extends BaseModel
{
    use SoftDeletes;

    protected $table = 'admin_accounts';

    protected $fillable = [ 'account_category_id', 'account_type_id', 'account_subtype_id', 'account_title', 'description', 'is_default', 'can_rename',
        'is_sub_account', 'parent_account_id', 'common_account', 'is_active', 'is_deleteable', 'created_by' ];

    /*protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];*/
    //protected $appends = ['parent_account_name'];

    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'created_by');
    }
    public function admin_account_mapping()
    {
        return $this->hasMany('App\Models\Account\AdminAccountsMappingPivot', 'admin_account_id', 'id');
    }
    public function account_type()
    {
        return $this->hasOne('App\Models\Account\AccountType', 'id', 'account_type_id');
    }

    public function account_sub_type()
    {
        return $this->hasOne('App\Models\Account\AccountSubType', 'id', 'account_subtype_id');
    }

    public function account_category()
    {
        return $this->hasOne('App\Models\Account\AccountCategory', 'id', 'account_category_id');
    }

    /*public function getParentAccountNameAttribute()
    {
        $parentAccountId = $this->parent_account_id;
        if($parentAccountId != null){
            $parentAccount = AdminAccount::where('id',$parentAccountId)->first();
            if($parentAccount){
                return $parentAccount->account_title;
            }
            return 'N\A';
        }
        return 'N/A';
    }*/
}
