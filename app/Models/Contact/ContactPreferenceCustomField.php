<?php

namespace App\Models\Contact;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactPreferenceCustomField extends BaseModel
{
    use SoftDeletes;

    protected $table = "contact_preference_custom_fields";

    protected $fillable = [
        'field_label',
        'field_type',
        'created_by',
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

}
