<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\TaxReportService;
use App\Services\ActivityLogService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TaxReportController extends BaseReportController
{
    /**
     * @var TaxReportService
     */
    private $taxReportService;
    private $activityLogService;

    /**
     * taxReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->taxReportService = new TaxReportService(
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
            $this->items
        );
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Returns the tax summary report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxSummaryReport()
    {
        try {
            $this->creteActivityLog('Tax Summary Report', 'viewed');
            return response()->json($this->taxReportService->getTaxSummaryReport());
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
     * Returns the tax details report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxSummaryReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Summary Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getTaxSummaryReportPdf()));
            }else{
                $this->creteActivityLog('Tax Summary Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getTaxSummaryReportPdf()));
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
     * Returns the tax details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsReport()
    {
        try {
            $this->creteActivityLog('Tax Details Report', 'viewed');
            return response()->json($this->taxReportService->getTaxDetailsReport());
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
     * Returns the tax details report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Details Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getTaxDetailsReportPdf()));
            }else{
                $this->creteActivityLog('Tax Details Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getTaxDetailsReportPdf()));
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
     * Returns the tax warehouse report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxWarehouseReport()
    {
        try {
            $this->creteActivityLog('Tax Warehouse Report', 'viewed');
            return response()->json($this->taxReportService->getWarehouseReport());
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
     * Returns the tax warehouse report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxWarehouseReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Warehouse Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getWarehouseReportPdf()));
            }else{
                $this->creteActivityLog('Tax Warehouse Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getWarehouseReportPdf()));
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
            'tax report');
    }

    /**
     * Returns the tax summary report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxSummaryReportTimeDuration()
    {
        try {
            $this->creteActivityLog('Tax Summary Report Time Duration', 'viewed');
            return response()->json($this->taxReportService->getTaxSummaryReportTimeDuration());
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
     * Returns the tax details report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxSummaryReportPdfTimeDuration()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Summary Report Time Duration', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getTaxSummaryReportPdfTimeDuration()));
            }else{
                $this->creteActivityLog('Tax Summary Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getTaxSummaryReportPdfTimeDuration()));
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
     * Returns the tax details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsReportTimeDuration()
    {
        try {
            $this->creteActivityLog('Tax Details Report Time Duration', 'viewed');
            return response()->json($this->taxReportService->getTaxDetailsReportTimeDuration());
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
     * Returns the tax details report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsReportPdfTimeDuration()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Details Report Time Duration', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getTaxDetailsReportPdfTimeDuration()));
            }else{
                $this->creteActivityLog('Tax Details Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getTaxDetailsReportPdfTimeDuration()));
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
     * Returns the tax customers details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsCustomersReportTimeDuration()
    {
        try {
            $this->creteActivityLog('Tax Customers Details Report Time Duration', 'viewed');
            return response()->json($this->taxReportService->getTaxDetailsCustomersReportTimeDuration());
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
     * Returns the tax details customers report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsCustomersReportPdfTimeDuration()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Details Customers Report Time Duration', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getTaxDetailsCustomersReportPdfTimeDuration()));
            }else{
                $this->creteActivityLog('Tax Details Customers Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getTaxDetailsCustomersReportPdfTimeDuration()));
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
     * Returns the tax suppliers details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsSuppliersReportTimeDuration()
    {
        try {
            $this->creteActivityLog('Tax Suppliers Details Report Time Duration', 'viewed');
            return response()->json($this->taxReportService->getTaxDetailsSuppliersReportTimeDuration());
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
     * Returns the tax details suppliers report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDetailsSuppliersReportPdfTimeDuration()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Details Suppliers Report Time Duration', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->taxReportService->getTaxDetailsSuppliersReportPdfTimeDuration()));
            }else{
                $this->creteActivityLog('Tax Details Suppliers Report', 'pdf');
                return response()->json(base64_encode($this->taxReportService->getTaxDetailsSuppliersReportPdfTimeDuration()));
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
}
