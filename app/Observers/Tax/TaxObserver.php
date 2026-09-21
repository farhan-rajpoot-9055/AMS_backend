<?php

namespace App\Observers\Tax;

use App\Models\Tax;
use App\Services\ActivityLogService;

class TaxObserver
{
    /**
     * Handle the tax "created" event.
     *
     * @param Tax $tax
     * @return void
     */
    public function created(Tax $tax)
    {
        with(new ActivityLogService())->store(
            'Tax created',
            'created',
            $tax->id,
            'tax',
            'Tax '.$tax->name.' created',
            'Tax');
    }

    /**
     * Handle the tax "updated" event.
     *
     * @param Tax $tax
     * @return void
     */
    public function updated(Tax $tax)
    {
        with(new ActivityLogService())->store(
            'Tax updated',
            'updated',
            $tax->id,
            'tax',
            'Tax '.$tax->name.' updated',
            'Tax');
    }

    /**
     * Handle the tax "deleted" event.
     *
     * @param Tax $tax
     * @return void
     */
    public function deleted(Tax $tax)
    {
        with(new ActivityLogService())->store(
            'Tax deleted',
            'deleted',
            $tax->id,
            'tax',
            'Tax '.$tax->name.' deleted',
            'Tax');
    }

    /**
     * Handle the tax "restored" event.
     *
     * @param Tax $tax
     * @return void
     */
    public function restored(Tax $tax)
    {
        //
    }

    /**
     * Handle the tax "force deleted" event.
     *
     * @param Tax $tax
     * @return void
     */
    public function forceDeleted(Tax $tax)
    {
        //
    }
}
