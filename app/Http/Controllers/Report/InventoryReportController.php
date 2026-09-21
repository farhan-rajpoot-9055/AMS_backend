<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\InventoryReportService;
use App\Services\ActivityLogService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;

class InventoryReportController extends BaseReportController
{
    /**
     * @var InventoryReportService
     */
    private $inventoryReportService;
    private $activityLogService;

    /**
     * InventoryReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->inventoryReportService = new InventoryReportService(
            $this->sortBy,
            $this->orderBy,
            $this->view,
            $this->page,
            $this->startingDate,
            $this->endingDate,
            $this->warehouseId,
            $this->status,
            $this->contactId,
            $this->item,
            $this->items
        );
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Returns the inventory fifo cost lot tracking report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryFifoCostLotTrackingReport()
    {
        try {
            $this->creteActivityLog('Inventory Fifo Cost Lot Tracking Report', 'viewed');
            return response()->json($this->inventoryReportService->getInventoryFifoCostLotTrackingReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory fifo cost lot tracking report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryFifoCostLotTrackingReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Inventory Fifo Cost Lot Tracking Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getInventoryFifoCostLotTrackingReportPdf()));
            }else{
                $this->creteActivityLog('Inventory Fifo Cost Lot Tracking Report', 'pdf');
                return response()->json(base64_encode($this->inventoryReportService->getInventoryFifoCostLotTrackingReportPdf()));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    public function pdfMobilenventoryFifoCostLotTrackingReport()
    {
        try {
            $this->creteActivityLog('Inventory Fifo Cost Lot Tracking Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobilenventoryFifoCostLotTrackingReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    /**
     * Printed Jpg delete
     * @param string $folderdate
     * @return JsonResponse
     */
    public function pdfMobilenventoryFifoCostLotTrackingReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Inventory Fifo Cost Lot Tracking Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobilenventoryFifoCostLotTrackingReportDelete($folderdate));

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory valuation report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryValuationReport()
    {
        try {
            $this->creteActivityLog('Inventory Valuation Report', 'viewed');
            return response()->json($this->inventoryReportService->getInventoryValuationReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory valuation report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryValuationReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Inventory Valuation Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getInventoryValuationReportPdf()));
            }else{
                $this->creteActivityLog('Inventory Valuation Report', 'pdf');
                return response()->json(base64_encode($this->inventoryReportService->getInventoryValuationReportPdf()));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    /**
     * PDF generate and store Jpg
     * @return JsonResponse
     */
    public function pdfMobileinventoryValuationReport()
    {
        try {
            $this->creteActivityLog('Inventory Valuation Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobileinventoryValuationReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    /**
     * Printed Jpg delete
     * @param string $folderdate
     * @return JsonResponse
     */
    public function pdfMobileinventoryValuationReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Inventory Valuation Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobileinventoryValuationReportDelete($folderdate));

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryDetailsReport()
    {
        try {
            $this->creteActivityLog('Inventory Detail Report', 'viewed');
            return response()->json($this->inventoryReportService->getInventoryDetailsReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory details report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryDetailsReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Inventory Detail Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getInventoryDetailsReportPdf()));
            } else{
                $this->creteActivityLog('Inventory Detail Report', 'pdf');
                return response()->json(base64_encode($this->inventoryReportService->getInventoryDetailsReportPdf()));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    /**
     * PDF generate and store Jpg
     * @return JsonResponse
     */
    public function pdfMobileInventoryDetailsReport()
    {
        try {
            $this->creteActivityLog('Inventory Detail Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobileInventoryDetailsReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
        }
    /**
     * Printed Jpg delete
     * @param string $folderdate
     * @return JsonResponse
     */
    public function pdfMobileInventoryDetailsReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Inventory Detail Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobileInventoryDetailsReportDelete($folderdate));

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory warehouse report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryWarehouseReport()
    {
        try {
            $this->creteActivityLog('Inventory Warehouse Report', 'viewed');
            return response()->json($this->inventoryReportService->getWarehouseReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the inventory warehouse report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function inventoryWarehouseReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Inventory Warehouse Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getWarehouseReportPdf()));
            }else{
                $this->creteActivityLog('Inventory Warehouse Report', 'pdf');
                return response()->json(base64_encode($this->inventoryReportService->getWarehouseReportPdf()));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    public function pdfMobiInventoryWarehouseReport()
    {
        try {
            $this->creteActivityLog('Inventory Warehouse Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobiInventoryWarehouseReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }
    /**
     * Printed Jpg delete
     * @param string $folderdate
     * @return JsonResponse
     */
    public function pdfMobilInventoryWarehouseReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Inventory Warehouse Report', 'pdf');
            return response()->json($this->inventoryReportService->pdfMobilInventoryWarehouseReportDelete($folderdate));

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }



    /**
     * Returns the committed stock report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function committedStockReport()
    {
        try {
            $this->creteActivityLog('Committed Stock Detail Report', 'viewed');
            return response()->json($this->inventoryReportService->getCommittedStockReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the committed stock report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function committedStockReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Committed Stock Detail Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getCommittedStockReportPdf()));
            }else{
                $this->creteActivityLog('Committed Stock Detail Report', 'pdf');
                return response()->json(base64_encode($this->inventoryReportService->getCommittedStockReportPdf()));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }



    /**
     * Returns the product sale report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function productSaleReport()
    {
        try {
            $this->creteActivityLog('Product Sales Report', 'viewed');
            return response()->json($this->inventoryReportService->getProductSalesReport());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the product sale report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function productSaleReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Product Sales Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getProductSalesReportPdf()));
            }else{
                $this->creteActivityLog('Product Sales Report', 'pdf');
                return response()->json(base64_encode($this->inventoryReportService->getProductSalesReportPdf()));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }


    /**
     * Returns the active purchase orders report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function activePurchaseOrdersReport()
    {
      try {
        $this->creteActivityLog('Active Purchase Orders Report', 'viewed');
        return response()->json($this->inventoryReportService->getActivePurchaseOrdersReport());
      } catch (HttpException $e) {
        return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
      } catch (\Exception $e) {
        if (config('app.debug')) {
          return response()->json([
            'message' => $e->getMessage(),
            'trace' => $e->getTrace()
          ], 500);
        }
        return response()->json("Oops! Something went wrong.", 500);
      }
    }

    /**
     * Returns the active purchase orders report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function activePurchaseOrdersReportPdf()
    {
      try {
        if(request()->get('download') == true) {
          $this->creteActivityLog('Active Purchase Orders Report', 'downloaded');
          return response()->json('data:application/pdf;base64,'.base64_encode($this->inventoryReportService->getActivePurchaseOrdersReportPdf()));
        }else{
          $this->creteActivityLog('Active Purchase Orders Report', 'pdf');
          return response()->json(base64_encode($this->inventoryReportService->getActivePurchaseOrdersReportPdf()));
        }
      } catch (HttpException $e) {
        return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
      } catch (\Exception $e) {
        if (config('app.debug')) {
          return response()->json([
            'message' => $e->getMessage(),
            'trace' => $e->getTrace()
          ], 500);
        }
        return response()->json("Oops! Something went wrong.", 500);
      }
    }


    /**
     *
     * create activity for show reports
     *
     * @param String $title
     * @param String $type
     */
    public function creteActivityLog($title, $type)
    {
        $this->activityLogService->store(
            $title,
            $type,
            null,
            null,
            $title. ' ' . $type,
            'inventory report');
    }
}
