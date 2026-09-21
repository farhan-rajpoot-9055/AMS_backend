<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationUser extends BaseModel
{
    use SoftDeletes;

    protected $table = 'organization_user';

    protected $fillable = [
        'user_id',
        'organization_id',
        'role_id',
        'status',
        'platform_type',
        'created_by_platform'
    ];

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    public function users()
    {
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }

    public function organizations()
    {
        return $this->hasOne('App\Models\Organization\Organization', 'id', 'organization_id')->with(['country', 'organizationType', 'module_permissions']);
    }

    public function role()
    {
        return $this->hasOne('App\Models\Role', 'id', 'role_id');
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getCreatedByPlatformAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }
}
