<?php

namespace App\Models;

use App\Models\BaseModel;

class ResetPasswordCode extends BaseModel
{

    protected $table = 'user_password_reset_codes';

    protected $fillable = [
        'user_id', 'email', 'reset_code', 'expire_time', 'used'
    ];
}
