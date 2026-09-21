<?php

namespace App\Models\Category;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class GeneralCategory extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'general_categories';

    protected $fillable = [
        'name', 'slug', 'description', 'is_active','created_by','organization_id'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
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

    /**
     * Find name for a specific category
     *
     * @param string $name
     * @return mixed
     */
    public static function nameExists($name)
    {
         return self::where('name', 'like', '%'.$name.'%')->exists();
    }
}
