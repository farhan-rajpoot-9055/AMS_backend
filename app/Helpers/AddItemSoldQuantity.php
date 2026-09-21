<?php

use App\Models\Item\Item;

/**
 * check Estimate Modules permission before converting estimate to SO or Invoice
 * @param $organizationId
 * @param $itemId
 * @param $quantity
 * @param $type
 * @return string
 */
function AddItemSoldQuantity($organizationId, $itemId, $quantity, $type)
{
    $item =Item::where(['id'=>$itemId,'organization_id'=> $organizationId])->first();
    if(!$item){
        abort(404,'item not found');
    }
    if($type === 'increment'){
        $soldQuantity = $item->sold_quantity + $quantity;
    }else{
        $soldQuantity = $item->sold_quantity - $quantity;
    }
    $item->update(['sold_quantity' => $soldQuantity]);
}