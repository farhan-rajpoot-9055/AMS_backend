<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class TaxGroup extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'tax_group';

    protected $fillable = [
        'name', 'organization_id', 'created_by', 'platform_type'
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

    public function taxGroupDetails()
    {
        return $this->hasMany('App\Models\TaxGroupDetails', 'tax_group_id', 'id')->orderBy('id', 'asc');
    }

}
