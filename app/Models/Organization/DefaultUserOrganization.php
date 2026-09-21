<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class DefaultUserOrganization extends BaseModel
{
    use SoftDeletes;

    protected $table = 'default_user_organizations';

    protected $fillable = [
        'user_id',
        'default_organization_id',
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
        return $this->hasOne('App\Models\Organization\Organization', 'id', 'default_organization_id');
    }
}
