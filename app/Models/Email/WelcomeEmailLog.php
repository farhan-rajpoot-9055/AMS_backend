<?php

namespace App\Models\Email;

use App\Models\BaseModel;


class WelcomeEmailLog extends BaseModel
{

    public $timestamps = false;

    protected $table = 'email_welcome_log';
    
    protected $fillable = [ 'user_id', 'email_time' ];

}
