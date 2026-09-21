<?php

namespace App\Observers\User;

use App\Models\User;
use App\Services\ActivityLogService;

class UserObserver
{
    /**
     * Handle the user "created" event.
     *
     * @param User $user
     * @return void
     */
    public function created(User $user)
    {
        with(new ActivityLogService())->store(
            'User created',
            'created',
            $user->id,
            'user',
            'User '.$user->name.' created',
            'User');
    }

    /**
     * Handle the user "updated" event.
     *
     * @param User $user
     * @return void
     */
    public function updated(User $user)
    {
        with(new ActivityLogService())->store(
            'User updated',
            'updated',
            $user->id,
            'user',
            'User '.$user->name.' updated',
            'User');
    }

    /**
     * Handle the user "deleted" event.
     *
     * @param User $user
     * @return void
     */
    public function deleted(User $user)
    {
        with(new ActivityLogService())->store(
            'User deleted',
            'deleted',
            $user->id,
            'user',
            'User '.$user->name.' deleted',
            'User');
    }

    /**
     * Handle the user "restored" event.
     *
     * @param User $user
     * @return void
     */
    public function restored(User $user)
    {
        //
    }

    /**
     * Handle the user "force deleted" event.
     *
     * @param User $user
     * @return void
     */
    public function forceDeleted(User $user)
    {
        //
    }
}
