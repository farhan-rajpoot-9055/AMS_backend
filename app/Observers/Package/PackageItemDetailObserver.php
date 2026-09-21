<?php

namespace App\Observers\Package;

use App\Models\Package\PackageItemDetail;
use App\Services\Package\PackageService;

class PackageItemDetailObserver
{
    /**
     * Handle the package item detail "created" event.
     *
     * @param  \App\Models\Package\PackageItemDetail  $packageItemDetail
     * @return void
     */
    public function created(PackageItemDetail $packageItemDetail)
    {
        with(new PackageService())->handlePackageItemDetailCreated($packageItemDetail);
    }

    /**
     * Handle the package item detail "updating" event.
     *
     * @param  \App\Models\Package\PackageItemDetail  $packageItemDetail
     * @return void
     */
    public function updating(PackageItemDetail $packageItemDetail)
    {
        with(new PackageService())->handlePackageItemDetailUpdating($packageItemDetail);
    }

    /**
     * Handle the package item detail "updated" event.
     *
     * @param  \App\Models\Package\PackageItemDetail  $packageItemDetail
     * @return void
     */
    public function updated(PackageItemDetail $packageItemDetail)
    {
        //
    }

    /**
     * Handle the package item detail "deleted" event.
     *
     * @param  \App\Models\Package\PackageItemDetail  $packageItemDetail
     * @return void
     */
    public function deleted(PackageItemDetail $packageItemDetail)
    {
        with(new PackageService())->handlePackageItemDetailDeleted($packageItemDetail);
    }

    /**
     * Handle the package item detail "restored" event.
     *
     * @param  \App\Models\Package\PackageItemDetail  $packageItemDetail
     * @return void
     */
    public function restored(PackageItemDetail $packageItemDetail)
    {
        //
    }

    /**
     * Handle the package item detail "force deleted" event.
     *
     * @param  \App\Models\Package\PackageItemDetail  $packageItemDetail
     * @return void
     */
    public function forceDeleted(PackageItemDetail $packageItemDetail)
    {
        //
    }
}
