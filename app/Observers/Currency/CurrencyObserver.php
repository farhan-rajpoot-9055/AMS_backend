<?php

namespace App\Observers\Currency;

use App\Models\Currency\Currency;
use App\Services\ActivityLogService;

class CurrencyObserver
{
    /**
     * Handle the Currency "created" event.
     *
     * @param Currency $currency
     * @return void
     */
    public function created(Currency $currency)
    {
        with(new ActivityLogService())->store(
            'Currency created',
            'created',
            $currency->id,
            'currency',
            'Currency '.$currency->name.' created',
            'Currency');
    }

    /**
     * Handle the Currency "updated" event.
     *
     * @param Currency $currency
     * @return void
     */
    public function updated(Currency $currency)
    {
        with(new ActivityLogService())->store(
            'Currency updated',
            'updated',
            $currency->id,
            'currency',
            'Currency '.$currency->name.' updated',
            'Currency');
    }

    /**
     * Handle the Currency "deleted" event.
     *
     * @param Currency $currency
     * @return void
     */
    public function deleted(Currency $currency)
    {
        with(new ActivityLogService())->store(
            'Currency deleted',
            'deleted',
            $currency->id,
            'currency',
            'Currency '.$currency->name.' deleted',
            'Currency');
    }

    /**
     * Handle the Currency "restored" event.
     *
     * @param Currency $currency
     * @return void
     */
    public function restored(Currency $currency)
    {
        //
    }

    /**
     * Handle the Currency "force deleted" event.
     *
     * @param Currency $currency
     * @return void
     */
    public function forceDeleted(Currency $currency)
    {
        //
    }
}
