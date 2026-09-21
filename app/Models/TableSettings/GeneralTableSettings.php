<?php

namespace App\Models\TableSettings;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeneralTableSettings extends Model
{
    use HasFactory ,SoftDeletes;
    protected $table = 'general_table_settings';

    protected $fillable = [
        'module_name', 'slug', 'status', 'preferences', 'created_by', 'platform_type','change_auto','activation_popup','unfreez_table_width'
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
