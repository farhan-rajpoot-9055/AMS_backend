<?php

namespace App\Models\Email;

use App\Models\BaseModel;


class TrialBeginningEmailLog extends BaseModel
{

    public $timestamps = false;

    protected $table = 'email_trial_beginning_logs';
    
    protected $fillable = [ 'user_id', 'organization_id', 'package_plan_id', 'organization_package_plan_history_id', 'email_time' ];

}
