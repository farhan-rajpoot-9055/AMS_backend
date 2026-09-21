<?php

namespace App\Services\FIFOServices;

use App\Models\Item\Item;

class ItemsFifoService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        //echo 'items fifo org id: '. $organizationId;
        //echo "\r\n";
        $items = Item::where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        //dd($items);
        //echo ' total items ' . count($items);
        //echo "\r\n";
        $count = 1;
        $limit = $package->items_limit;
        if($limit == null){
            return $items;
        }
        if(count($items) <= $limit) {
            return $items;
        }
        foreach ($items as $key=>$item) {
            if($count <= $limit && $item->is_active == 0) {
                $count++;
            } else {
                $item->is_active = 0;
                $item->save();
            }
        }
        return $items;
    }

}
