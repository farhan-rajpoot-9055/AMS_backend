<?php

namespace App\Observers\Account;

use App\Models\Account\AccountGroup;
use App\Services\ActivityLogService;

class AccountGroupObserver
{
    /**
     * Handle the AccountGroup "created" event.
     *
     * @param AccountGroup $accountGroup
     * @return void
     */
    public function created(AccountGroup $accountGroup)
    {
        with(new ActivityLogService())->store(
            'AccountGroup created',
            'created',
            $accountGroup->id,
            'accountGroup',
            'AccountGroup '.$accountGroup->name.' created',
            'AccountGroup');
    }

    /**
     * Handle the AccountGroup "updated" event.
     *
     * @param AccountGroup $accountGroup
     * @return void
     */
    public function updated(AccountGroup $accountGroup)
    {
        with(new ActivityLogService())->store(
            'AccountGroup updated',
            'updated',
            $accountGroup->id,
            'accountGroup',
            'AccountGroup '.$accountGroup->name.' updated',
            'AccountGroup');
    }

    /**
     * Handle the AccountGroup "deleted" event.
     *
     * @param AccountGroup $accountGroup
     * @return void
     */
    public function deleted(AccountGroup $accountGroup)
    {
        with(new ActivityLogService())->store(
            'AccountGroup deleted',
            'deleted',
            $accountGroup->id,
            'accountGroup',
            'AccountGroup '.$accountGroup->name.' deleted',
            'AccountGroup');
    }

    /**
     * Handle the AccountGroup "restored" event.
     *
     * @param AccountGroup $accountGroup
     * @return void
     */
    public function restored(AccountGroup $accountGroup)
    {
        //
    }

    /**
     * Handle the AccountGroup "force deleted" event.
     *
     * @param AccountGroup $accountGroup
     * @return void
     */
    public function forceDeleted(AccountGroup $accountGroup)
    {
        //
    }
}
