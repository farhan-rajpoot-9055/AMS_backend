<?php

namespace App\Models\Item;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawItem extends Model
{
    use SoftDeletes;

    protected $table = 'raw_items';

    protected $fillable = [
        'name',
        'description',
        'unit',
        'images',
        'is_active',
        'opening_stock',
        //'remaining_stock',
        'physical_stock',
        'accounting_stock',
        're_order_level',
        'created_by',
        'organization_id'
    ];

    public static function doesItemExist($id, $organizationId)
    {
        return RawItem::where('id', $id)
            ->where('organization_id', $organizationId)
            ->exists();
    }
    public function items()
    {
        return $this->belongsToMany(Item::class, 'raw_item_associations', 'raw_item_id', 'item_id')
            ->withPivot('quantity', 'deleted_at')->whereNull('raw_item_associations.deleted_at');
    }
    public function getImagesAttribute($value)
    {
        if ($value == null) {
            return [];
        }
        $newImages = [];
        $images = json_decode($value);
        foreach ($images as $img) {
            if (!in_array($img, $newImages)) {
                $newImages[] = $img;
            }
        }
        return $newImages;
    }
}
