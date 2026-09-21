<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class UserDeleteLog extends BaseModel
{
    use SoftDeletes;

    protected $table = 'user_deleted_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'user_data', 'deleted_from', 'deleted_organizations', 'deleted_by', 'deleted_time'
    ];

}
