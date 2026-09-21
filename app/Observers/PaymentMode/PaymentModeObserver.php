<?php

namespace App\Observers\PaymentMode;

use App\Models\PaymentMode;
use App\Services\ActivityLogService;

class PaymentModeObserver
{
    /**
     * Handle the PaymentMode "created" event.
     *
     * @param PaymentMode $paymentMode
     * @return void
     */
    public function created(PaymentMode $paymentMode)
    {
        with(new ActivityLogService())->store(
            'PaymentMode created',
            'created',
            $paymentMode->id,
            'paymentMode',
            'PaymentMode '.$paymentMode->name.' created',
            'PaymentMode');
    }

    /**
     * Handle the PaymentMode "updated" event.
     *
     * @param PaymentMode $paymentMode
     * @return void
     */
    public function updated(PaymentMode $paymentMode)
    {
        with(new ActivityLogService())->store(
            'PaymentMode updated',
            'updated',
            $paymentMode->id,
            'paymentMode',
            'PaymentMode '.$paymentMode->name.' updated',
            'PaymentMode');
    }

    /**
     * Handle the PaymentMode "deleted" event.
     *
     * @param PaymentMode $paymentMode
     * @return void
     */
    public function deleted(PaymentMode $paymentMode)
    {
        with(new ActivityLogService())->store(
            'PaymentMode deleted',
            'deleted',
            $paymentMode->id,
            'paymentMode',
            'PaymentMode '.$paymentMode->name.' deleted',
            'PaymentMode');
    }

    /**
     * Handle the PaymentMode "restored" event.
     *
     * @param PaymentMode $paymentMode
     * @return void
     */
    public function restored(PaymentMode $paymentMode)
    {
        //
    }

    /**
     * Handle the PaymentMode "force deleted" event.
     *
     * @param PaymentMode $paymentMode
     * @return void
     */
    public function forceDeleted(PaymentMode $paymentMode)
    {
        //
    }
}
