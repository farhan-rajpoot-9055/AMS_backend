<?php

namespace App\Models\Item;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemGroupTax extends BaseModel
{
    use SoftDeletes;

    protected $table = 'item_group_tax';

    /**
     * @var string
     */

    protected $fillable = [
        'item_id',
        'group_tax_id',
        'extra_taxes',
        'taxes_ratio',
        'organization_id',
        'created_at',
        'updated_at',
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
