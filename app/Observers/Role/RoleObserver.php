<?php

namespace App\Observers\Role;

use App\Models\Role;
use App\Services\ActivityLogService;

class RoleObserver
{
    /**
     * Handle the role "created" event.
     *
     * @param Role $role
     * @return void
     */
    public function created(Role $role)
    {
        with(new ActivityLogService())->store(
            'Role created',
            'created',
            $role->id,
            'role',
            'Role '.$role->name.' created',
            'Role');
    }

    /**
     * Handle the role "updated" event.
     *
     * @param Role $role
     * @return void
     */
    public function updated(Role $role)
    {
        with(new ActivityLogService())->store(
            'Role updated',
            'updated',
            $role->id,
            'role',
            'Role '.$role->name.' updated',
            'Role');
    }

    /**
     * Handle the role "deleted" event.
     *
     * @param Role $role
     * @return void
     */
    public function deleted(Role $role)
    {
        with(new ActivityLogService())->store(
            'Role deleted',
            'deleted',
            $role->id,
            'role',
            'Role '.$role->name.' deleted',
            'Role');
    }

    /**
     * Handle the role "restored" event.
     *
     * @param Role $role
     * @return void
     */
    public function restored(Role $role)
    {
        //
    }

    /**
     * Handle the role "force deleted" event.
     *
     * @param Role $role
     * @return void
     */
    public function forceDeleted(Role $role)
    {
        //
    }
}
