<?php

namespace App\Observers\Invoice;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Currency\Currency;
use App\Services\Invoice\InvoicePaymentRecordService;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;

class InvoicePaymentRecordObserver
{
    /**
     * Handle the invoice payment record "created" event.
     *
     * @param  \App\InvoicePaymentRecord  $invoicePaymentRecord
     * @return void
     */
    public function created(InvoicePaymentRecord $invoicePaymentRecord)
    {
        if(isset(request()->_current_user->current_organization_id)){
            $orgId = request()->_current_user->current_organization_id;
        }else{
            $orgId = $invoicePaymentRecord->organization_id;
        }
        $invoice = Invoice::where('organization_id', $orgId)
            ->where('id', $invoicePaymentRecord->invoice_id)
            ->first();
        $description  = 'Payment recorded for invoice of amount ' . Currency::find($invoice->currency_id)->symbol . $invoicePaymentRecord->payment_made;
        if($invoicePaymentRecord->advance_payment_id){
            $advancePayment = AdvancePayment::where('id',$invoicePaymentRecord->advance_payment_id)->first();
            if($advancePayment){
                $description = $description. ' from Advance Payment '.$advancePayment->payment_no;
            }
        }
        with(new InvoicePaymentRecordService())->logActivity(
            $invoicePaymentRecord,
            $invoice,
            'created',
            $description.'.'
        );
    }

    /**
     * Handle the invoice payment record "updated" event.
     *
     * @param  \App\InvoicePaymentRecord  $invoicePaymentRecord
     * @return void
     */
    public function updated(InvoicePaymentRecord $invoicePaymentRecord)
    {
        //
    }

    /**
     * Handle the invoice payment record "deleted" event.
     *
     * @param  \App\InvoicePaymentRecord  $invoicePaymentRecord
     * @return void
     */
    public function deleted(InvoicePaymentRecord $invoicePaymentRecord)
    {
        $invoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
            ->where('id', $invoicePaymentRecord->invoice_id)
            ->first();
        with(new InvoicePaymentRecordService())->logActivity(
            $invoicePaymentRecord,
            $invoice,
            'deleted',
            'Payment of amount ' . Currency::find($invoice->currency_id)->symbol .
            $invoicePaymentRecord->payment_made . ' deleted.'
        );
    }

    /**
     * Handle the invoice payment record "restored" event.
     *
     * @param  \App\InvoicePaymentRecord  $invoicePaymentRecord
     * @return void
     */
    public function restored(InvoicePaymentRecord $invoicePaymentRecord)
    {
        //
    }

    /**
     * Handle the invoice payment record "force deleted" event.
     *
     * @param  \App\InvoicePaymentRecord  $invoicePaymentRecord
     * @return void
     */
    public function forceDeleted(InvoicePaymentRecord $invoicePaymentRecord)
    {
        //
    }
}
