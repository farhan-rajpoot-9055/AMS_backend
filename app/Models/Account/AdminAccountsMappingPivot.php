<?php

namespace App\Models\Account;


use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdminAccountsMappingPivot extends BaseModel
{
    use SoftDeletes;

    protected $table = 'admin_accounts_mapping_pivot';

    protected $fillable = [ 'category_id', 'type_id', 'subtype_id', 'admin_account_id', 'mapping_account_id', 'updated_by' ];

    protected $hidden = [ 'created_at', 'updated_at', 'deleted_at' ];

    public function admin_account()
    {
        return $this->hasOne('App\Model\AdminAccount', 'id', 'admin_account_id');
    }
    public function mapping_account_type()
    {
        return $this->hasOne('App\Model\TypeForAccountMapping', 'id', 'mapping_account_id');
    }
    public function account_type()
    {
        return $this->hasOne('App\Model\AccountType', 'id', 'type_id');
    }
    public function account_sub_type()
    {
        return $this->hasOne('App\Model\AccountSubType', 'id', 'subtype_id');
    }
    public function category()
    {
        return $this->hasOne('App\Model\AccountCategory', 'id', 'category_id');
    }

}
