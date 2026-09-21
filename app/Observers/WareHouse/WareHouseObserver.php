<?php

namespace App\Observers\WareHouse;

use App\Models\Warehouse;
use App\Services\ActivityLogService;

class WareHouseObserver
{
    /**
     * Handle the Warehouse "created" event.
     *
     * @param Warehouse $warehouse
     * @return void
     */
    public function created(Warehouse $warehouse)
    {
        with(new ActivityLogService())->store(
            'Warehouse created',
            'created',
            $warehouse->id,
            'warehouse',
            'Warehouse '.$warehouse->name.' created',
            'Warehouse');
    }

    /**
     * Handle the Warehouse "updated" event.
     *
     * @param Warehouse $warehouse
     * @return void
     */
    public function updated(Warehouse $warehouse)
    {
        with(new ActivityLogService())->store(
            'Warehouse updated',
            'updated',
            $warehouse->id,
            'warehouse',
            'Warehouse '.$warehouse->name.' updated',
            'Warehouse');
    }

    /**
     * Handle the Warehouse "deleted" event.
     *
     * @param Warehouse $warehouse
     * @return void
     */
    public function deleted(Warehouse $warehouse)
    {
        with(new ActivityLogService())->store(
            'Warehouse deleted',
            'deleted',
            $warehouse->id,
            'warehouse',
            'Warehouse '.$warehouse->name.' deleted',
            'Warehouse');
    }

    /**
     * Handle the Warehouse "restored" event.
     *
     * @param Warehouse $warehouse
     * @return void
     */
    public function restored(Warehouse $warehouse)
    {
        //
    }

    /**
     * Handle the Warehouse "force deleted" event.
     *
     * @param Warehouse $warehouse
     * @return void
     */
    public function forceDeleted(Warehouse $warehouse)
    {
        //
    }
}
