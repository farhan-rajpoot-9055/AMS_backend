<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseTags extends Model
{
    use HasFactory;
    protected $fillable = [
        'expense_id',
        'expense_details_id',
        'category_id',
        'tag_id',
        'tag_name',
        'tag_details_id',
        'tag_details_name',
        'is_active',
        'sortorder',
        'created_by',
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
