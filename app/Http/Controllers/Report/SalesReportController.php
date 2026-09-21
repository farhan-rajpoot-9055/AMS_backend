<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\SalesReportService;
use App\Services\ActivityLogService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SalesReportController extends BaseReportController
{
    /**
     * @var SalesReportService
     */
    private $salesReportService;
    private $activityLogService;

    /**
     * SalesReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->salesReportService = new SalesReportService(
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
     * Returns the sales order report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesOrderReport()
    {
        try {
            $this->creteActivityLog('Sales Order Report', 'viewed');
            return response()->json($this->salesReportService->getSalesOrderReport());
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
     * Returns the sales order report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesOrderReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Sales Order Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getSalesOrderReportPdf()));
            }else{
                $this->creteActivityLog('Sales Order Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getSalesOrderReportPdf()));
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
    public function pdfMobileSalesOrderReport()
    {
        try {
            $this->creteActivityLog('Sales Order Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSalesOrderReport());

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
    public function pdfMobileSalesOrderReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Sales Order Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSalesOrderReportDelete($folderdate));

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
     * Returns the sales order invoice report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function invoiceReport()
    {
        try {
            $this->creteActivityLog('Invoice Report', 'viewed');
            return response()->json($this->salesReportService->getInvoiceReport());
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
    public function invoiceReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Invoice Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getInvoiceReportPdf()));
            }else{
                $this->creteActivityLog('Invoice Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getInvoiceReportPdf()));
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
    public function pdfMobileInvoiceReport()
    {
        try {
            $this->creteActivityLog('Invoice Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileInvoiceReport());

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
    public function pdfMobileInvoiceReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Invoice Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileInvoiceReportDelete($folderdate));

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
     * Returns the estimates report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function estimateReport()
    {
        try {
            $this->creteActivityLog('Estimate Report', 'viewed');
            return response()->json($this->salesReportService->getEstimateReport());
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
    public function estimateReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Estimate Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getEstimateReportPdf()));
            }else{
                $this->creteActivityLog('Estimate Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getEstimateReportPdf()));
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
     * Returns the sales order customer report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function customerReport()
    {
        try {
            $this->creteActivityLog('Sales by Customer Report', 'viewed');
            return response()->json($this->salesReportService->getCustomerReport());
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
     * Returns the sales order customer report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function customerReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Sales by Customer Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getCustomerReportPdf()));
            }else{
                $this->creteActivityLog('Sales by Customer Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getCustomerReportPdf()));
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

    public function pdfMobileCustomerReport()
    {
        try {
            $this->creteActivityLog('Sales by Customer Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileCustomerReport());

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
    public function pdfMobileRefundCustomerDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Sales by Customer Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileCustomerReportDelete($folderdate));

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
     * Returns the sales by item report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesbyitemReport()
    {
        try {
            $this->creteActivityLog('Sales by Item Report', 'viewed');
            return response()->json($this->salesReportService->getSalesbyitemReport());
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
     * Returns the sales by item report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesbyitemReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Sales by Item Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getSalesbyitemReportPdf()));
            }else{
                $this->creteActivityLog('Sales by Item Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getSalesbyitemReportPdf()));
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

    public function pdfMobileSalesbyitemReport()
    {
        try {
            $this->creteActivityLog('Sales by Item Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSalesbyitemReport());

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
    public function pdfMobileRefundSalesbyitemDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Sales by Item Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSalesbyitemReportDelete($folderdate));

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
     * Returns the sales by sales person report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesbysalespersonReport()
    {
        try {
            $this->creteActivityLog('Sales by Sales Person Report', 'viewed');
            return response()->json($this->salesReportService->getSalesbysalespersonReport());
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
     * Returns the sales by sales person report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function salesbysalespersonReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Sales by Sales Person Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getSalesbysalespersonReportPdf()));
            }else{
                $this->creteActivityLog('Sales by Sales Person Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getSalesbysalespersonReportPdf()));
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


    public function pdfMobileSalesbysalespersonReport()
    {
        try {
            $this->creteActivityLog('Sales by Sales Person Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSalesbysalespersonReport());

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
    public function pdfMobileRefundSalesbysalespersonDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Sales by Item Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSalesbysalespersonReportDelete($folderdate));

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
     * Returns the order fulfillment by item Report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function orderfulfillmentbyitemReport()
    {
        try {
            $this->creteActivityLog('Order Fulfillment By Item Report', 'viewed');
            return response()->json($this->salesReportService->getOrderfulfillmentbyitemReport());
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
     * Returns the order fulfillment by item report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function orderfulfillmentbyitemReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Order Fulfillment by Item Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getOrderfulfillmentbyitemReportPdf()));
            }else{
                $this->creteActivityLog('Order Fulfillment by Item Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getOrderfulfillmentbyitemReportPdf()));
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

    public function pdfMobileorderfulfillmentbyitemReport()
    {
        try {
            $this->creteActivityLog('Order Fulfillment by Item Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileorderfulfillmentbyitemReport());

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
     * Returns the sales order payment report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentReport()
    {
        try {
            $this->creteActivityLog('Payment Sale Report', 'viewed');
            //$startDatePaymentReport = request()->get('starting_date');
            //$endDatePaymentReport = request()->get('ending_date');
            return response()->json($this->salesReportService->getNewPaymentReport());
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
     * Returns the sales order payment report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Payment Sale Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getPaymentReportPdf()));
            }else{
                $this->creteActivityLog('Payment Sale Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getPaymentReportPdf()));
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

    public function pdfMobilePaymentReport()
    {
        try {
            $this->creteActivityLog('Payment Sale Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobilePaymentReport());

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

    public function pdfMobilePaymentReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Payment Sale Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobilePaymentReportDelete($folderdate));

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
     * Returns the sales order package report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function packageReport()
    {
        try {
            $this->creteActivityLog('Package Report', 'viewed');
            return response()->json($this->salesReportService->getPackageReport());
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
     * Returns the sales order package report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function packageReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Package Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getPackageReportPdf()));
            }else{
                $this->creteActivityLog('Package Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getPackageReportPdf()));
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
    public function pdfMobilePackageReport()
    {
        try {
            $this->creteActivityLog('Package Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobilePackageReport());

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
    public function pdfMobilePackageReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Package Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobilePackageReportDelete($folderdate));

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
     * Returns the sales order return report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function saleReturnReport()
    {
        try {
            $this->creteActivityLog('Sale Return Report', 'viewed');
            return response()->json($this->salesReportService->getSaleReturnReport());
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
     * Returns the sales order return report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function saleReturnReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Sale Return Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getSaleReturnReportPdf()));
            }else{
                $this->creteActivityLog('Sale Return Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getSaleReturnReportPdf()));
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
    public function pdfMobileSaleReturnReport()
    {
        try {
            $this->creteActivityLog('Sale Return Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSaleReturnReport());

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
    public function pdfMobileSaleReturnReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Sale Return Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileSaleReturnReportDelete($folderdate));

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
     * Returns the sales order advance payment report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refundReport()
    {
        try {
            $this->creteActivityLog('Refund Report', 'viewed');
            return response()->json($this->salesReportService->getRefundReport());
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
     * Returns the sales order payment report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refundReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Payment Sale Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getRefundReportPdf()));
            }else{
                $this->creteActivityLog('Payment Sale Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getRefundReportPdf()));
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
    public function pdfMobileRefundReport()
    {
        try {
            $this->creteActivityLog('Payment Sale Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileRefundReport());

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
    public function pdfMobileRefundReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Payment Sale Report', 'pdf');
            return response()->json($this->salesReportService->pdfMobileRefundReportDelete($folderdate));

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
     * Returns the Receivable Summary report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function receivableSummary()
    {
        try {
            $this->creteActivityLog('Receivable Summary Report', 'viewed');
            return response()->json($this->salesReportService->getReceivableSummaryReport());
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
     * Returns the Receivable Summary report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function receivableSummaryPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Receivable Summary Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getReceivableSummaryPdf()));
            }else{
                $this->creteActivityLog('Receivable Summary Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getReceivableSummaryPdf()));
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
     * Returns the Receivable Details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function receivableDetails()
    {
        try {
            $this->creteActivityLog('Receivable Details Report', 'viewed');
            return response()->json($this->salesReportService->getReceivableDetailReport());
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
     * Returns the Receivable Summary report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function receivableDetailsPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Receivable Details Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->getReceivableDetailsPdf()));
            }else{
                $this->creteActivityLog('Receivable Details Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->getReceivableDetailsPdf()));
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
     * Returns the Credit Note report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function creditNoteReport()
    {
        try {
            $this->creteActivityLog('Credit Note Report', 'viewed');
            return response()->json($this->salesReportService->creditNoteReport());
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
     * Returns the Credit Note report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function creditNoteReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Credit Note Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReportService->creditNoteReportPdf()));
            }else{
                $this->creteActivityLog('Credit Note Report', 'pdf');
                return response()->json(base64_encode($this->salesReportService->creditNoteReportPdf()));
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
            'sales report');
    }

}
