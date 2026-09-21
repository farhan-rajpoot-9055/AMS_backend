<?php

namespace App\Observers\Organization;

use App\Models\Organization\Organization;
use App\Services\ActivityLogService;

class OrganizationObserver
{
    /**
     * Handle the Organization "created" event.
     *
     * @param Organization $organization
     * @return void
     */
    public function created(Organization $organization)
    {
        with(new ActivityLogService())->store(
            'Organization created',
            'created',
            $organization->id,
            'organization',
            'Organization '.$organization->name.' created',
            'Organization');
    }

    /**
     * Handle the Organization "updated" event.
     *
     * @param Organization $organization
     * @return void
     */
    public function updated(Organization $organization)
    {
        with(new ActivityLogService())->store(
            'Organization updated',
            'updated',
            $organization->id,
            'organization',
            'Organization '.$organization->name.' updated',
            'Organization');
    }

    /**
     * Handle the Organization "deleted" event.
     *
     * @param Organization $organization
     * @return void
     */
    public function deleted(Organization $organization)
    {
        with(new ActivityLogService())->store(
            'Organization deleted',
            'deleted',
            $organization->id,
            'organization',
            'Organization '.$organization->name.' deleted',
            'Organization');
    }

    /**
     * Handle the Organization "restored" event.
     *
     * @param Organization $organization
     * @return void
     */
    public function restored(Organization $organization)
    {
        //
    }

    /**
     * Handle the Organization "force deleted" event.
     *
     * @param Organization $organization
     * @return void
     */
    public function forceDeleted(Organization $organization)
    {
        //
    }
}
