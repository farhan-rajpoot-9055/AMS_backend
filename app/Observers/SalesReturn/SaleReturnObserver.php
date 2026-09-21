<?php

namespace App\Observers\SalesReturn;

use App\Models\SalesReturn\SaleReturn;
use App\Services\SalesReturn\SalesReturnService;

class SaleReturnObserver
{
    /**
     * Handle the sales return "created" event.
     *
     * @param $salesReturn
     * @return void
     */
    public function created(SaleReturn $salesReturn)
    {
        with(new SalesReturnService())->logActivity(
            $salesReturn,
            'created',
            'Sales Return ' . $salesReturn->sales_return_no . ' created'
        );
        //with(new SalesReturnService())->handleSaleReturnCreated($salesReturn);
    }

    /**
     * Handle the sales return "updated" event.
     *
     * @param $salesReturn
     * @return void
     */
    public function updated(SaleReturn $salesReturn)
    {
        with(new SalesReturnService())->logActivity(
            $salesReturn,
            'updated',
            'Sales Return ' . $salesReturn->sales_return_no . ' updated'
        );
    }

    /**
     * Handle the sales return "deleted" event.
     *
     * @param $salesReturn
     * @return void
     */
    public function deleted(SaleReturn $salesReturn)
    {
        with(new SalesReturnService())->logActivity(
            $salesReturn,
            'deleted',
            'Sales Return ' . $salesReturn->sales_return_no . ' deleted '
        );
    }

    /**
     * Handle the sales return "restored" event.
     *
     * @param $salesReturn
     * @return void
     */
    public function restored(SaleReturn $salesReturn)
    {
        //
    }

    /**
     * Handle the sales return "force deleted" event.
     *
     * @param $salesReturn
     * @return void
     */
    public function forceDeleted(SaleReturn $salesReturn)
    {
        //
    }
}
