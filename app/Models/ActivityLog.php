<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;


class ActivityLog extends BaseModel
{
    use SoftDeletes;

    protected $table = 'activity_logs';
    
    protected $fillable = [ 
        'title', 'description', 'model_key', 'model_name', 'creator_id', 'creator', 'type', 'subject_id', 'subject' ,'organization_id','platform_type'
    ];

    protected $hidden = [
        'model_key', 'model_name',
    ];

}
