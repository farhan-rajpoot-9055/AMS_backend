<?php

namespace App\Observers\Item;

use App\Models\Item\Item;
use App\Services\Item\ItemService;
use App\Services\ActivityLogService;

class ItemObserver
{
    /**
     * Handle the item "created" event.
     *
     * @param Item $item
     * @return void
     */
    public function created(Item $item)
    {
        with(new ActivityLogService())->store(
            'Item created',
            'created',
            $item->id,
            'item',
            'Product '.$item->name.' created',
            'Item');
    }

    /**
     * Handle the item "updated" event.
     *
     * @param Item $item
     * @return void
     */
    public function updated(Item $item)
    {
        with(new ActivityLogService())->store(
            'Item updated',
            'updated',
            $item->id,
            'item',
            'Product '.$item->name.' updated',
            'Item');
    }

    /**
     * Handle the item "deleted" event.
     *
     * @param Item $item
     * @return void
     */
    public function deleted(Item $item)
    {
        with(new ActivityLogService())->store(
            'Item deleted',
            'deleted',
            $item->id,
            'item',
            'Product '.$item->name.' deleted',
            'Item');
    }

    /**
     * Handle the item "restored" event.
     *
     * @param Item $item
     * @return void
     */
    public function restored(Item $item)
    {
        //
    }

    /**
     * Handle the item "force deleted" event.
     *
     * @param Item $item
     * @return void
     */
    public function forceDeleted(Item $item)
    {
        //
    }
}
