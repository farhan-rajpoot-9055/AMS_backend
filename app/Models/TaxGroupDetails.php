<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaxGroupDetails extends BaseModel
{
    use SoftDeletes;

    protected $table = 'tax_group_details';

    protected $fillable = [
        'tax_group_id', 'tax_id', 'platform_type'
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

    protected $guarded = ['tax_group_id'];

    public function tax_details()
    {
        return $this->belongsTo('App\Models\Tax',  'tax_id', 'id');
    }

    public function tax()
    {
        return $this->hasOne('App\Models\Tax', 'tax_id', 'id');
    }

}
