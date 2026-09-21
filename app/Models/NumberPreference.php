<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Preference;

class NumberPreference extends BaseModel
{
    protected $fillable = [
        'preferences',
        'type',
        'terms',
        'created_by',
        'organization_id',
        'updated_by',
        'platform_type'
    ];
    //
    use SoftDeletes;

    protected $table = 'number_preferences';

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

    public static function stock_type()
    {
        $result = Preference::where('organization_id', \Request::get('_current_user')->current_organization_id)->where('type', 'StockTracking')->first()->preferences;
        $decoded = json_decode($result);
        
        if ($decoded->stock->accounting == 1) {
            return 'accounting';
        }
        if ($decoded->stock->physical == 1) {
            return 'physical';
        }
    }
}
