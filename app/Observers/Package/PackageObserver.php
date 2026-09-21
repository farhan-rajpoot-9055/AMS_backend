<?php

namespace App\Observers\Package;

use App\Models\Package\Package;
use App\Services\Package\PackageService;

class PackageObserver
{
    /**
     * Handle the package "created" event.
     *
     * @param  \App\Models\Package\Package  $package
     * @return void
     */
    public function created(Package $package)
    {
        with(new PackageService())->logActivity(
            $package,
            'created',
            'Package ' . $package->package_no . ' Created'
        );
    }

    /**
     * Handle the package "updated" event.
     *
     * @param  \App\Models\Package\Package  $package
     * @return void
     */
    public function updated(Package $package)
    {
        with(new PackageService())->logActivity(
            $package,
            'updated',
            'Package ' . $package->package_no . ' Updated'
        );
    }

    /**
     * Handle the package "deleted" event.
     *
     * @param  \App\Models\Package\Package  $package
     * @return void
     */
    public function deleted(Package $package)
    {
        //
    }

    /**
     * Handle the package "restored" event.
     *
     * @param  \App\Models\Package\Package  $package
     * @return void
     */
    public function restored(Package $package)
    {
        //
    }

    /**
     * Handle the package "force deleted" event.
     *
     * @param  \App\Models\Package\Package  $package
     * @return void
     */
    public function forceDeleted(Package $package)
    {
        //
    }
}
