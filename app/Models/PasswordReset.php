<?php

namespace App\Models;


use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PasswordReset extends BaseModel
{
    use SoftDeletes;

    protected $table = 'password_resets';

    protected $fillable = [
        'email', 'token'
    ];
}
