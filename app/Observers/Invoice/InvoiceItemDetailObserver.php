<?php

namespace App\Observers\Invoice;

use App\Models\Invoice\InvoiceItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Stock;
use App\Models\SalesOrder\SalesOrderItemDetail;
use DB;
use App\Models\Invoice\Invoice;
use App\Services\Invoice\InvoiceService;

class InvoiceItemDetailObserver
{
    /**
     * Handle the invoice item detail "created" event.
     *
     * @param  \App\InvoiceItemDetail  $invoiceItemDetail
     * @return void
     */
    public function created(InvoiceItemDetail $invoiceItemDetail)
    {
        with(new InvoiceService())->handleInvoiceItemDetailCreated($invoiceItemDetail);
    }

    /**
     * Handle the invoice item detail "updated" event.
     *
     * @param  \App\InvoiceItemDetail  $invoiceItemDetail
     * @return void
     */
    public function updated(InvoiceItemDetail $invoiceItemDetail)
    {
        // 
    }
    /**
     * Handle the invoice item detail "updating" event.
     *
     * @param  \App\InvoiceItemDetail  $invoiceItemDetail
     * @return void
     */
    public function updating(InvoiceItemDetail $invoiceItemDetail)
    {
        with(new InvoiceService())->handleInvoiceItemDetailUpdating($invoiceItemDetail);
    }

    /**
     * Handle the invoice item detail "deleted" event.
     *
     * @param  \App\InvoiceItemDetail  $invoiceItemDetail
     * @return void
     */
    public function deleted(InvoiceItemDetail $invoiceItemDetail)
    {
        with(new InvoiceService())->handleInvoiceItemDetailDeleted($invoiceItemDetail);
    }

    /**
     * Handle the invoice item detail "restored" event.
     *
     * @param  \App\InvoiceItemDetail  $invoiceItemDetail
     * @return void
     */
    public function restored(InvoiceItemDetail $invoiceItemDetail)
    {
        //
    }

    /**
     * Handle the invoice item detail "force deleted" event.
     *
     * @param  \App\InvoiceItemDetail  $invoiceItemDetail
     * @return void
     */
    public function forceDeleted(InvoiceItemDetail $invoiceItemDetail)
    {
        //    
    }
}
