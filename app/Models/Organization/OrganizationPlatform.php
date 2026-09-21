<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationPlatform extends BaseModel
{
    use SoftDeletes;
    protected $table = 'organizations_platform';

    protected $fillable = [
        'user_id',
        'organization_id',
        'platform_type'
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
        return $this->hasOne('App\Models\Organization\Organization', 'id', 'organization_id')->with(['country', 'organizationType']);
    }
    
}
