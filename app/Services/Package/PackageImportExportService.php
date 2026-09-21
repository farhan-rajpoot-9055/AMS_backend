<?php

namespace App\Services\Package;

use App\Models\Package\Package;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;

class PackageImportExportService
{
    use CSVTraits;

     private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Export packages
     *
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {
        // return 'hello';
        $packages = Package::where('organization_id', request()->_current_user->current_organization_id);

        //$startingDate = convertTimeToUtcZone($startingDate, request()->_current_organization->time_zone);
        //$endingDate = convertTimeToUtcZone($endingDate, request()->_current_organization->time_zone);

        if ($filter == 'custom') {
            $packages = $packages->whereBetween('package_date', [$startingDate, $endingDate]);
        }

        $packages = $packages->with([
            'customer' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'salesorder' => function ($query) {
                $query->select(['id', 'sales_order_no']);
            },
            'packageDetails'
        ])->get();

        if ($packages->isEmpty()) {
            abort(422, 'There are no packages to export.');
        }

        $items = $this->getExportableItems($packages);
        $this->activityLogService->store('Export Packages', 'downloaded', request()->_current_user->id,'package', 'Export Packages', 'Package');
        return $this->arrayToCSV($items);
    }

    /**
     * Export packages current view
     *
     * @param string $ids
     * @return string
     */
    public function exportCurrentView($ids)
    {
        $packages = Package::where('organization_id', request()->_current_user->current_organization_id)->whereIn('id',$ids)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'contact_type_id']);
                },
                'salesorder' => function ($query) {
                    $query->select(['id', 'sales_order_no']);
                },
                'packageDetails'
            ])->get();

        if ($packages->isEmpty()) {
            abort(422, 'There are no packages to export.');
        }

        $items = $this->getExportableItems($packages);
        $this->activityLogService->store('Export Packages', 'downloaded', request()->_current_user->id,'package', 'Export Packages', 'Package');
        return $this->arrayToCSV($items);
    }

    public function getExportableItems($packages){
        $exportable = [];
        foreach ($packages as $package) {
            foreach ($package['packageDetails'] as $pkgDetail) {

                $data['Created At'] = $package['package_date'];
                $data['Last Updated at'] = $package['updated_at'];
                $data['Package No.'] = $package['package_no'];
                $data['Order No.'] = $package['salesorder']['sales_order_no'];
                $data['Status'] = $package['status'];
                $data['Customer Name'] = $package['customer']['display_name'];
                //item level
                $data['Item Name'] = $pkgDetail['item_name'];
                $data['Item unit'] = $pkgDetail['item']['unit'];
                $data['Packed Quantity'] = $pkgDetail['quantity'];
                $exportable[] = $data;
            }
        }
        return $exportable;
    }
}
