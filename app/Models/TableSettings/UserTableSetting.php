<?php

namespace App\Models\TableSettings;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserTableSetting extends Model
{
    use HasFactory ,SoftDeletes;
    protected $table = 'user_table_settings';

    protected $fillable = [
        'module_name', 'slug', 'status', 'preferences', 'organization_id', 'organization_owner_id', 'created_by', 'platform_type','freez_table_width','max_locked_columns','action_preference','change_auto','activation_popup','unfreez_table_width'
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
