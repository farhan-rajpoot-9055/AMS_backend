<?php

namespace App\Models\Contact;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactAddress extends BaseModel
{
    use SoftDeletes;

    protected $table = 'contact_addresses';

    protected $fillable = [
        'address_type',
        'attention',
        'street',
        'street_2',
        'country_id',
        'city',
        'state',
        'zip_code',
        'fax',
        'phone',
        'is_active',
        'contact_id',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    protected $appends = [ 'country_name' ];

    public function getCountryNameAttribute()
    {
        if ( empty($this->getCountry) ){
            
            unset($this->getCountry);

            return null;
        }

        $a = $this->getCountry->country_name;

        unset($this->getCountry);

        return $a;
    }

    public function getCountry(){
        return $this->hasOne('App\Models\Country', 'id', 'country_id');
    }

    /**
     * Find contact address id for a specific organization
     *
     * @param  integer $contactId
     * @param  integer $contactAddressId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($contactId, $contactAddressId, $organizationId)
    {
        return self::where('id', $contactAddressId)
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
