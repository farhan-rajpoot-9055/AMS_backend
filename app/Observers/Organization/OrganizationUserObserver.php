<?php

namespace App\Observers\Organization;

use App\Models\Organization\OrganizationUser;
use App\Services\ActivityLogService;

class OrganizationUserObserver
{
    /**
     * Handle the OrganizationUser "created" event.
     *
     * @param OrganizationUser $organizationUser
     * @return void
     */
    public function created(OrganizationUser $organizationUser)
    {
        with(new ActivityLogService())->store(
            'OrganizationUser created',
            'created',
            $organizationUser->id,
            'organizationUser',
            'OrganizationUser '.$organizationUser->id.' created',
            'OrganizationUser');
    }

    /**
     * Handle the OrganizationUser "updated" event.
     *
     * @param OrganizationUser $organizationUser
     * @return void
     */
    public function updated(OrganizationUser $organizationUser)
    {
        with(new ActivityLogService())->store(
            'OrganizationUser updated',
            'updated',
            $organizationUser->id,
            'organizationUser',
            'OrganizationUser '.$organizationUser->id.' updated',
            'OrganizationUser');
    }

    /**
     * Handle the OrganizationUser "deleted" event.
     *
     * @param OrganizationUser $organizationUser
     * @return void
     */
    public function deleted(OrganizationUser $organizationUser)
    {
        with(new ActivityLogService())->store(
            'OrganizationUser deleted',
            'deleted',
            $organizationUser->id,
            'organizationUser',
            'OrganizationUser '.$organizationUser->id.' deleted',
            'OrganizationUser');
    }

    /**
     * Handle the OrganizationUser "restored" event.
     *
     * @param OrganizationUser $organizationUser
     * @return void
     */
    public function restored(OrganizationUser $organizationUser)
    {
        //
    }

    /**
     * Handle the OrganizationUser "force deleted" event.
     *
     * @param OrganizationUser $organizationUser
     * @return void
     */
    public function forceDeleted(OrganizationUser $organizationUser)
    {
        //
    }
}
