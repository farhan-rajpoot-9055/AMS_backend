<?php

namespace App\Services\PurchaseOrder;


use App\Models\PurchaseOrder\PurchaseOrder;
use App\Traits\CSVTraits;

class PurchaseOrderImportExportService
{
    use CSVTraits;

    /**
     * Exports purchase order
     *
     * @param $filter
     * @param null $startingDate
     * @param null $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {
        $purchaseOrders = PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id);

        //$startingDate = convertTimeToUtcZone($startingDate, request()->_current_organization->time_zone);
        //$endingDate = convertTimeToUtcZone($endingDate, request()->_current_organization->time_zone);

        if ($filter == 'custom') {
            $purchaseOrders = $purchaseOrders->whereBetween('order_date', [$startingDate, $endingDate]);
        }

        $purchaseOrders = $purchaseOrders->with([
            'purchaseOrderItemDetails',
            'vendor',
            'warehouse',
            'currency',

        ])->get();

        if ($purchaseOrders->isEmpty()) {
            abort(422, 'There are no purchase order to export.');
        }

        $exportable = $this->getExportedPurchaseOrders($purchaseOrders);

        return $this->arrayToCSV($exportable);
    }

    /**
     * Export selected purchase order
     *
     * @param $ids
     * @return string
     */
    public function exportSelected($ids)
    {
        $purchaseOrders = PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('id',$ids)
            ->with([
            'purchaseOrderItemDetails',
            'vendor',
            'warehouse',
            'currency',

        ])->get();

        if ($purchaseOrders->isEmpty()) {
            abort(422, 'There are no purchase orders to export.');
        }

        $exportable = $this->getExportedPurchaseOrders($purchaseOrders);

        return $this->arrayToCSV($exportable);
    }

    public function getExportedPurchaseOrders($purchaseOrders){
        $exportable = [];
        foreach ($purchaseOrders as $purchaseOrder) {
            foreach ($purchaseOrder['purchaseOrderItemDetails'] as $purchaseOrderItemDetail) {
                $data['Purchase Order Date'] = $purchaseOrder['order_date'];
                $data['Purchase Order No'] = $purchaseOrder['purchase_order_no'];
                $data['Purchase Order Status'] = $purchaseOrder['status'];
                $data['Expected Delivery Date'] = $purchaseOrder['expected_delivery_date'];
                $data['Reference'] = $purchaseOrder['reference'];
                $data['Vendor Name'] = $purchaseOrder['vendor']['display_name'];
                $data['Warehouse Name'] = $purchaseOrder['warehouse']['name'];
                $data['Currency Code'] = $purchaseOrder['currency']['currency_code'];
                $data['Item Account Name'] = $purchaseOrderItemDetail['account']['title'];
                $data['Item Name'] = $purchaseOrderItemDetail['item_name'];
                $data['Item SKU'] = $purchaseOrderItemDetail['item']['sku'];
                $data['Item Price'] = $purchaseOrderItemDetail['rate'];
                $data['Item UPC'] = $purchaseOrderItemDetail['item']['upc'];
                $data['Item MPN'] = $purchaseOrderItemDetail['item']['mpn'];
                $data['Item EAN'] = $purchaseOrderItemDetail['item']['ean'];
                $data['Item ISBN'] = $purchaseOrderItemDetail['item']['isbn'];
                $data['Item Description'] = $purchaseOrderItemDetail['item']['purchase_description'];
                $data['Item Unit'] = $purchaseOrderItemDetail['item']['unit'];
                $data['Item Tax Name'] = $purchaseOrderItemDetail['tax_name'];
                $data['Item Tax Rate'] = $purchaseOrderItemDetail['tax_rate'];
                $data['Item Tax Amount'] = $purchaseOrderItemDetail['tax_amount'];
                $data['Item Quantity Ordered'] = $purchaseOrderItemDetail['quantity'];
                $data['Item Quantity Cancelled'] = $purchaseOrderItemDetail['cancelled_quantity'];
                $data['Item Total'] = formatNumber($purchaseOrderItemDetail['rate'] * $purchaseOrderItemDetail['quantity'], 'price');
                $data['Adjustment'] = $purchaseOrder['adjustment'];
                $data['Total'] = $purchaseOrder['total'];
                $billingAddress = json_decode($purchaseOrder['billing_address'], true);
                $data['Attention'] = $billingAddress['attention'];
                $data['Street'] = $billingAddress['street'];
                $data['City'] = $billingAddress['city'];
                $data['State'] = $billingAddress['state'];
                $data['Country'] = $billingAddress['country_name'];
                $data['Zip Code'] = $billingAddress['zip_code'];
                $data['Phone'] = $billingAddress['phone'];
                $exportable[] = $data;
            }
        }
        return $exportable;
    }

}


