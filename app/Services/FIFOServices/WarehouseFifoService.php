<?php

namespace App\Services\FIFOServices;

use App\Models\Warehouse;

class WarehouseFifoService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package,$primaryWareHouse)
    {
        //echo 'ware house primary: '. $primaryWareHouse;
        $wareHouses = Warehouse::where(['organization_id' => $organizationId])->whereNotIn('id',[$primaryWareHouse])->orderBy('created_at', 'asc')->get();
        //echo ' total ware houses ' . count($wareHouses);
        //echo "\r\n";
        //dd($wareHouses);
        if($package->warehouses_limit == null){
            return $wareHouses;
        }
        $count = 1;

        $limit = $package->warehouses_limit -1;
       /* if($limit == null){
            return $wareHouses;
        }*/
        if(count($wareHouses) <= $limit) {
            return $wareHouses;
        }
        foreach ($wareHouses as $key=>$wareHouse) {
            if($count <= $limit) {
                $count++;
            } else {
                $wareHouse->is_active = 0;
                $wareHouse->save();
            }
        }
        return $wareHouses;
    }

}
