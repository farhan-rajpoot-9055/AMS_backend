<?php

namespace App\Models\Item;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemPrimaryImage extends BaseModel
{
    use SoftDeletes;

    protected $table = 'item_primary_images';

    protected $fillable = [
        'image_path',
        'item_id',
        'created_by',
        'organization_id',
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
  
    /**
     * Find unit for a specific organization
     *
     * @param string $image
     * @param integer $itemId
     * @param integer $organizationId
     * @return mixed
     */
    public static function imageExists($image, $itemId, $organizationId)
    {
        return self::where('image_path', $image)
            ->where('item_id', $itemId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Find unit for a specific item
     *
     * @param integer $itemId
     * @param integer $organizationId
     * @return mixed
     */
    public static function primaryImageForItemExists($itemId, $organizationId)
    {
        return self::where('item_id', $itemId)
            ->where('organization_id', $organizationId)
            ->where('platform_type', config('app.platform_type'))
            ->exists();
    }
}
