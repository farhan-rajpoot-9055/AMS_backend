<?php

namespace App\Observers\Estimates;


use App\Models\Currency\Currency;
use App\Models\Estimates\Estimates;
use App\Models\ActivityLog;
use App\Services\Estimates\EstimatesService;

class EstimatesObserver
{
    /**
     * Handle the Estimates "created" event.
     *
     * @param  Estimates  $Estimates
     * @return void
     */
    public function created(Estimates $Estimates)
    {
        with(new EstimatesService())->logActivity(
            $Estimates,
            'created',
            'Estimates ' . $Estimates->estimates_no . ' created of amount ' .Currency::find($Estimates->currency_id)->symbol. $Estimates->total
        );
    }

    /**
     * Handle the Estimates "updated" event.
     *
     * @param Estimates $Estimates
     * @return void
     */
    public function updated(Estimates $Estimates)
    {
        with(new EstimatesService())->logActivity(
            $Estimates,
            'updated',
            'Estimates ' . $Estimates->estimates_no . ' updated '
        );
    }

    /**
     * Handle the Estimates "deleted" event.
     *
     * @param Estimates $Estimates
     * @return void
     */
    public function deleted(Estimates $Estimates)
    {
        with(new EstimatesService())->logActivity(
            $Estimates,
            'deleted',
            'Estimates ' . $Estimates->estimates_no . ' deleted '
        );
    }

    /**
     * Handle the Estimates "restored" event.
     *
     * @param Estimates $Estimates
     * @return void
     */
    public function restored(Estimates $Estimates)
    {
        //
    }

    /**
     * Handle the Estimates "force deleted" event.
     *
     * @param Estimates $Estimates
     * @return void
     */
    public function forceDeleted(Estimates $Estimates)
    {
        //
    }
}
