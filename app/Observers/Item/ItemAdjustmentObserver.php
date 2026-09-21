<?php

namespace App\Observers\Item;

use App\Models\Item\ItemAdjustment;
use App\Services\ActivityLogService;

class ItemAdjustmentObserver
{
    /**
     * Handle the item adjustment "created" event.
     *
     * @param ItemAdjustment $item
     * @return void
     */
    public function created(ItemAdjustment $item)
    {
        with(new ActivityLogService())->store(
            'Item Adjustment created',
            'created',
            $item->id,
            'item',
            'Item Adjustment created',
            'ItemAdjustment');
    }

    /**
     * Handle the item adjustment "updated" event.
     *
     * @param ItemAdjustment $item
     * @return void
     */
    public function updated(ItemAdjustment $item)
    {
        with(new ActivityLogService())->store(
            'Item Adjustment updated',
            'updated',
            $item->id,
            'item',
            'Item Adjustment updated',
            'ItemAdjustment');
    }

    /**
     * Handle the item adjustment "deleted" event.
     *
     * @param ItemAdjustment $item
     * @return void
     */
    public function deleted(ItemAdjustment $item)
    {
        with(new ActivityLogService())->store(
            'Item Adjustment deleted',
            'deleted',
            $item->id,
            'item',
            'Item Adjustment deleted',
            'ItemAdjustment');
    }

    /**
     * Handle the item adjustment "restored" event.
     *
     * @param ItemAdjustment $item
     * @return void
     */
    public function restored(ItemAdjustment $item)
    {
        //
    }

    /**
     * Handle the item adjustment "force deleted" event.
     *
     * @param ItemAdjustment $item
     * @return void
     */
    public function forceDeleted(ItemAdjustment $item)
    {
        //
    }
}
