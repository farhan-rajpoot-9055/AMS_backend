<?php

namespace App\Models\Admin;

use App\Models\BaseModel;
use DB;

class AdminAssignOperator extends BaseModel
{

    protected $table = 'operator_assign_user_pivot';

    protected $fillable = [
        'user_id',
        'operator_id'
    ];

    public function operators()
    {
        return $this->hasOne('App\Models\Admin\AdminUser', 'id', 'operator_id');
    }

    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }
}
