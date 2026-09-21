<?php

namespace App\Observers\SalesOrder;


use App\Models\Currency\Currency;
use App\Models\SalesOrder\SalesOrder;
use App\Models\ActivityLog;
use App\Services\SalesOrder\SalesOrderService;

class SalesOrderObserver
{
    /**
     * Handle the sales order "created" event.
     *
     * @param  SalesOrder  $salesOrder
     * @return void
     */
    public function created(SalesOrder $salesOrder)
    {
        with(new SalesOrderService())->logActivity(
            $salesOrder,
            'created',
            'Sales Order ' . $salesOrder->sales_order_no . ' created of amount ' .Currency::find($salesOrder->currency_id)->symbol. $salesOrder->total
        );
    }

    /**
     * Handle the sales order "updated" event.
     *
     * @param SalesOrder $salesOrder
     * @return void
     */
    public function updated(SalesOrder $salesOrder)
    {
        with(new SalesOrderService())->logActivity(
            $salesOrder,
            'updated',
            'Sales Order ' . $salesOrder->sales_order_no . ' updated '
        );
    }

    /**
     * Handle the sales order "deleted" event.
     *
     * @param SalesOrder $salesOrder
     * @return void
     */
    public function deleted(SalesOrder $salesOrder)
    {
        with(new SalesOrderService())->logActivity(
            $salesOrder,
            'deleted',
            'Sales Order ' . $salesOrder->sales_order_no . ' deleted '
        );
    }

    /**
     * Handle the sales order "restored" event.
     *
     * @param SalesOrder $salesOrder
     * @return void
     */
    public function restored(SalesOrder $salesOrder)
    {
        //
    }

    /**
     * Handle the sales order "force deleted" event.
     *
     * @param SalesOrder $salesOrder
     * @return void
     */
    public function forceDeleted(SalesOrder $salesOrder)
    {
        //
    }
}
