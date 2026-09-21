<?php

namespace App\Models\Contact;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactCustomField extends BaseModel
{
    use SoftDeletes;


    protected $table = "contact_custom_fields";

    protected $fillable = [
        'contact_id',
        'field_value',
        'contact_preference_custom_field_id',
        'created_by',
        'organization_id',
        'platform_type'
    ];
    
    public function getCustomFieldLabel()
    {
        return $this->hasOne('App\Models\Contact\ContactPreferenceCustomField', 'id', 'contact_preference_custom_field_id');
    }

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
