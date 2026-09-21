<?php

namespace App\Observers\SalesReturn;

use App\Models\SalesReturn\SalesReturnDetails;
use App\Services\SalesReturn\SalesReturnService;

class SalesReturnDetailsObserver
{
    /**
     * Handle the sales return item detail "created" event.
     *
     * @param  SalesReturnDetails  $salesReturnDetail
     * @return void
     */
    public function created(SalesReturnDetails $salesReturnDetail)
    {
        //with(new SalesReturnService())->handleSaleReturnCreated($salesReturnDetail);
    }

    /**
     * Handle the sales return item detail "updated" event.
     *
     * @param  SalesReturnDetails  $salesReturnDetail
     * @return void
     */
    public function updated(SalesReturnDetails $salesReturnDetail)
    {
        //
    }

    /**
     * Handle the sales return item detail "deleted" event.
     *
     * @param  SalesReturnDetails  $salesReturnDetail
     * @return void
     */
    public function deleted(SalesReturnDetails $salesReturnDetail)
    {
        //with(new SalesReturnService())->handleSaleReturnDetailDeleted($salesReturnDetail);
    }

    /**
     * Handle the sales return item detail "restored" event.
     *
     * @param  SalesReturnDetails  $salesReturnDetail
     * @return void
     */
    public function restored(SalesReturnDetails $salesReturnDetail)
    {
        //
    }

    /**
     * Handle the sales return item detail "force deleted" event.
     *
     * @param  SalesReturnDetails  $salesReturnDetail
     * @return void
     */
    public function forceDeleted(SalesReturnDetails $salesReturnDetail)
    {
        //
    }
}
