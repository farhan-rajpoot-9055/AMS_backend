<?php

namespace App\Models\Contact;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;

class ContactPerson extends BaseModel
{
    use SoftDeletes;

    protected $table = 'contact_persons';

    protected $fillable = [
        'contact_id',
        'salutation',
        'first_name',
        'last_name',
        'email',
        'work_phone',
        'mobile',
        'skype',
        'designation',
        'department',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    /**
     * Find contact person id for a specific organization
     *
     * @param  integer $contactId
     * @param  integer $contactPersonId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($contactId, $contactPersonId, $organizationId)
    {
        return self::where('id', $contactPersonId)
            ->where('contact_id', $contactId)
            ->where('organization_id', $organizationId)
            ->exists();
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
