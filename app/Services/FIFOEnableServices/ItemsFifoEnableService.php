<?php

namespace App\Services\FIFOEnableServices;

use App\Models\Item\Item;

class ItemsFifoEnableService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        $items = Item::where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        foreach ($items as $key=>$item) {
            if($item->is_active == 0) {
                $item->is_active = 1;
                $item->save();
            }
        }
        return $items;
    }

}
