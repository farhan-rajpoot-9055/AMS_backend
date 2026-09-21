<?php

namespace App\Services\FIFOEnableServices;

use App\Models\Warehouse;

class WarehouseFifoEnableService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        $wareHouses = Warehouse::where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        //dd($wareHouses);
        $count = 1;
        $limit = $package->warehouses_limit;
        // if limit is null
        if($limit == null) {
            foreach ($wareHouses as $key=>$wareHouse) {
                if($wareHouse->is_active == 0) {
                    $wareHouse->is_active = 1;
                    $wareHouse->save();
                }
            }
        }
        foreach ($wareHouses as $key=>$wareHouse) {
            if($count <= $limit && $wareHouse->is_active == 0) {
                $wareHouse->is_active = 1;
                $wareHouse->save();
                $count++;
            } else {
                $count++;
            }
        }
        return $wareHouses;
    }

}
