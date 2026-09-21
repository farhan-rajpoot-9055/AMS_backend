<?php

namespace App\Models\Contact;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
class ContactComment extends BaseModel
{
    use SoftDeletes;

    protected $table = "contact_comments";

    protected $fillable = [
        'comment',
        'contact_id',
        'created_by',
        'platform_type',
        'organization_id'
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
