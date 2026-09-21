<?php

namespace App\Models\Category;

use App\Models\Item\Item;
use Illuminate\Database\Eloquent\Model;
use App\Traits\PlatformType;
use Illuminate\Database\Eloquent\SoftDeletes;

// use Illuminate\Database\Eloquent\Factories\HasFactory;

class Category extends Model
{
//    use HasFactory;
    use SoftDeletes;
    use PlatformType;

    protected $table = 'categories';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'total_items',
        'is_active',
        'sortorder',
        'platform_type',
        'organization_id',
        'created_by',
        'updated_by',
    ];

    /**
     * Find category id for a specific organization
     *
     * @param  integer $categotyId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($categotyId, $organizationId)
    {
        return self::where('id', $categotyId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function existInItem($categotyId, $organizationId)
    {
        return Item::where('category_id', $categotyId)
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

    /**
     * Find name for a specific category
     *
     * @param string $name
     * @param integer $organizationId
     * @return mixed
     */
    public static function categoryNameExists($name, $organizationId)
    {
        return self::where('name',$name)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public function Item()
    {
        return $this->hasMany('App\Models\Item\Item', 'category_id', 'id');
    }

}
