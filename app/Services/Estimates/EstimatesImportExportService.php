<?php

namespace App\Services\Estimates;

use App\Models\Contact\Contact;
use App\Models\ImportExportLog;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;
use App\Models\Estimates\Estimates;
use App\Models\Country;
use App\Models\User;
use App\Models\DeliveryMethod;
use Illuminate\Support\Facades\DB;


class EstimatesImportExportService
{
    use CSVTraits;

    private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Export sales order
     *
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {
        $importLog = ImportExportLog::createLog('export', 'estimate', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $estimates = Estimates::where('organization_id', request()->_current_user->current_organization_id);
        //$startingDate = convertTimeToUtcZone($startingDate, request()->_current_organization->time_zone);
        //$endingDate = convertTimeToUtcZone($endingDate, request()->_current_organization->time_zone);

        if ($filter == 'custom') {
            $estimates = $estimates->whereBetween('estimate_date', [$startingDate, $endingDate]);
        }

        $estimates = $estimates->with([
            'contact' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'estimatesDetails',
            'salesPerson',
            'deliveryMethod'
        ])->get();

        if ($estimates->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no estimates to export.']);
            abort(422, 'There are no estimates to export.');
        }
        $exportable = $this->getExportAbleEstimates($estimates);
        $this->activityLogService->store('Export Estimate', 'downloaded', request()->_current_user->id,'estimates', 'Export Estimate', 'Estimate');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($exportable)]);
        return $this->arrayToCSV($exportable);
    }

    /**
     * Export sales order current view
     *
     * @param string $ids
     * @return string
     */
    public function exportCurrentView($ids)
    {
        // return 'hello';
        $importLog = ImportExportLog::createLog('export', 'estimate', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $estimates = Estimates::where('organization_id', request()->_current_user->current_organization_id)->whereIn('id',$ids)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'contact_type_id']);
                },
                'estimatesDetails',
                'salesPerson',
                'deliveryMethod'
            ])->get();
        if ($estimates->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no estimates to export.']);
            abort(422, 'There are no estimates to export.');
        }

        $exportable = $this->getExportAbleEstimates($estimates);
        $this->activityLogService->store('Export Estimates', 'downloaded', request()->_current_user->id,'estimates', 'Export Estimates', 'Estimates');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($exportable)]);
        return $this->arrayToCSV($exportable);
    }

    public function getExportAbleEstimates($estimates){
        $exportable = [];
        foreach ($estimates as $estimate) {
            foreach ($estimate['estimatesDetails'] as $estimatesDetails) {
                $data['Created At'] = $estimate['created_at'];
                $data['Last Updated at'] = $estimate['updated_at'];
                $data['Estimate No.'] = $estimate['estimate_no'];
                $data['Status'] = $estimate['status'];
                $data['Sales Person'] = !empty($estimate['sales_person_id']) ? $this->getSalesPerson($estimate['sales_person_id']) : '';
                $data['Delivery Method'] = !empty($estimate['delivery_method_id']) ? $this->getDeliveryMethod($estimate['delivery_method_id']) : '';
                $data['Customer Name'] = $estimate['contact']['display_name'];
                $data['Billing Country'] = (!empty($estimate['billing_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['billing_address'])->country_name : '';
                $data['Billing State'] = (!empty($estimate['billing_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['billing_address'])->state : '';
                $data['Billing City'] = (!empty($estimate['billing_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['billing_address'])->city : '';
                $data['Billing Zip Code'] = (!empty($estimate['billing_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['billing_address'])->zip_code : '';
                $data['Billing Phone'] = (!empty($estimate['billing_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['billing_address'])->phone : '';
                $data['Billing Fax'] = (!empty($estimate['billing_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['billing_address'])->fax : '';
                $data['Shipping Country'] = (!empty($estimate['shipping_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['shipping_address'])->country_name : '';
                $data['Shipping State'] = (!empty($estimate['shipping_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['shipping_address'])->state : '';
                $data['Shipping City'] = (!empty($estimate['shipping_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['shipping_address'])->city : '';
                $data['Shipping Zip Code'] = (!empty($estimate['shipping_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['shipping_address'])->zip_code : '';
                $data['Shipping Phone'] = (!empty($estimate['shipping_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['shipping_address'])->phone : '';
                $data['Shipping Fax'] = (!empty($estimate['shipping_address']) && $estimate['billing_address']!== 'null') ? json_decode($estimate['shipping_address'])->fax : '';
                $data['Warehouse Name'] = $estimate['warehouse']['name'];
                //item level
                $data['Item Name'] = $estimatesDetails['item_name'];
                $data['Item unit'] = $estimatesDetails['item']['unit'];
                $data['Order Quantity'] = $estimatesDetails['quantity'];
                $data['Tax Name'] = $estimatesDetails['tax_name'];
                $data['Tax Rate'] = $estimatesDetails['tax_rate'];
                $data['Tax Amount'] = $estimatesDetails['tax_amount'];
                $data['Discount Item Level'] = !empty($estimatesDetails['discount_item_level']) ? $estimatesDetails['discount_item_level'] : '';;
                $data['Discount Item Type'] = !empty($estimatesDetails['discount_type']) ? $estimatesDetails['discount_type'] : '';;
                $data['Item Unit Price'] = !empty($estimatesDetails['rate']) ? $estimatesDetails['rate'] : '';
                $data['Item total'] = !empty($estimatesDetails['amount']) ? $estimatesDetails['amount'] : '';
                //item level
                $data['Estimate Date'] = $estimate['	estimate_date'];
                $data['Expiry Date'] = !empty($estimate['expiry_date']) ? $estimate['expiry_date'] : '';
                $data['Reference'] = !empty($estimate['reference']) ? $estimate['reference'] : '';
                $data['Discount level'] = !empty($estimate['discount_level']) ? $estimate['discount_level'] : '';
                $data['Discount Transaction Level'] = !empty($estimate['discount_transaction_level']) ? $estimate['discount_transaction_level'] : '';
                $data['Transaction Discount Type'] = !empty($estimate['discount_type']) ? $estimate['discount_type'] : '';
                $data['Shipping Charge'] = $estimate['shipping_charge'];
                $data['Adjustment'] = $estimate['adjustment'];
                $data['Customer Notes'] = str_replace(["\r\n","\n"],"<br>",$estimate['customer_note']);
                $data['Terms & Condition'] = str_replace(["\r\n","\n"],"<br>",$estimate['terms_and_condition']);
                $data['Total'] = $estimate['total'];

                $exportable[] = $data;
            }
        }
        return $exportable;
    }

    /**
     * Return CSV file headers and necessary labels
     *
     * @param string $csvFile
     * @return array
     */
    public function importHeader($csvFile)
    {
        $labelFields = [
            ['label' => 'Item Type', 'required' => true],
            ['label' => 'Item Name', 'required' => true],
            ['label' => 'SKU', 'required' => true],
            ['label' => 'Unit', 'required' => true],
            ['label' => 'UPC', 'required' => false],
            ['label' => 'EAN', 'required' => false],
            ['label' => 'MPN', 'required' => false],
            ['label' => 'ISBN', 'required' => false],
            ['label' => 'Manufacturer', 'required' => false],
            ['label' => 'Selling Price', 'required' => true],
            ['label' => 'Sales Account', 'required' => true],
            ['label' => 'Sales Description', 'required' => false],
            ['label' => 'Tax Name', 'required' => false],
            ['label' => 'Tax Rate', 'required' => false],
            ['label' => 'Purchase Price', 'required' => true],
            ['label' => 'Purchase Account', 'required' => true],
            ['label' => 'Purchase Description', 'required' => false],
            ['label' => 'Vendor', 'required' => false],
            ['label' => 'Inventory Type', 'required' => true],
            ['label' => 'Opening Stock Value', 'required' => false],
            ['label' => 'Reorder Level', 'required' => false],
            ['label' => 'Opening Stock', 'required' => false],
        ];

        return [
            'csvHeaders' => $this->csvHeaderRow($csvFile),
            'labelFields' => $labelFields
        ];
    }

    /**
     * get country Name
     *
     * @param integer $countryId
     * @return mixed
     */
    public function getCountry($countryId=9999)
    {
        return $country =Country::where('id',$countryId)->first()->country_name;
    }
    /**
     * Undocumented function
     *
     * @param integer $salesPersonID
     * @return mixed
     */
    public function getSalesPerson($salesPersonID)
    {
        return $country =User::where('id',$salesPersonID)->first()->name;
    }
    /**
     * get delivery method
     *
     * @param integer $deliveryMethodId
     * @return mixed
     */
    public function getDeliveryMethod($deliveryMethodId)
    {
        return $country =DeliveryMethod::where('id',$deliveryMethodId)->first()->name;
    }

}
