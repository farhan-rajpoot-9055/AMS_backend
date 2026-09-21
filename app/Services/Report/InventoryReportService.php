<?php

namespace App\Services\Report;

use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Traits\ItemFifoTrait;
use App\Queries\InventoryDetailsBasedOnBillsInvoices;
use App\Queries\InventoryDetailsBasedOnShipmentsReceives;
use App\Queries\WarehouseDetailsBasedOnBillsInvoices;
use App\Queries\WarehouseDetailsBasedOnShipmentsReceives;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Warehouse;
use Illuminate\Support\Facades\File;

use DB;
use App\Models\Invoice\InvoiceItemDetail;

class InventoryReportService extends BaseReportService
{
    use ItemFifoTrait;

    /**
     * InventoryReportService constructor.
     *
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $startingDate
     * @param $endingDate
     * @param $warehouseId
     * @param $contactId
     * @param $status
     * @param $item
     * @param $items
     */
    public function __construct($sortBy, $orderBy, $view, $page, $startingDate, $endingDate, $warehouseId, $status, $contactId, $item, $items)
    {
        parent::__construct($sortBy, $orderBy, $view, $page, $startingDate, $endingDate, $warehouseId, $status, $contactId, $item, $items);
    }

    /**
     * Returns the inventory fifo cost lot tracking report
     *
     * @return array
     */
    public function getInventoryFifoCostLotTrackingReport()
    {
        //dd($this->endingDate);
        $fifoCostLotTrackingReport = $this->fifoLotTrackingDetails(
            request()->get('_current_user')->current_organization_id,
            $this->item == 'all' ? null : $this->item,
            $this->startingDate,
            $this->endingDate,
            $this->orderBy,
            ['fifoCostLotTrackingReport']
        );

        $fifoCostLotTrackingReport = $this->view ?
            [
                'current_page' => $this->page,
                'data' => array_values(collect($fifoCostLotTrackingReport)->forPage(
                    $this->page,
                    $this->view
                )->toArray()),
                'last_page' => count($fifoCostLotTrackingReport) ? ceil(count($fifoCostLotTrackingReport) / $this->view) : 1,
                'per_page' => $this->view,
                'total' => count($fifoCostLotTrackingReport)
            ] :
            $fifoCostLotTrackingReport;

        return [
            'data' => $fifoCostLotTrackingReport,
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first()
        ];
    }

    /**
     * Returns the inventory fifo cost lot tracking report pdf
     *
     * @return mixed
     */
    public function getInventoryFifoCostLotTrackingReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $report = $this->getInventoryFifoCostLotTrackingReport();
        return \PDF::loadView(
            'pdf.fifo-cost-lot-tracking-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate
                ]
            ]
        )->stream();
    }
    public function pdfMobilenventoryFifoCostLotTrackingReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $report = $this->getInventoryFifoCostLotTrackingReport();
        $pdf = \PDF::loadView(
            'pdf.fifo-cost-lot-tracking-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'fifo-cost-lot-tracking-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobilenventoryFifoCostLotTrackingReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'fifo-cost-lot-tracking-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }
    /**
     * Returns the inventory valuation report
     *
     * @return array
     */
    public function getInventoryValuationReport()
    {
        //dd($this->endingDate);
        $fifoInventoryValuationSummary = $this->fifoInventoryValuationSummary(
            request()->get('_current_user')->current_organization_id,
            $this->endingDate
        );

        //dd($fifoInventoryValuationSummary);

        $itemList = Item::select(
            "items.id AS item_id",
            "items.name AS item_name",
            "items.unit AS item_unit",
            "items.sku AS item_sku",
            "items.images AS item_images"
        )
            ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereDate('items.created_at', '<=', $this->endingDate)
            ->where('items.inventory_type', 'inventory');

        if ($this->status !== 'all') {
            $itemList = $itemList->where('items.is_active', $this->status);
        }

        if ($this->items != 'all' && count($this->items)) {
            $itemList = $itemList->whereIn('items.id', $this->items);
        }

        $itemList = $itemList->get();

        $inventoryAssetReport = [];

        foreach ($itemList as $item) {
            $inventoryAssetReport[] = [
                "item_name" => $item->item_name,
                "item_sku" => $item->item_sku,
                "item_unit" => $item->item_unit,
                "images" => json_decode($item->item_images),
                "stock_on_hand" => isset($fifoInventoryValuationSummary[$item->item_id]) ? $fifoInventoryValuationSummary[$item->item_id]['stock_in_hand'] : 0,
                "inventory_asset_value" => isset($fifoInventoryValuationSummary[$item->item_id]) ? $fifoInventoryValuationSummary[$item->item_id]['asset_value'] : 0
            ];
        }

        $total = array_sum(array_column($inventoryAssetReport, 'inventory_asset_value'));

        if ($this->orderBy == 'asc') {
            $inventoryAssetReport = collect($inventoryAssetReport)->sortBy($this->sortBy)->values()->all();
        } else {
            $inventoryAssetReport = collect($inventoryAssetReport)->sortByDesc($this->sortBy)->values()->all();
        }
        $inventoryAssetReport = $this->view ?
            [
                'current_page' => $this->page,
                'data' => array_values(collect($inventoryAssetReport)->forPage(
                    $this->page,
                    $this->view
                )->toArray()),
                'last_page' => count($inventoryAssetReport) ? ceil(count($inventoryAssetReport) / $this->view) : 1,
                'per_page' => $this->view,
                'total' => count($inventoryAssetReport)
            ] :
            $inventoryAssetReport;
        $filter = $this->setFilterForInventoryValuation($this->items, $itemList, $this->status);
        return [
            'data' => $inventoryAssetReport,
            'total_asset_value' => $total,
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the inventory valuation report pdf
     *
     * @return mixed
     */
    public function getInventoryValuationReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $report = $this->getInventoryValuationReport();
        return \PDF::loadView(
            'pdf.inventory-valuation-summary-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $report['total_asset_value'],
                    $organization,
                    $currency,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $report['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileinventoryValuationReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $report = $this->getInventoryValuationReport();
        $pdf = \PDF::loadView(
            'pdf.inventory-valuation-summary-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $report['total_asset_value'],
                    $organization,
                    $currency,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $report['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'inventory-valuation-summary-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileinventoryValuationReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'inventory-valuation-summary-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }


    /**
     * Returns the inventory details report
     *
     * @return array
     */
    public function getInventoryDetailsReport()
    {
        $itemInventoryDetails = [];
        $stockMode = strtolower(request()->get('stock_mode'));

        if (!in_array($stockMode, ['bills_invoices', 'shipments_receives'])) {
            return [];
        }
        if ($stockMode === 'shipments_receives') {
            $itemInventoryDetails = InventoryDetailsBasedOnShipmentsReceives::get(
                request()->get('_current_user')->current_organization_id,
                $this->endingDate,
                $this->sortBy,
                $this->orderBy,
                $this->view,
                $this->warehouseId,
                $this->status,
                $this->items
            );
        }

        if ($stockMode === 'bills_invoices') {
            $itemInventoryDetails = InventoryDetailsBasedOnBillsInvoices::get(
                request()->get('_current_user')->current_organization_id,
                $this->endingDate,
                $this->sortBy,
                $this->orderBy,
                $this->view,
                $this->warehouseId,
                $this->status,
                $this->items
            );
        }

        $filter = $this->setFilterForInventoryDetails($stockMode, $this->warehouseId, $this->status, $this->items, $itemInventoryDetails);
        /*foreach($itemInventoryDetails as $record){
          $record->date = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($record->date, request()->get('_current_organization')->time_zone) : $record->date;
        }*/
        return [
            'data' => $itemInventoryDetails,
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the inventory details report in pdf
     *
     * @return mixed
     */
    public function getInventoryDetailsReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();

        $report = $this->getInventoryDetailsReport();
        return \PDF::loadView(
            'pdf.inventory-details-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $organization,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $report['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileInventoryDetailsReport()
    {

        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();

        $report = $this->getInventoryDetailsReport();
        $pdf = \PDF::loadView(
            'pdf.inventory-details-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $organization,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $report['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'inventory-details-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileInventoryDetailsReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'inventory-details-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the warehouse report
     *
     *
     * @return array
     */
    public function getWarehouseReport($page=null)
    {
        $warehouseDetails = [];
        $stockMode = strtolower(request()->get('stock_mode'));

        if (!in_array($stockMode, ['bills_invoices', 'shipments_receives'])) {
            return [];
        }

        if ($stockMode === 'shipments_receives') {
            $warehouseDetails = WarehouseDetailsBasedOnShipmentsReceives::get(
                request()->get('_current_user')->current_organization_id,
                $this->endingDate,
                $this->orderBy,
                $this->view,
                ($page) ? $page : null
            );
            /*foreach($warehouseDetails as $detail){
              var_dump($detail);
              echo "<br>------------->";
            }*/
        }

        if ($stockMode === 'bills_invoices') {
            $warehouseDetails = WarehouseDetailsBasedOnBillsInvoices::get(
                request()->get('_current_user')->current_organization_id,
                $this->endingDate,
                $this->orderBy,
                $this->view,
                ($page) ? $page : null
            );
        }
        $filter = $this->setFilterForWarehouse($stockMode);
        //$warehouseDetails = usort($warehouseDetails, 'sku');
        /*$original_array = array();
        foreach($warehouseDetails as $key => $item){
          if(!is_array($item)){
            $original_array[$key] =  $item;
          }else{
            foreach($item as $arrayItem){
              //print_r($arrayItem);
              if((isset($arrayItem[0]["quantity_in"]) && $arrayItem[0]["quantity_in"] > 0) || (isset($arrayItem["quantity_in"]) && $arrayItem["quantity_in"] > 0)){
                $original_array["data"][] = $arrayItem;
              }
            }
          }
        }
        if(!isset($original_array["data"])){
          $original_array["data"] = array();
        }
        //print_r($original_array);
        //dd($warehouseDetails);
        $original_array["total"] = count($original_array["data"]);
        if(isset($original_array["per_page"])){
          $original_array["last_page"] = (count($original_array["data"])/$original_array["per_page"] > 0) ? (int) ceil(count($original_array["data"])/$original_array["per_page"]) : 1;
        }*/
        return [
            'data' => $warehouseDetails,
            //'data' => $original_array,
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the warehouse report in pdf
     *
     * @return mixed
     */
    public function getWarehouseReportPdf()
    {
        $this->view = 0;
        //$this->view = config('constants.REPORT_CHUNK_RECORD_LIMIT');
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        /*$countItems = Item::where(['organization_id' => request()->get('_current_user')->current_organization_id])->count();
        $totalPages = ceil($countItems/$this->view);
        $reportData = [];
        $filter = null;
        for($i=1;$i<=$totalPages;$i++){
            $report = $this->getWarehouseReport($i);
            $reportData = array_merge($reportData,$report['data']['data']);
            $filter = $report['filter'];
        }*/
        $report = $this->getWarehouseReport();
        return \PDF::loadView(
            'pdf.warehouse-report-pdf',
            [
                'result' => [
                    $report['data'],
                    //$reportData,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $organization,
                    //$filter
                    $report['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobiInventoryWarehouseReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $report = $this->getWarehouseReport();
        $pdf = \PDF::loadView(
            'pdf.warehouse-report-pdf',
            [
                'result' => [
                    $report['data'],
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $organization,
                    $report['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'warehouse-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobilInventoryWarehouseReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'warehouse-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForInventoryDetails($stockMode, $warehouseId, $status, $items, $itemsList)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'stockMode'=>$stockMode,
            'warehouse'=>$warehouse,
            'status'=>$status,
            'items'=>$items,
            'itemsList'=>$itemsList,
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForWarehouse($stockMode)
    {
        return [
            'stockMode'=>$stockMode
        ];
    }
    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForInventoryValuation($items, $itemsList, $status)
    {
        return [
            'items'=>$items,
            'itemsList'=>$itemsList,
            'status'=>$status
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForCommittedStock($items, $warehouseId)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse,
            'items'=>$items,
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForItems($items)
    {
        return [
            'items'=>$items
        ];
    }

    /**
     * Returns the committed stock report
     *
     * @return array
     */
    public function getCommittedStockReport()
    {
        $reportData = [];
        $reportData = SalesOrder::select(
            DB::raw(" 
                    sales_orders.sales_order_no as SO_no,
                    sales_orders.status as SO_status,
                    invoices.status as INV_status,
                    sales_order_item_details.item_id as item_id,
                    sales_order_item_details.item_name as item_name,
                    sales_order_item_details.warehouse_id as warehouse_id,
                    SUM(sales_order_item_details.quantity) as sales_quantity,
                    SUM(sales_order_item_details.invoiced) as sales_invoiced,
                    SUM(sales_order_item_details.packed) as sales_packed,
                    SUM(sales_order_item_details.shipped) as sales_shipped,
                    SUM(sales_order_item_details.delivered) as sales_delivered,
                    SUM(sales_order_item_details.dropshipped) as sales_dropshipped
                ")
        )
        ->leftjoin('sales_order_item_details', 'sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
        ->leftjoin('invoices', function ($join){ $join->on('sales_orders.sales_order_no', '=', 'invoices.order_no')
            ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id);
        })
        ->where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('sales_orders.status', 'confirmed')
        ->whereNull('sales_orders.dropship_status')
        ->whereNull('sales_orders.backorder_status')
        ->where(function ($query){ $query->where('invoices.status', 'draft')->orWhereNull('invoices.status');})
        ->whereNull('sales_orders.deleted_at')
        ->whereNull('invoices.deleted_at')
        ->whereNull('sales_order_item_details.deleted_at')
        ->whereBetween('sales_orders.order_date',
          [$this->startingDate, $this->endingDate]
        )->groupBy('sales_order_item_details.id');

        $reportData = $reportData->orderBy(
            $this->sortBy == 'created_at' ? 'sales_orders.created_at' : $this->sortBy,
            $this->orderBy
        );
        if ($this->items != 'all' && count($this->items)) {
            $reportData = $reportData->whereIn('sales_order_item_details.item_id', $this->items);
        }
        if($this->warehouseId != 'all'){
            $reportData = $reportData->where('sales_order_item_details.warehouse_id', $this->warehouseId);
        }
        //dd($reportData->toSql());
        $reportData = $this->view ? $reportData->paginate($this->view) : $reportData->get();

        $filter = $this->setFilterForCommittedStock($this->items, $this->warehouseId);
        return [
            'data' => $reportData,
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the committed stock report in pdf
     *
     * @return mixed
     */
    public function getCommittedStockReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();

        $report = $this->getCommittedStockReport();
        return \PDF::loadView(
            'pdf.committed-stock-report-pdf',
            [
                'result' => [
                    $report['data'],
                    $organization,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    $this->endingDate,
                    $report['filter']
                ]
            ]
        )->stream();
    }


    /**
     * Returns the product sales report
     *
     * @return array
     */
    public function getProductSalesReport()
    {
        $invoicesHistory = InvoiceItemDetail::select(
            DB::raw("
                items.name as item_name,
                items.sku as item_sku,
                items.opening_stock_value as item_opening_stock_value,
                items.purchase_unit_price as item_purchase_unit_price,
                SUM(invoice_item_details.quantity) as sales_quantity,
                SUM(invoice_item_details.amount) as sales_with_tax,
                SUM(invoice_item_details.tax_amount) as tax_amount
            ")
        )
        ->join('items', 'items.id', '=', 'invoice_item_details.item_id')
        ->join('invoices', 'invoices.id', '=', 'invoice_item_details.invoice_id')
        ->where('invoice_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->whereNotIn('invoices.status',['draft','void'])
        ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
        ->where(function ($query){ $query->whereNotNull('items.opening_stock_value')->orWhere('items.opening_stock_value', '>', 0)->orWhere('items.purchase_unit_price', '>', 0);})
        ->whereNull('items.deleted_at')
        ->whereNull('invoice_item_details.deleted_at')
        ->whereBetween('invoice_item_details.updated_at',
            [$this->startingDate, $this->endingDate]
        )->groupBy('invoice_item_details.item_id');

        //dd($invoicesHistory);

        $totalInvoiceAndDueAmount = InvoiceItemDetail::select(
            DB::raw('sum(invoice_item_details.amount) as total_invoice_amount, 
                  sum(invoice_item_details.quantity) as total_quantity,
                  sum(invoice_item_details.tax_amount) as total_tax_amount' )
        )
        ->join('items', 'items.id', '=', 'invoice_item_details.item_id')
        ->where('invoice_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
        ->where(function ($query){ $query->whereNotNull('items.opening_stock_value')->orWhere('items.opening_stock_value', '>', 0)->orWhere('items.purchase_unit_price', '>', 0);})
        ->whereNull('items.deleted_at')
        ->whereNull('invoice_item_details.deleted_at')
        ->whereBetween('invoice_item_details.updated_at',
          [$this->startingDate, $this->endingDate]
        );

        if ($this->items != 'all' && count($this->items)) {
            $invoicesHistory = $invoicesHistory->whereIn('invoice_item_details.item_id', $this->items);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->whereIn('invoice_item_details.item_id', $this->items);
        }

        $invoicesHistory = $invoicesHistory->orderBy(
            $this->sortBy == 'created_at' ? 'invoice_item_details.created_at' : $this->sortBy,
            $this->orderBy
        );

        $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->first();

        //return $invoicesHistory->get();
        $invoicesHistory = $this->view ? $invoicesHistory->paginate($this->view) : $invoicesHistory->get();
        //$filter = $this->setFilterForInvoiceReport($this->warehouseId, $this->status);

        $filter = $this->setFilterForItems($this->items);
        return [
            'data' => $invoicesHistory,
            'total_invoiced_amount' => $totalInvoiceAndDueAmount->total_invoice_amount == null ? 0 : round($totalInvoiceAndDueAmount->total_invoice_amount, 2),
            'total_tax_amount' => $totalInvoiceAndDueAmount->total_tax_amount == null ? 0 : round($totalInvoiceAndDueAmount->total_tax_amount, 2),
            'total_quantity' => $totalInvoiceAndDueAmount->total_quantity == null ? 0 : $totalInvoiceAndDueAmount->total_quantity,
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            //'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the product sales report in pdf
     *
     * @return mixed
     */
    public function getProductSalesReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();

        $report = $this->getProductSalesReport();
            return \PDF::loadView(
                'pdf.product-sales-report-pdf',
                [
                    'result' => [
                        $report['data'],
                        [
                          'total_quantity' => $report['total_quantity'],
                          'total_invoiced_amount' => $report['total_invoiced_amount'],
                          'total_tax_amount' => $report['total_tax_amount']
                        ],
                        $organization,
                        //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                        //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                        $this->startingDate,
                        $this->endingDate,
                        $currency,
                        $report['filter']
                    ]
                ]
            )->stream();
    }


    /**
     * Returns the active purchase orders report
     *
     * @return array
     */
    public function getActivePurchaseOrdersReport()
    {
        $purchasesHistory = PurchaseOrderItemDetail::select(
            DB::raw("
                    items.name as item_name,
                    items.sku as item_sku,
                    purchase_orders.status as purchase_orders_status,
                    items.opening_stock_value as item_opening_stock_value,
                    items.purchase_unit_price as item_purchase_unit_price,
                    SUM(purchase_order_item_details.quantity) as purchase_quantity,
                    SUM(purchase_order_item_details.amount) as purchase_with_tax,
                    SUM(purchase_order_item_details.tax_amount) as tax_amount
                ")
        )
        ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_item_details.purchase_order_id')
        ->join('items', 'items.id', '=', 'purchase_order_item_details.item_id')
        ->where('purchase_order_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('purchase_orders.status', 'issued')
        ->whereNull('items.deleted_at')
        ->whereNull('purchase_orders.deleted_at')
        ->whereNull('purchase_order_item_details.deleted_at')
        ->whereBetween('purchase_orders.order_date',
            [$this->startingDate, $this->endingDate]
        )->groupBy('purchase_order_item_details.item_id');


        $totalPurchaseAndCostAmount = PurchaseOrderItemDetail::select(
            DB::raw('sum(purchase_order_item_details.amount) as total_cost_amount, 
                      sum(purchase_order_item_details.quantity) as total_quantity,
                      sum(purchase_order_item_details.tax_amount) as total_tax_amount' )
        )
        ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_item_details.purchase_order_id')
        ->join('items', 'items.id', '=', 'purchase_order_item_details.item_id')
        ->where('purchase_order_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('purchase_orders.status', 'issued')->whereNull('items.deleted_at')
        ->whereNull('items.deleted_at')
        ->whereNull('purchase_orders.deleted_at')
        ->whereNull('purchase_order_item_details.deleted_at')
        ->whereBetween('purchase_orders.order_date',
          [$this->startingDate, $this->endingDate]
        );
        if ($this->items != 'all' && count($this->items)) {
            $purchasesHistory = $purchasesHistory->whereIn('purchase_order_item_details.item_id', $this->items);
            $totalPurchaseAndCostAmount = $totalPurchaseAndCostAmount->whereIn('purchase_order_item_details.item_id', $this->items);
        }
        $purchasesHistory = $purchasesHistory->orderBy(
            $this->sortBy == 'created_at' ? 'purchase_order_item_details.created_at' : $this->sortBy,
            $this->orderBy
        );
        $totalPurchaseAndCostAmount = $totalPurchaseAndCostAmount->first();
        $purchasesHistory = $this->view ? $purchasesHistory->paginate($this->view) : $purchasesHistory->get();
        $filter = $this->setFilterForItems($this->items);
      return [
        'data' => $purchasesHistory,
        'total_cost_amount' => $totalPurchaseAndCostAmount->total_cost_amount == null ? 0 : round($totalPurchaseAndCostAmount->total_cost_amount, 2),
        'total_tax_amount' => $totalPurchaseAndCostAmount->total_tax_amount == null ? 0 : round($totalPurchaseAndCostAmount->total_tax_amount, 2),
        'total_quantity' => $totalPurchaseAndCostAmount->total_quantity == null ? 0 : $totalPurchaseAndCostAmount->total_quantity,
        'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
        //'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
        'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
        'filter' => $filter
      ];
    }

    /**
     * Returns the active purchase orders report in pdf
     *
     * @return mixed
     */
    public function getActivePurchaseOrdersReportPdf()
    {
      $this->view = 0;
      $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
      $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();

      $report = $this->getActivePurchaseOrdersReport();
      return \PDF::loadView(
        'pdf.active-purchase-orders-report-pdf',
        [
          'result' => [
            $report['data'],
            [
              'total_quantity' => $report['total_quantity'],
              'total_cost_amount' => $report['total_cost_amount'],
              'total_tax_amount' => $report['total_tax_amount']
            ],
            $organization,
            //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
            //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
            $this->startingDate,
            $this->endingDate,
            $currency,
            $report['filter']
          ]
        ]
      )->stream();
    }
}
