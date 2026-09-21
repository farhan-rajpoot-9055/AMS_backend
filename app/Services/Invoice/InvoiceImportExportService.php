<?php

namespace App\Services\Invoice;

use App\Models\ImportExportLog;
use App\Models\Invoice\Invoice;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;


class InvoiceImportExportService
{
    use CSVTraits;

     private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Export invoice
     *
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {$orgId = request()->_current_user->current_organization_id;
        $importLog = ImportExportLog::createLog('export', 'invoices', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $invoices = Invoice::where('organization_id', $orgId);
        if ($filter == 'custom') {
            $invoices = $invoices->whereBetween('invoice_date', [$startingDate, $endingDate]);
        }
        $totalInvoices = (clone $invoices)->count();
        if ($totalInvoices == 0) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no invoices to export.']);
            abort(422, 'There are no invoices to export.');
        }
        $exportable = [];
        $invoices->with([
            'customer' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'invoiceDetails',
        ])->chunkById(config('constants.CSV_CHUNK_RECORDS_LIMIT'), function($invoices) use(&$exportable){
            $exportable = array_merge($exportable,$this->getExportAbleInvoices($invoices));
        });
        $this->activityLogService->store('Export Invoices', 'downloaded', $orgId,'invoice', 'Export Invoices', 'Invoice');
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
        $importLog = ImportExportLog::createLog('export', 'invoices', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $invoices = Invoice::where('organization_id', request()->_current_user->current_organization_id)->whereIn('id',$ids)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'contact_type_id']);
                },
                'invoiceDetails',
            ])->get();

        if ($invoices->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no invoices to export.']);
            abort(422, 'There are no invoices to export.');
        }

        $items = $this->getExportAbleInvoices($invoices);
        $this->activityLogService->store('Export Invoices', 'downloaded', request()->_current_user->id,'invoice', 'Export Invoices', 'Invoice');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($items)]);
        return $this->arrayToCSV($items);
    }

    public function getExportAbleInvoices($invoices){
        $exportable = [];
        foreach ($invoices as $invoice) {
            foreach ($invoice['invoiceDetails'] as $invoiceDetail) {
                $data['Created At'] = $invoice['created_at'];
                $data['Last Updated at'] = $invoice['updated_at'];
                $data['Invoice No.'] = $invoice['invoice_no'];
                $data['Order No.'] = !empty($invoice['order_no']) ? $invoice['order_no'] : '';
                $data['Status'] = $invoice['status'];
                $data['Customer Name'] = (!empty($invoice['customer']['display_name'])) ? $invoice['customer']['display_name'] : '' ;
                $data['Billing Country'] = (!empty($invoice['billing_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['billing_address'])->country_name : '';
                $data['Billing State'] = (!empty($invoice['billing_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['billing_address'])->state : '';
                $data['Billing City'] = (!empty($invoice['billing_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['billing_address'])->city : '';
                $data['Billing Zip Code'] = (!empty($invoice['billing_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['billing_address'])->zip_code : '';
                $data['Billing Phone'] = (!empty($invoice['billing_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['billing_address'])->phone : '';
                $data['Billing Fax'] = (!empty($invoice['billing_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['billing_address'])->fax : '';
                $data['Shipping Country'] = (!empty($invoice['shipping_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['shipping_address'])->country_name : '';
                $data['Shipping State'] = (!empty($invoice['shipping_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['shipping_address'])->state : '';
                $data['Shipping City'] = (!empty($invoice['shipping_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['shipping_address'])->city : '';
                $data['Shipping Zip Code'] = (!empty($invoice['shipping_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['shipping_address'])->zip_code : '';
                $data['Shipping Phone'] = (!empty($invoice['shipping_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['shipping_address'])->phone : '';
                $data['Shipping Fax'] = (!empty($invoice['shipping_address']) && $invoice['billing_address']!== 'null') ? json_decode($invoice['shipping_address'])->fax : '';
                $data['Warehouse Name'] = $this->getWareHouseName($invoiceDetail['item'], $invoiceDetail['warehouse_id']);
                //item level
                $data['Item Name'] = $invoiceDetail['item_name'];
                $data['Item unit'] = $invoiceDetail['item']['unit'];
                $data['Order Quantity'] = $invoiceDetail['quantity'];
                $data['Tax Name'] = $invoiceDetail['tax_name'];
                $data['Tax Rate'] = $invoiceDetail['tax_rate'];
                $data['Tax Amount'] = $invoiceDetail['tax_amount'];
                $data['Discount Item Level'] = !empty($invoiceDetail['discount_item_level']) ? $invoiceDetail['discount_item_level'] : '';
                $data['Discount Item Type'] = !empty($invoiceDetail['discount_type']) ? $invoiceDetail['discount_type'] : '';
                $data['Item Unit Price'] = !empty($invoiceDetail['rate']) ? $invoiceDetail['rate'] : '';
                $data['Item total'] = !empty($salesDetail['amount']) ? $salesDetail['amount'] : '';
                //item level
                $data['Invoice Term'] = $invoice['invoice_term_name'];
                $data['Invoice Term Value'] = $invoice['invoice_term_value'];
                $data['Discount level'] = !empty($invoice['discount_level']) ? $invoice['discount_level'] : '';
                $data['Discount Transaction Level'] = !empty($invoice['discount_transaction_level']) ? $invoice['discount_transaction_level'] : '';
                $data['Transaction Discount Type'] = !empty($invoice['discount_type']) ? $invoice['discount_type'] : '';
                $data['Shipping Charge'] = $invoice['shipping_charge'];
                $data['Adjustment'] = $invoice['adjustment'];
                $data['Total'] = $invoice['total'];
                $data['Notes'] = str_replace(["\r\n","\n"],"<br>", $invoice['note']);
                $data['Terms & Condition'] = str_replace(["\r\n","\n"],"<br>", $invoice['terms_and_condition']);

                $exportable[] = $data;
            }
        }
        return $exportable;
    }

    public function getWareHouseName($item, $warehouse_id){
        $name = '';
        foreach($item['stocks'] as $stock){
            if($stock['warehouse_id'] == $warehouse_id){
                $name = $stock['warehouse']['name'];
                break;
            }
        }
        return $name;
    }
}
