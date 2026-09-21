<?php

namespace App\Observers\Invoice;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Currency\Currency;
use App\Services\PaymentReceivedService;

class AdvancePaymentObserver
{
    /**
     * Handle the advance payment "created" event.
     *
     * @param  \App\Models\AdvancePayment\AdvancePayment  $advancePayment
     * @return void
     */
    public function created(AdvancePayment $advancePayment)
    {
        //
    }

    /**
     * Handle the advance payment "updated" event.
     *
     * @param  \App\Models\AdvancePayment\AdvancePayment  $advancePayment
     * @return void
     */
    public function updated(AdvancePayment $advancePayment)
    {
        //
    }

    /**
     * Handle the advance payment "deleted" event.
     *
     * @param  \App\Models\AdvancePayment\AdvancePayment  $advancePayment
     * @return void
     */
    public function deleted(AdvancePayment $advancePayment)
    {
        with(new PaymentReceivedService())->logActivity(
            $advancePayment,
            'deleted',
            'Payment of amount '.Currency::find($advancePayment->currency_id)->symbol.$advancePayment->payment.' deleted.'
        );
    }

    /**
     * Handle the advance payment "restored" event.
     *
     * @param  \App\Models\AdvancePayment\AdvancePayment  $advancePayment
     * @return void
     */
    public function restored(AdvancePayment $advancePayment)
    {
        //
    }

    /**
     * Handle the advance payment "force deleted" event.
     *
     * @param  \App\Models\AdvancePayment\AdvancePayment  $advancePayment
     * @return void
     */
    public function forceDeleted(AdvancePayment $advancePayment)
    {
        //
    }
}
