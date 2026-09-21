<?php

namespace App\Observers\Bill;

use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Currency\Currency;
use App\Services\Bill\BillPaymentRecordService;

class BillPaymentRecordObserver
{
    /**
     * Handle the bill payment record "created" event.
     *
     * @param  BillPaymentRecord  $billPaymentRecord
     * @return void
     */
    public function created(BillPaymentRecord $billPaymentRecord)
    {
        $bill = Bill::find($billPaymentRecord->bill_id);
        with(new BillPaymentRecordService())->handleBillPaymentRecordCreated($billPaymentRecord);
        with(new BillPaymentRecordService())->logActivity(
            $billPaymentRecord,
            $bill,
            'created',
            'Payment recorded for bill of amount ' . Currency::find($bill->currency_id)->symbol . $billPaymentRecord->payment_made . '.'
        );
    }

    /**
     * Handle the bill payment record "updated" event.
     *
     * @param  BillPaymentRecord  $billPaymentRecord
     * @return void
     */
    public function updated(BillPaymentRecord $billPaymentRecord)
    {
        //
    }

    /**
     * Handle the bill payment record "deleted" event.
     *
     * @param  BillPaymentRecord  $billPaymentRecord
     * @return void
     */
    public function deleted(BillPaymentRecord $billPaymentRecord)
    {
        $bill = Bill::find($billPaymentRecord->bill_id);
        with(new BillPaymentRecordService())->handleBillPaymentRecordDelete($billPaymentRecord);
        with(new BillPaymentRecordService())->logActivity(
            $billPaymentRecord,
            $bill,
            'deleted',
            'Payment of amount ' . Currency::find($bill->currency_id)->symbol . $billPaymentRecord->payment_made . ' deleted.'
        );
    }

    /**
     * Handle the bill payment record "restored" event.
     *
     * @param  BillPaymentRecord  $billPaymentRecord
     * @return void
     */
    public function restored(BillPaymentRecord $billPaymentRecord)
    {
        //
    }

    /**
     * Handle the bill payment record "force deleted" event.
     *
     * @param  BillPaymentRecord  $billPaymentRecord
     * @return void
     */
    public function forceDeleted(BillPaymentRecord $billPaymentRecord)
    {
        //
    }
}
