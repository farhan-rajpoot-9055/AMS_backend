<?php
/**
 * Item Images with primary image helper
 *
 * Take item images array and create new images array if image has primary image
 *
 * @param array $images item images
 * @param int $itemId item id
 * @param int $orgId organization id
 * @return array
 */
function ItemImages($images,$itemId,$orgId){
    if ($images == null){
        return [];
    }
    $newImages = [];
    $primaryImage = \App\Models\Item\ItemPrimaryImage::where(['item_id'=>$itemId, 'organization_id'=>$orgId])->first();
    if($primaryImage && $primaryImage->image_path){
        $newImages[] = $primaryImage->image_path;
    }
    foreach($images as $img){
        if(!in_array($img,$newImages)){
            $newImages[] = $img;
        }
    }
    return $newImages;
}
