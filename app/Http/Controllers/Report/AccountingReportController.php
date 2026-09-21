<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\AccountingReportService;
use App\Services\Report\TaxReportService;
use App\Services\ActivityLogService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;

class AccountingReportController extends BaseReportController
{
    /**
     * @var TaxReportService
     */
    private $accountingReportService;
    private $activityLogService;

    /**
     * taxReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->accountingReportService = new AccountingReportService(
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
     * Returns the tax details report
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function generalLedgerReport()
    {
        try {
            $this->creteActivityLog('General Ledger Report', 'viewed');
            return response()->json($this->accountingReportService->generalLedgerReport());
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
    public function generalLedgerReportPdf()
    {
        try {
            if(request()->get('download') == true) {
                $this->creteActivityLog('Tax Detail Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->accountingReportService->generalLedgerReportPdf()));
            }else{
                $this->creteActivityLog('Tax Detail Report', 'pdf');
                return response()->json(base64_encode($this->accountingReportService->generalLedgerReportPdf()));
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

    public function showAccountHistory($accountId,Request $request)
    {
        try {
            $view = (int)request()->view ?: null;
            $page = $request->input('page') ? $request->input('page') : null;
            $sortBy = $request->input('sort_by') ?: 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $dateRange = request()->date_range ?: 'this_week';
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            return response()->json($this->accountingReportService->showAccountHistory($accountId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end));
        } catch (\HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

}
