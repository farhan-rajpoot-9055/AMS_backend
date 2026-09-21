<?php

namespace App\Models;

use App\Models\BaseModel;

class ForgetPassword extends BaseModel
{

    protected $table = 'forget_passwords';

    protected $fillable = [
        'email', 'code', 'expire_at', 'used'
    ];
}
