<?php

namespace App\Observers\Bill;

use App\Models\Bill\BillItemDetail;
use App\Services\Bill\BillService;

class BillItemDetailObserver
{
    /**
     * Handle the bill item detail "created" event.
     *
     * @param  BillItemDetail  $billItemDetail
     * @return void
     */
    public function created(BillItemDetail $billItemDetail)
    {
        with(new BillService())->handleBillItemDetailCreated($billItemDetail);
    }

    /**
     * Handle the bill item detail "updating" event
     *
     * @param BillItemDetail $billItemDetail
     */
    public function updating(BillItemDetail $billItemDetail)
    {
        with(new BillService())->handleBillItemDetailUpdating($billItemDetail);
    }

    /**
     * Handle the bill item detail "updated" event.
     *
     * @param  BillItemDetail  $billItemDetail
     * @return void
     */
    public function updated(BillItemDetail $billItemDetail)
    {
        //
    }

    /**
     * Handle the bill item detail "deleted" event.
     *
     * @param  BillItemDetail  $billItemDetail
     * @return void
     */
    public function deleted(BillItemDetail $billItemDetail)
    {
        with(new BillService())->handleBillItemDetailDeleted($billItemDetail);
    }

    /**
     * Handle the bill item detail "restored" event.
     *
     * @param  BillItemDetail  $billItemDetail
     * @return void
     */
    public function restored(BillItemDetail $billItemDetail)
    {
        //
    }

    /**
     * Handle the bill item detail "force deleted" event.
     *
     * @param  BillItemDetail  $billItemDetail
     * @return void
     */
    public function forceDeleted(BillItemDetail $billItemDetail)
    {
        //
    }
}
