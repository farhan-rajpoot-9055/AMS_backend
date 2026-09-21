<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\PurchaseReportService;
use App\Services\ActivityLogService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PurchaseReportController extends BaseReportController
{
    /**
     * @var PurchaseReportService
     */
    private $purchaseReportService;
    private $activityLogService;

    /**
     * PurchaseReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->purchaseReportService = new PurchaseReportService(
            $this->sortBy,
            $this->orderBy,
            $this->view,
            $this->page,
            $this->date_range,
            $this->start,
            $this->end,
            $this->warehouseId,
            $this->status,
            $this->contactId
        );
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Returns the purchase order report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function purchaseOrderReport()
    {
        try {
            $this->creteActivityLog('Purchase Order Report', 'viewed');
            return response()->json($this->purchaseReportService->getPurchaseOrderReport());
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
     * Returns the purchase order report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function purchaseOrderReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Purchase Order Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->purchaseReportService->getPurchaseOrderReportPdf()));
            }else{
                $this->creteActivityLog('Purchase Order Report', 'pdf');
                return response()->json(base64_encode($this->purchaseReportService->getPurchaseOrderReportPdf()));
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
    public function pdfMobilePurchaseOrderReport()
    {
        try {
            $this->creteActivityLog('Purchase Order Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobilePurchaseOrderReport());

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
    public function pdfMobilePurchaseOrderReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Purchase Order Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobilePurchaseOrderReportDelete($folderdate));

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
     * Returns the purchase order receive report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function receiveReport()
    {
        try {
            $this->creteActivityLog('Receive Report', 'viewed');
            return response()->json($this->purchaseReportService->getReceiveReport());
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
     * Returns the purchase order receive report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function receiveReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Receive Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->purchaseReportService->getReceiveReportPdf()));
            }else{
                $this->creteActivityLog('Receive Report', 'pdf');
                return response()->json(base64_encode($this->purchaseReportService->getReceiveReportPdf()));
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
    public function pdfMobileReceiveReport()
    {
        try {
            $this->creteActivityLog('Receive Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobileReceiveReport());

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
    public function pdfMobileReceiveReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Receive Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobileReceiveReportDelete($folderdate));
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
     * Returns the purchase order bill report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function billReport()
    {
        try {
            $this->creteActivityLog('Bill Report', 'viewed');
            return response()->json($this->purchaseReportService->getBillReport());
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
     * Returns the purchase order bill report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function billReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Bill Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->purchaseReportService->getBillReportPdf()));
            }else{
                $this->creteActivityLog('Bill Report', 'pdf');
                return response()->json(base64_encode($this->purchaseReportService->getBillReportPdf()));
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
    public function pdfMobileBillReport()
    {
        try {
            $this->creteActivityLog('Bill Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobileBillReport());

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
    public function pdfMobileBillReportDelete($folderdate)
    {
        try {
            $this->creteActivityLog('Bill Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobileBillReportDelete($folderdate));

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
     * Returns the purchase order bill payment report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentReport()
    {
        try {
            $this->creteActivityLog('Payment Purchase Report', 'viewed');
            return response()->json($this->purchaseReportService->getPaymentReport());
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
     * Returns the purchase order bill payment report in pdf
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Payment Purchase Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->purchaseReportService->getPaymentReportPdf()));
            }else{
                $this->creteActivityLog('Payment Purchase Report', 'pdf');
                return response()->json(base64_encode($this->purchaseReportService->getPaymentReportPdf()));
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
            $this->creteActivityLog('Payment Purchase Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobilePaymentReport());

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
            $this->creteActivityLog('Payment Purchase Report', 'pdf');
            return response()->json($this->purchaseReportService->pdfMobilePaymentReportDelete($folderdate));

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
            'purchase report');
    }
}
