<?php

namespace App\Observers\Invoice;

use App\Models\AdvancePayment\PaymentRefund;
use App\Models\Currency\Currency;
use App\Services\Invoice\AdvancePaymentRefundService;

class PaymentRefundObserver
{
    /**
     * Handle the payment received refund "created" event.
     *
     * @param $paymentRefund
     * @return void
     */
    public function created(PaymentRefund $paymentRefund)
    {
        with(new AdvancePaymentRefundService())->logActivity(
            $paymentRefund,
            'created',
            'Refund of '.Currency::find($paymentRefund->currency_id)->symbol.$paymentRefund->amount.' created'
        );
    }

    /**
     * Handle the payment received refund "updated" event.
     *
     * @param $paymentRefund
     * @return void
     */
    public function updated(PaymentRefund $paymentRefund)
    {
        with(new AdvancePaymentRefundService())->logActivity(
            $paymentRefund,
            'updated',
            'Refund of '.Currency::find($paymentRefund->currency_id)->symbol.$paymentRefund->amount.' updated'
        );
    }

    /**
     * Handle the payment received refund "deleted" event.
     *
     * @param $paymentRefund
     * @return void
     */
    public function deleted(PaymentRefund $paymentRefund)
    {
        with(new AdvancePaymentRefundService())->logActivity(
            $paymentRefund,
            'deleted',
            'Refunds of '.Currency::find($paymentRefund->currency_id)->symbol.$paymentRefund->amount.' deleted '
        );
    }

    /**
     * Handle the payment received refund "restored" event.
     *
     * @param $paymentRefund
     * @return void
     */
    public function restored(PaymentRefund $paymentRefund)
    {
        //
    }

    /**
     * Handle the payment received refund "force deleted" event.
     *
     * @param $paymentRefund
     * @return void
     */
    public function forceDeleted(PaymentRefund $paymentRefund)
    {
        //
    }
}
