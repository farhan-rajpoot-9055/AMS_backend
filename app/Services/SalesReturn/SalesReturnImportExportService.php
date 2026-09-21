<?php

namespace App\Services\SalesReturn;

use App\Models\ImportExportLog;
use App\Models\SalesReturn\SaleReturn;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;


class SalesReturnImportExportService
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
    {
        $organization_id = request()->_current_user->current_organization_id;
        $importLog = ImportExportLog::createLog('export', 'sales_return', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $saleReturns = SaleReturn::where('organization_id', $organization_id);
        $all_returns = [];
        if ($filter == 'custom') {
            $saleReturns = $saleReturns->whereBetween('sales_return_date', [$startingDate, $endingDate]);
        }
        $saleReturnsCount = (clone $saleReturns)->count();
        if ($saleReturnsCount == 0) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no sales returns to export.']);
            abort(422, 'There are no sales returns to export.');
        }
        $saleReturns->with([
            'salesReturnDetails',
            'customer' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'salesOrder' => function ($query) {
                $query->select(['id', 'sales_order_no']);
            }
        ])->chunkById(config('constants.CSV_CHUNK_RECORDS_LIMIT'), function($saleReturns) use(&$all_returns){
            $all_returns = array_merge($all_returns,$this->getExportAbleReturns($saleReturns));
        });
        $this->activityLogService->store('Export Sales Return', 'downloaded', request()->_current_user->id,'sales_return', 'Export Sales Return', 'SaleReturn');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($all_returns)]);
        return $this->arrayToCSV($all_returns);
    }

    /**
     * Export sales order current view
     *
     * @param string $ids
     * @return string
     */
    public function exportCurrentView($ids)
    {
        $organization_id = request()->_current_user->current_organization_id;
        $importLog = ImportExportLog::createLog('export', 'sales_return', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $saleReturns = SaleReturn::where('organization_id', $organization_id)->whereIn('id',$ids)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'contact_type_id']);
                },
                'salesOrder' => function ($query) {
                    $query->select(['id', 'sales_order_no']);
                },
                'salesReturnDetails',
            ])->get();

        if ($saleReturns->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no sales returns to export.']);
            abort(422, 'There are no sales returns to export.');
        }

        $items = $this->getExportAbleReturns($saleReturns);
        $this->activityLogService->store('Export Sales Return', 'downloaded', request()->_current_user->id,'sales_return', 'Export Sales Return', 'SaleReturn');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($items)]);
        return $this->arrayToCSV($items);
    }

    public function getExportAbleReturns($saleReturns){
        $exportable = [];
        foreach ($saleReturns as $return) {
            foreach ($return['salesReturnDetails'] as $returnDetail) {
                $status = $return['sales_return_status'];
                if($status == 'receiving'){
                    $status = 'partially received';
                }elseif($status == 'closed'){
                    $status = 'received';
                }
                $data['Created At'] = $return['sales_return_date'];
                $data['Last Updated at'] = $return['updated_at'];
                $data['Sales Return No.'] = $return['sales_return_no'];
                $data['Sales Order No.'] = $return['salesOrder']['sales_order_no'];
                $data['Status'] = $status;
                $data['Customer Name'] = $return['customer']['display_name'];
                $data['Warehouse Name'] = $this->getWareHouseName($returnDetail['items'], $returnDetail['warehouse_id']);;
                //item level
                $data['Item Name'] = $returnDetail['items']['name'];
                $data['Item unit'] = $returnDetail['items']['unit'];
                $data['Return Quantity'] = $returnDetail['quantity'];
                $data['Add Back to Stock'] = ($return['add_back_stock'] == 0) ? 'No' : 'Yes';
                $data['Return Reason'] = ($return['return_reason'] !== 'Other') ? $return['return_reason'] : str_replace("\n","<br>",$return['return_reason_description']);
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
        if($name == ''){
            $wareHouse = Warehouse::where('id', $warehouse_id)->first();
            return $wareHouse->name;
        }
        return $name;
    }
}
