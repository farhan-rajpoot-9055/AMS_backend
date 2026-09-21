<?php

namespace App\Models\Modules;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ModulesPermissions extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'modules_permissions';

    protected $fillable = [
        'general_modules_id', 'name', 'slug', 'set_status', 'organization_id', 'platform_type', 'created_by', 'updated_by'
    ];

    protected $hidden = [
        'created_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];
    protected  $appends = ['status'];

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

    /**
     * @param $value
     * @return array|mixed
     */
    public function getStatusAttribute($value)
    {
        $status = $this->set_status;
            if($status == 1){
                return $status;
            }else{
                return $status;
            }

    }
}
