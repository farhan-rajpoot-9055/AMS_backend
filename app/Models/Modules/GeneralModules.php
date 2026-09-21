<?php

namespace App\Models\Modules;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GeneralModules extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'general_modules';

    protected $fillable = [
        'name', 'status', 'active', 'created_by', 'platform_type', 'slug', 'module_type'
    ];

    protected $hidden = [
        'is_active',
        'created_by',
        'created_at',
        'description',
        'updated_at',
        'deleted_at',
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

}
