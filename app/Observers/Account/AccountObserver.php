<?php

namespace App\Observers\Account;

use App\Models\Account\Account;
use App\Services\ActivityLogService;

class AccountObserver
{
    /**
     * Handle the Account "created" event.
     *
     * @param Account $account
     * @return void
     */
    public function created(Account $account)
    {
        with(new ActivityLogService())->store(
            'Account created',
            'created',
            $account->id,
            'account',
            'Account '.$account->title.' created',
            'Account');
    }

    /**
     * Handle the Account "updated" event.
     *
     * @param Account $account
     * @return void
     */
    public function updated(Account $account)
    {
        with(new ActivityLogService())->store(
            'Account updated',
            'updated',
            $account->id,
            'account',
            'Account '.$account->title.' updated',
            'Account');
    }

    /**
     * Handle the Account "deleted" event.
     *
     * @param Account $account
     * @return void
     */
    public function deleted(Account $account)
    {
        with(new ActivityLogService())->store(
            'Account deleted',
            'deleted',
            $account->id,
            'account',
            'Account '.$account->title.' deleted',
            'Account');
    }

    /**
     * Handle the Account "restored" event.
     *
     * @param Account $account
     * @return void
     */
    public function restored(Account $account)
    {
        //
    }

    /**
     * Handle the Account "force deleted" event.
     *
     * @param Account $account
     * @return void
     */
    public function forceDeleted(Account $account)
    {
        //
    }
}
