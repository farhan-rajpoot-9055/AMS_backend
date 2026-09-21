<?php

namespace App\Observers\Receive;

use App\Models\Receive\Receive;
use App\Services\Receive\ReceiveService;

class ReceiveObserver
{
    /**
     * Handle the receive "created" event.
     *
     * @param  \App\Models\Receive\Receive $receive
     * @return void
     */
    public function created(Receive $receive)
    {
        with(new ReceiveService())->logActivity(
            $receive,
            'created',
            'Receive ' . $receive->receive_no . ' created'
        );
        with(new ReceiveService())->handleReceiveCreated($receive);
    }

    /**
     * Handle the receive "updated" event.
     *
     * @param  \App\Models\Receive\Receive $receive
     * @return void
     */
    public function updated(Receive $receive)
    {
        //
    }

    /**
     * Handle the receive "deleted" event.
     *
     * @param  \App\Models\Receive\Receive $receive
     * @return void
     */
    public function deleted(Receive $receive)
    {
        with(new ReceiveService())->logActivity(
            $receive,
            'deleted',
            'Receive ' . $receive->receive_no . ' deleted'
        );
    }

    /**
     * Handle the receive "restored" event.
     *
     * @param  \App\Models\Receive\Receive $receive
     * @return void
     */
    public function restored(Receive $receive)
    {
        //
    }

    /**
     * Handle the receive "force deleted" event.
     *
     * @param  \App\Models\Receive\Receive $receive
     * @return void
     */
    public function forceDeleted(Receive $receive)
    {
        //
    }
}
