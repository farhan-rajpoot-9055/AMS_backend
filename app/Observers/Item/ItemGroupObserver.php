<?php

namespace App\Observers\Item;

use App\Models\ItemGroup\ItemGroup;
use App\Services\ActivityLogService;

class ItemGroupObserver
{
    /**
     * Handle the item group "created" event.
     *
     * @param ItemGroup $itemGroup
     * @return void
     */
    public function created(ItemGroup $itemGroup)
    {
        with(new ActivityLogService())->store(
            'Item Group created',
            'created',
            $itemGroup->id,
            'item_group',
            'Item Group '.$itemGroup->name.' created',
            'ItemGroup');
    }

    /**
     * Handle the item group "updated" event.
     *
     * @param ItemGroup $itemGroup
     * @return void
     */
    public function updated(ItemGroup $itemGroup)
    {
        with(new ActivityLogService())->store(
            'Item Group updated',
            'updated',
            $itemGroup->id,
            'item_group',
            'Item Group '.$itemGroup->name.' updated',
            'ItemGroup');
    }

    /**
     * Handle the item group "deleted" event.
     *
     * @param ItemGroup $itemGroup
     * @return void
     */
    public function deleted(ItemGroup $itemGroup)
    {
        with(new ActivityLogService())->store(
            'Item Group deleted',
            'deleted',
            $itemGroup->id,
            'item_group',
            'Item Group '.$itemGroup->name.' deleted',
            'ItemGroup');
    }

    /**
     * Handle the item group "restored" event.
     *
     * @param ItemGroup $itemGroup
     * @return void
     */
    public function restored(ItemGroup $itemGroup)
    {
        //
    }

    /**
     * Handle the item group "force deleted" event.
     *
     * @param ItemGroup $itemGroup
     * @return void
     */
    public function forceDeleted(ItemGroup $itemGroup)
    {
        //
    }
}
