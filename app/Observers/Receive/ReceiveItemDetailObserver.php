<?php

namespace App\Observers\Receive;

use App\Models\Receive\ReceiveItemDetail;
use App\Services\Receive\ReceiveService;

class ReceiveItemDetailObserver
{
    /**
     * Handle the receive item detail "created" event.
     *
     * @param  \App\Models\Receive\ReceiveItemDetail  $receiveItemDetail
     * @return void
     */
    public function created(ReceiveItemDetail $receiveItemDetail)
    {
        with(new ReceiveService())->handleReceiveItemDetailCreated($receiveItemDetail);
    }

    /**
     * Handle the receive item detail "updated" event.
     *
     * @param  \App\Models\Receive\ReceiveItemDetail  $receiveItemDetail
     * @return void
     */
    public function updated(ReceiveItemDetail $receiveItemDetail)
    {
        //
    }

    /**
     * Handle the receive item detail "deleted" event.
     *
     * @param  \App\Models\Receive\ReceiveItemDetail  $receiveItemDetail
     * @return void
     */
    public function deleted(ReceiveItemDetail $receiveItemDetail)
    {
        with(new ReceiveService())->handleReceiveItemDetailDeleted($receiveItemDetail);
    }

    /**
     * Handle the receive item detail "restored" event.
     *
     * @param  \App\Models\Receive\ReceiveItemDetail  $receiveItemDetail
     * @return void
     */
    public function restored(ReceiveItemDetail $receiveItemDetail)
    {
        //
    }

    /**
     * Handle the receive item detail "force deleted" event.
     *
     * @param  \App\Models\Receive\ReceiveItemDetail  $receiveItemDetail
     * @return void
     */
    public function forceDeleted(ReceiveItemDetail $receiveItemDetail)
    {
        //
    }
}
