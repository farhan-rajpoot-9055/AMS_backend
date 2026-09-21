<?php

namespace App\Services\Bill;

use App\Models\Bill\Bill;
use App\Models\ImportExportLog;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;

class BillImportExportService
{
    use CSVTraits;

     private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Export bills
     *
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {
        $exportable = [];
        $importLog = ImportExportLog::createLog('export', 'bills', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $bills = Bill::where('organization_id', request()->_current_user->current_organization_id);
        if ($filter == 'custom') {
            $bills = $bills->whereBetween('bill_date', [$startingDate, $endingDate]);
        }

        $countBills = (clone $bills)->count();
        if ($countBills == 0) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no bills to export.']);
            abort(422, 'There are no bills to export.');
        }
        $bills->with([
            'billItemDetails',
            'billItemDetails.item' => function ($query) {
                $query->select(['id', 'name', 'unit', 'sku', 'images', 'type','inventory_type']);
                $query->setEagerLoads(['stocks' => function ($query) {
                    $query->setEagerLoads(['warehouse' => function ($query) {
                        $query->setEagerLoads([]);
                    }]);
                }]);
            }, 'billItemDetails.tax' => function ($query) {
                $query->select(['id', 'name', 'rate', 'authority']);
            },
            'vendor' => function ($query) {
                $query->select(['id', 'company_name', 'display_name']);
            },
            'billCreatedBy' => function ($query) {
                $query->select(['id', 'name', 'email']);
            }
        ])->chunkById(config('constants.CSV_CHUNK_RECORDS_LIMIT'), function($bills) use(&$exportable){
            $exportable = array_merge($exportable,$this->getExportAbleBills($bills));
        });
        $this->activityLogService->store('Export Bills', 'downloaded', request()->_current_user->id,'bill', 'Export Bills', 'Bill');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($exportable)]);
        return $this->arrayToCSV($exportable);
    }

    /**
     * Export bills current view
     *
     * @param string $ids
     * @return string
     */
    public function exportSelected($ids)
    {
        $importLog = ImportExportLog::createLog('export', 'bills', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $bills = Bill::where('organization_id', request()->_current_user->current_organization_id)->whereIn('id',$ids)
            ->with([
                'billItemDetails',
                'billItemDetails.item' => function ($query) {
                    $query->setEagerLoads(['stocks' => function ($query) {
                        $query->setEagerLoads(['warehouse' => function ($query) {
                            $query->setEagerLoads([]);
                        }]);
                    }]);
                }, 'billItemDetails.tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority']);
                },
                'vendor' => function ($query) {
                    $query->select(['id', 'company_name', 'display_name']);
                },
                'billCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                }
            ])->get();

        if ($bills->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no bills to export.']);
            abort(422, 'There are no bills to export.');
        }

        $items = $this->getExportAbleBills($bills);
        $this->activityLogService->store('Export Bills', 'downloaded', request()->_current_user->id,'bill', 'Export Bills', 'Bill');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($items)]);
        return $this->arrayToCSV($items);
    }

    public function getExportAbleBills($bills){
        $exportable = [];
        foreach ($bills as $bill) {
            foreach ($bill['billItemDetails'] as $billDetail) {
                //dd($billDetail['warehouse_id']);
                $data['Bill Date'] = $bill['bill_date'];
                $data['Due Date'] = $bill['due_date'];
                $data['Bill No.'] = $bill['bill_no'];
                $data['Order No.'] = !empty($bill['order_no']) ? $bill['order_no'] : '';
                $data['Status'] = $bill['status'];
                $data['Supplier Name'] = $bill['vendor']['display_name'];
                $data['Warehouse Name'] = ($billDetail['warehouse_id']) ? $this->getWareHouseName($billDetail['item'], $billDetail['warehouse_id']) : 'Untracked Item';
                //item level
                $data['Product Name'] = $billDetail['item_name'];
                $data['Product unit'] = $billDetail['item']['unit'];
                $data['Quantity'] = $billDetail['quantity'];
                $data['Tax Name'] = $billDetail['tax_name'];
                $data['Tax Rate'] = $billDetail['tax_rate'];
                //$data['Tax Amount'] = $billDetail['tax_amount'];
                $data['Rate'] = !empty($billDetail['rate']) ? $billDetail['rate'] : '';
                $data['Product total'] = !empty($billDetail['amount']) ? $billDetail['amount'] : '';
                //item level
                $data['Discount Transaction Level'] = !empty($bill['discount_transaction_level']) ? $bill['discount_transaction_level'] : '';
                $data['Transaction Discount Type'] = !empty($bill['discount_type']) ? $bill['discount_type'] : '';
                $data['Adjustment Charges'] = $bill['adjustment'];
                $data['Balance Paid'] = $bill['total'] - $bill['balance_due'] ;
                $data['Balance Due'] = $bill['balance_due'] ;
                $data['Total'] = $bill['total'];
                $data['Notes'] = str_replace(["\r\n","\n"],"<br>",  $bill['note']);
                $data['Terms & Condition'] = str_replace(["\r\n","\n"],"<br>",  $bill['terms_and_condition']);
                $exportable[] = $data;
            }
        }
        return $exportable;
    }

    public function getWareHouseName($item, $warehouse_id){
        $name = '';
        if($warehouse_id == null){
            return 'Untracked Item';
        }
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


