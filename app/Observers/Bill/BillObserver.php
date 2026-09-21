<?php

namespace App\Observers\Bill;

use App\Models\Bill\Bill;
use App\Services\Bill\BillService;

class BillObserver
{
    /**
     * Handle the bill "created" event.
     *
     * @param  Bill  $bill
     * @return void
     */
    public function created(Bill $bill)
    {
    }

    /**
     * Handle the bill "updated" event.
     *
     * @param  Bill  $bill
     * @return void
     */
    public function updated(Bill $bill)
    {
    }

    /**
     * Handle the bill "deleted" event.
     *
     * @param  Bill  $bill
     * @return void
     */
    public function deleted(Bill $bill)
    {
        if($bill->recurring_bills == 1){
            with(new BillService())->recurringlogActivity(
                $bill,
                'deleted',
                'Recurring Bill deleted.'
            );
        }else{
            with(new BillService())->logActivity(
                $bill,
                'deleted',
                'Bill deleted.'
            );
        }
        
    }

    /**
     * Handle the bill "restored" event.
     *
     * @param  Bill  $bill
     * @return void
     */
    public function restored(Bill $bill)
    {
        //
    }

    /**
     * Handle the bill "force deleted" event.
     *
     * @param  Bill  $bill
     * @return void
     */
    public function forceDeleted(Bill $bill)
    {
        //
    }
}
