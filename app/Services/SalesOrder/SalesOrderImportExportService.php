<?php

namespace App\Services\SalesOrder;

// use App\Models\Account\Account;
// use App\Models\Contact\Contact;
// use App\Models\Item\Item;
// use App\Models\Organization\Organization;
// use App\Models\Tax;
// use App\Rules\Item\CheckPurchaseAccountTitle;
// use App\Rules\Item\CheckSalesAccountTitle;
// use App\Rules\Item\ChecksForGoodsItemType;
// use App\Services\V1\ImportHelper;
// use App\Services\V1\Tax\TaxService;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Country;
use App\Models\User;
use App\Models\DeliveryMethod;

// use Illuminate\Support\Facades\Validator;
// use Illuminate\Validation\Rule;

class SalesOrderImportExportService
{
    use CSVTraits;

    // private $importHelper;
    // private $taxService;
    // private $salesOrderservice;
     private $activityLogService;

    public function __construct()
    {
        // $this->importHelper = new ImportHelper();
        // $this->taxService = new TaxService();
        // $this->itemService = new ItemService();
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
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id);
        //$startingDate = convertTimeToUtcZone($startingDate, request()->_current_organization->time_zone);
        //$endingDate = convertTimeToUtcZone($endingDate, request()->_current_organization->time_zone);
       
        if ($filter == 'custom') {
            $salesOrders = $salesOrders->whereBetween('order_date', [$startingDate, $endingDate]);
        }

        $salesOrders = $salesOrders->with([
            'contact' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'salesOrderDetails',
            'salesPerson',
            'deliveryMethod'
        ])->get();

        if ($salesOrders->isEmpty()) {
            abort(422, 'There are no sale orders to export.');
        }

        $exportable = [];
        foreach ($salesOrders as $salesOrder) {
            foreach ($salesOrder['salesOrderDetails'] as $salesDetail) {

                $data['Created At'] = $salesOrder['created_at'];
                $data['Last Updated at'] = $salesOrder['updated_at'];
                $data['Sales Order No.'] = $salesOrder['sales_order_no'];
                $data['Status'] = $salesOrder['status'];
                $data['Sales Person'] = !empty($salesOrder['sales_person_id']) ? $this->getSalesPerson($salesOrder['sales_person_id']) : '';
                $data['Delivery Method'] = !empty($salesOrder['delivery_method_id']) ? $this->getDeliveryMethod($salesOrder['delivery_method_id']) : '';
                $data['Customer Name'] = $salesOrder['contact']['display_name'];
                $data['Billing Country'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->country_name : '';
                // $data['Billing Country'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? $this->getCountry(json_decode($salesOrder['billing_address'])->country_id) : '';
                $data['Billing State'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->state : '';
                $data['Billing City'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->city : '';
                $data['Billing Zip Code'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->zip_code : '';
                $data['Billing Phone'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->phone : '';
                $data['Billing Fax'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->fax : '';
                $data['Shipping Country'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->country_name : '';
                // $data['Shipping Country'] = !empty($salesOrder['shipping_address']) ? $this->getCountry(json_decode($salesOrder['shipping_address'])->country_id) : '';
                $data['Shipping State'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->state : '';
                $data['Shipping City'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->city : '';
                $data['Shipping Zip Code'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->zip_code : '';
                $data['Shipping Phone'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->phone : '';
                $data['Shipping Fax'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->fax : '';
                $data['Warehouse Name'] = $salesOrder['warehouse']['name'];
                //item level
                $data['Item Name'] = $salesDetail['item_name'];
                $data['Item unit'] = $salesDetail['items']['unit'];
                $data['Order Quantity'] = $salesDetail['quantity'];
                $data['Invoiced'] = $salesDetail['invoiced'];
                $data['Packed'] = $salesDetail['packed'];
                $data['Shipped'] = $salesDetail['shipped'];
                $data['Delivered'] = $salesDetail['delivered'];
                $data['Dropshipped'] = $salesDetail['dropshipped'];
                $data['Backordered'] = $salesDetail['backordered'];
                $data['Tax Name'] = $salesDetail['tax_name'];
                $data['Tax Rate'] = $salesDetail['tax_rate'];
                $data['Tax Amount'] = $salesDetail['tax_amount'];
                $data['Discount Item Level'] = !empty($salesDetail['discount_item_level']) ? $salesDetail['discount_item_level'] : '';;
                $data['Discount Item Type'] = !empty($salesDetail['discount_type']) ? $salesDetail['discount_type'] : '';;
                $data['Item Unit Price'] = !empty($salesDetail['rate']) ? $salesDetail['rate'] : '';
                $data['Item total'] = !empty($salesDetail['amount']) ? $salesDetail['amount'] : '';
                //item level
                $data['Order Date'] = $salesOrder['order_date'];
                $data['Expected Shipment Date'] = !empty($salesOrder['expected_shipment_date']) ? $salesOrder['expected_shipment_date'] : '';
                $data['Reference'] = !empty($salesOrder['reference']) ? $salesOrder['reference'] : '';
                $data['Discount level'] = !empty($salesOrder['discount_level']) ? $salesOrder['discount_level'] : '';
                $data['Discount Transaction Level'] = !empty($salesOrder['discount_transaction_level']) ? $salesOrder['discount_transaction_level'] : '';
                $data['Transaction Discount Type'] = !empty($salesOrder['discount_type']) ? $salesOrder['discount_type'] : '';
                $data['Shipping Charge'] = $salesOrder['shipping_charge'];
                $data['Adjustment'] = $salesOrder['adjustment'];
                $data['Customer Notes'] = $salesOrder['customer_note'];
                $data['Terms & Condition'] = $salesOrder['terms_and_condition'];
                $data['Total'] = $salesOrder['total'];
    
                $exportable[] = $data;
            }
        }
        $this->activityLogService->store('Export Sale Orders', 'downloaded', request()->_current_user->id,'sale_order', 'Export Sale Orders', 'SaleOrder');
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
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)->whereIn('id',$ids)
            ->with([
            'contact' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'salesOrderDetails',
            'salesPerson',
            'deliveryMethod'
        ])->get();

        if ($salesOrders->isEmpty()) {
            abort(422, 'There are no sale orders to export.');
        }

        $exportable = [];
        foreach ($salesOrders as $salesOrder) {
            foreach ($salesOrder['salesOrderDetails'] as $salesDetail) {

                $data['Created At'] = $salesOrder['created_at'];
                $data['Last Updated at'] = $salesOrder['updated_at'];
                $data['Sales Order No.'] = $salesOrder['sales_order_no'];
                $data['Status'] = $salesOrder['status'];
                $data['Sales Person'] = !empty($salesOrder['sales_person_id']) ? $this->getSalesPerson($salesOrder['sales_person_id']) : '';
                $data['Delivery Method'] = !empty($salesOrder['delivery_method_id']) ? $this->getDeliveryMethod($salesOrder['delivery_method_id']) : '';
                $data['Customer Name'] = $salesOrder['contact']['display_name'];
                $data['Billing Country'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->country_name : '';
                // $data['Billing Country'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? $this->getCountry(json_decode($salesOrder['billing_address'])->country_id) : '';
                $data['Billing State'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->state : '';
                $data['Billing City'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->city : '';
                $data['Billing Zip Code'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->zip_code : '';
                $data['Billing Phone'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->phone : '';
                $data['Billing Fax'] = (!empty($salesOrder['billing_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['billing_address'])->fax : '';
                $data['Shipping Country'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->country_name : '';
                // $data['Shipping Country'] = !empty($salesOrder['shipping_address']) ? $this->getCountry(json_decode($salesOrder['shipping_address'])->country_id) : '';
                $data['Shipping State'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->state : '';
                $data['Shipping City'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->city : '';
                $data['Shipping Zip Code'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->zip_code : '';
                $data['Shipping Phone'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->phone : '';
                $data['Shipping Fax'] = (!empty($salesOrder['shipping_address']) && $salesOrder['billing_address']!== 'null') ? json_decode($salesOrder['shipping_address'])->fax : '';
                $data['Warehouse Name'] = $salesOrder['warehouse']['name'];
                //item level
                $data['Item Name'] = $salesDetail['item_name'];
                $data['Item unit'] = $salesDetail['items']['unit'];
                $data['Order Quantity'] = $salesDetail['quantity'];
                $data['Invoiced'] = $salesDetail['invoiced'];
                $data['Packed'] = $salesDetail['packed'];
                $data['Shipped'] = $salesDetail['shipped'];
                $data['Delivered'] = $salesDetail['delivered'];
                $data['Dropshipped'] = $salesDetail['dropshipped'];
                $data['Backordered'] = $salesDetail['backordered'];
                $data['Tax Name'] = $salesDetail['tax_name'];
                $data['Tax Rate'] = $salesDetail['tax_rate'];
                $data['Tax Amount'] = $salesDetail['tax_amount'];
                $data['Discount Item Level'] = !empty($salesDetail['discount_item_level']) ? $salesDetail['discount_item_level'] : '';;
                $data['Discount Item Type'] = !empty($salesDetail['discount_type']) ? $salesDetail['discount_type'] : '';;
                $data['Item Unit Price'] = !empty($salesDetail['rate']) ? $salesDetail['rate'] : '';
                $data['Item total'] = !empty($salesDetail['amount']) ? $salesDetail['amount'] : '';
                //item level
                $data['Order Date'] = $salesOrder['order_date'];
                $data['Expected Shipment Date'] = !empty($salesOrder['expected_shipment_date']) ? $salesOrder['expected_shipment_date'] : '';
                $data['Reference'] = !empty($salesOrder['reference']) ? $salesOrder['reference'] : '';
                $data['Discount level'] = !empty($salesOrder['discount_level']) ? $salesOrder['discount_level'] : '';
                $data['Discount Transaction Level'] = !empty($salesOrder['discount_transaction_level']) ? $salesOrder['discount_transaction_level'] : '';
                $data['Transaction Discount Type'] = !empty($salesOrder['discount_type']) ? $salesOrder['discount_type'] : '';
                $data['Shipping Charge'] = $salesOrder['shipping_charge'];
                $data['Adjustment'] = $salesOrder['adjustment'];
                $data['Customer Notes'] = $salesOrder['customer_note'];
                $data['Terms & Condition'] = $salesOrder['terms_and_condition'];
                $data['Total'] = $salesOrder['total'];

                $exportable[] = $data;
            }
        }
        $this->activityLogService->store('Export Sale Orders', 'downloaded', request()->_current_user->id,'sale_order', 'Export Sale Orders', 'SaleOrder');
        return $this->arrayToCSV($exportable);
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
