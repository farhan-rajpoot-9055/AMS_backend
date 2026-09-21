<?php

namespace App\Http\Controllers\Report;

use App\Services\Report\AccountingReportService;
use App\Services\Report\AgingReportService;
use App\Services\Report\TaxReportService;
use App\Services\ActivityLogService;
use App\Http\Requests\Report\AgingSummaryDetailsRequest;
use App\Http\Requests\Report\AgingSummaryRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;

class AgingReportController extends BaseReportController
{
    /**
     * @var TaxReportService
     */
    private $agingReportService;
    private $activityLogService;

    /**
     * taxReportController constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->agingReportService = new AgingReportService(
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
     * @return \Illuminate\Http\JsonResponse
     */
    public function aagingReportSummary(AgingSummaryRequest $request)
    {
        try {
            $view = (int)request()->view ?: 10;
            $page = $request->input('page') ? $request->input('page') : 1;
            $sortBy = $request->input('sort_by') ? : 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $dateRange = request()->date_range ? request()->date_range : 'this_week';
            $agingBy = (isset(request()->aging_by) && request()->aging_by) ? request()->aging_by : 'invoicedate';
            $intervalType = (isset(request()->interval_type) && request()->interval_type) ? request()->interval_type : 'days';
            $numberOfColumns = (isset(request()->number_of_columns) && request()->number_of_columns) ? request()->number_of_columns : 2;
            $intervalRange = (isset(request()->interval_range) && request()->interval_range) ? request()->interval_range : 5;
            $showBy = (isset(request()->show_by) && request()->show_by) ? request()->show_by : 'amount';
            $includeCreditNotes = (isset(request()->is_include_credit_notes)) ? filter_var(request()->is_include_credit_notes, FILTER_VALIDATE_BOOLEAN) : true;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $this->creteActivityLog('Aging Report Summary', 'viewed');
            return response()->json($this->agingReportService->agingReportSummary($page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy));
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
     * @return \Illuminate\Http\JsonResponse
     */

    public function aagingReportSummaryDetails(AgingSummaryDetailsRequest $request)
    {
        try {
            $view = (int)request()->view ?: 10;
            $page = $request->input('page') ? $request->input('page') : 1;
            $sortBy = $request->input('sort_by') ? : 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $dateRange = request()->date_range ? request()->date_range : 'this_week';
            $customerId = (isset(request()->customer_id) && request()->customer_id) ? request()->customer_id : null;
            $agingBy = (isset(request()->aging_by) && request()->aging_by) ? request()->aging_by : 'invoicedate';
            $intervalType = (isset(request()->interval_type) && request()->interval_type) ? request()->interval_type : 'days';
            $numberOfColumns = (isset(request()->number_of_columns) && request()->number_of_columns) ? request()->number_of_columns : 2;
            $intervalRange = (isset(request()->interval_range) && request()->interval_range) ? request()->interval_range : 5;
            $showBy = (isset(request()->show_by) && request()->show_by) ? request()->show_by : 'amount';
            $includeCreditNotes = (isset(request()->is_include_credit_notes)) ? filter_var(request()->is_include_credit_notes, FILTER_VALIDATE_BOOLEAN) : true;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $interval = (isset(request()->interval) && request()->interval) ? request()->interval : 'total';
            $this->creteActivityLog('Aging Report Summary Details', 'viewed');
            return response()->json($this->agingReportService->agingReportSummaryDetails($customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $interval));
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
     * @return \Illuminate\Http\JsonResponse
     */

    public function aagingReportSummaryPdf(AgingSummaryRequest $request)
    {
        try {
            $view = (int)request()->view ?: 10;
            $page = $request->input('page') ? $request->input('page') : 1;
            $sortBy = $request->input('sort_by') ?: 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $dateRange = request()->date_range ? request()->date_range : 'this_week';
            $agingBy = (isset(request()->aging_by) && request()->aging_by) ? request()->aging_by : 'invoicedate';
            $intervalType = (isset(request()->interval_type) && request()->interval_type) ? request()->interval_type : 'days';
            $numberOfColumns = (isset(request()->number_of_columns) && request()->number_of_columns) ? request()->number_of_columns : 2;
            $intervalRange = (isset(request()->interval_range) && request()->interval_range) ? request()->interval_range : 5;
            $showBy = (isset(request()->show_by) && request()->show_by) ? request()->show_by : 'amount';
            $includeCreditNotes = (isset(request()->is_include_credit_notes)) ? filter_var(request()->is_include_credit_notes, FILTER_VALIDATE_BOOLEAN) : true;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $this->creteActivityLog('Aging Report Summary Pdf', 'viewed');
            if(request()->get('download') == true) {
                $this->creteActivityLog('AR Aging Summary Report', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->agingReportService->agingReportSummaryPdf($page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy)));
            }else{
                $this->creteActivityLog('AR Aging Summary Report', 'pdf');
                return response()->json(base64_encode($this->agingReportService->agingReportSummaryPdf($page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy)));
            }
            // return response()->json($this->agingReportService->agingReportSummaryPdf($page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy));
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
     * @return \Illuminate\Http\JsonResponse
     */

     public function aagingReportSummaryDetailsPdf(AgingSummaryDetailsRequest $request)
     {
         try {
            $view = (int)request()->view ?: 1;
            $page = $request->input('page') ? $request->input('page') : 10;
            $sortBy = $request->input('sort_by') ? : 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $dateRange = request()->date_range ? request()->date_range : 'this_week';
            $customerId = (isset(request()->customer_id) && request()->customer_id) ? request()->customer_id : null;
            $agingBy = (isset(request()->aging_by) && request()->aging_by) ? request()->aging_by : 'invoicedate';
            $intervalType = (isset(request()->interval_type) && request()->interval_type) ? request()->interval_type : 'days';
            $numberOfColumns = (isset(request()->number_of_columns) && request()->number_of_columns) ? request()->number_of_columns : 2;
            $intervalRange = (isset(request()->interval_range) && request()->interval_range) ? request()->interval_range : 5;
            $showBy = (isset(request()->show_by) && request()->show_by) ? request()->show_by : 'amount';
            $includeCreditNotes = (isset(request()->is_include_credit_notes)) ? filter_var(request()->is_include_credit_notes, FILTER_VALIDATE_BOOLEAN) : true;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $interval = (isset(request()->interval) && request()->interval) ? request()->interval : 'total';
            if(request()->get('download') == true) {
                $this->creteActivityLog('Aging Report Summary Details Pdf', 'downloaded');
                return response()->json('data:application/pdf;base64,'.base64_encode($this->agingReportService->agingReportSummaryDetailsPdf($customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $interval)));
            }else{
                $this->creteActivityLog('Aging Report Summary Details Pdf', 'viewed');
                return response()->json(base64_encode($this->agingReportService->agingReportSummaryDetailsPdf($customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $interval)));
            }
            // $this->creteActivityLog('Aging Report Summary Details Pdf', 'viewed');
            //  return response()->json($this->agingReportService->agingReportSummaryDetailsPdf($customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $interval));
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
     * Get contacts
     *
     * @return JsonResponse
     */
    public function getContacts()
    {
        try {
            $view = env('CONTACT_DROP_DOWN_LISTING') ?: 20;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            $contactType = (isset(request()->contact_type) && request()->contact_type) ? request()->contact_type : 'customer';
            return response()->json($this->agingReportService->getDropDownContacts('report',$view,$page,$search,$contactId, $contactType));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get Items
     *
     * @return JsonResponse
     */
    public function getItems()
    {
        try {
            $view = env('ITEM_DROP_DOWN_LISTING') ?: 20;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $itemIds = (isset(request()->itemId) && request()->itemId) ? request()->itemId : null;
            return response()->json($this->agingReportService->getDropDownItems($view,$page,$search,$itemIds));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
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
