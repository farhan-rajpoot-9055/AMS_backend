<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\CustomerReportService;
use App\Services\Report\InventoryReportService;
use App\Services\ActivityLogService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;

class CustomerReportController extends BaseReportController
{
    /**
     * @var InventoryReportService
     */
    private $customerReportService;
    private $activityLogService;

    /**
     * InventoryReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->customerReportService = new CustomerReportService(
            $this->sortBy,
            $this->orderBy,
            $this->view,
            $this->page,
            $this->date_range,
            $this->start,
            $this->end,
            $this->warehouseId,
            $this->status,
            $this->contactId,
            $this->item,
            $this->items,
            $this->type
        );
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Returns the estimates report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function customerBalanceReport()
    {
        try {
            $this->creteActivityLog('Customer Balance Report', 'viewed');
            return response()->json($this->customerReportService->getCustomerBalanceReport());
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
     * Returns the sales order invoice report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function customerBalanceReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Customer Balance Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->customerReportService->getCustomerBalanceReportPdf()));
            }else{
                $this->creteActivityLog('Estimate Report', 'pdf');
                return response()->json(base64_encode($this->customerReportService->getCustomerBalanceReportPdf()));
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
