<?php

namespace App\Models;

use App\Models\User;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;

class Authentication extends BaseModel {
    protected $table = 'authentications';

    protected $fillable =[
        'user_id',
        'email',
        'token',
        'last_used',
        'user_agent',
        'ip_address',
        'platform_type'
    ];

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}
