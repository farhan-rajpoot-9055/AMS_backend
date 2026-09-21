<?php

namespace App\Models\Contact;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactType extends BaseModel
{
    use SoftDeletes;

    protected $table = 'contact_types';

    protected $fillable = [
        'contact_type',
        'platform_type'
    ];

    /**
     * Find contact type for a specific organization
     *
     * @param  integer $contactType
     * @return mixed
     */
    public static function contactTypeExists($contactType)
    {
        return self::where('contact_type', $contactType)->exists();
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
