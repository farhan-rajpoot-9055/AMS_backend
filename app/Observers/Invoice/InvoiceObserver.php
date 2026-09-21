<?php

namespace App\Observers\Invoice;

use App\Models\Invoice\Invoice;
use App\Models\SalesOrder\SalesOrder;
use App\Services\Invoice\InvoiceService;
use App\Services\SalesOrder\SalesOrderService;

class InvoiceObserver
{
    /**
     * Handle the invoice "created" event.
     *
     * @param  \App\Invoice  $invoice
     * @return void
     */
    public function created(Invoice $invoice)
    {
        //
    }

    /**
     * Handle the invoice "updated" event.
     *
     * @param  \App\Invoice  $invoice
     * @return void
     */
    public function updated(Invoice $invoice)
    {
        //
    }

    /**
     * Handle the invoice "deleted" event.
     *
     * @param  \App\Invoice  $invoice
     * @return void
     */
    public function deleted(Invoice $invoice)
    {
        if($invoice->recurring_invoice == 1){
            with(new InvoiceService())->recurringlogActivity(
                $invoice,
                'deleted',
                'Recurring Invoice  deleted.'
            );
        }else{
            with(new InvoiceService())->logActivity(
                $invoice,
                'deleted',
                'Invoice  deleted.'
            );
        }
    }

    /**
     * Handle the invoice "restored" event.
     *
     * @param  \App\Invoice  $invoice
     * @return void
     */
    public function restored(Invoice $invoice)
    {
        //
    }

    /**
     * Handle the invoice "force deleted" event.
     *
     * @param  \App\Invoice  $invoice
     * @return void
     */
    public function forceDeleted(Invoice $invoice)
    {
        //
    }
}
