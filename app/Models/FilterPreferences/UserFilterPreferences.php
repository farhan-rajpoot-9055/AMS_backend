<?php

namespace App\Models\FilterPreferences;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserFilterPreferences extends Model
{
    use HasFactory ,SoftDeletes;
    protected $table = 'user_filter_preferences';

    protected $fillable = [
        'module_name', 'slug', 'status', 'preferences', 'organization_id', 'organization_owner_id', 'created_by', 'platform_type','freeze_table_width'
    ];

    protected $hidden = [
        'created_by',
        'created_at',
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
