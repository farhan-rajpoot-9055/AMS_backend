<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Services\Journal\JournalService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class JournalController extends Controller
{

    private $journalService;

    /**
     * JournalController constructor
     */
    public function __construct()
    {
        $this->journalService = new JournalService();
    }

    /**
     * Display a listing of the resource.
     *
     * @param $request
     *
     * @return mixed
     */
    public function index(Request $request)
    {
        try {
            $view = (int)request()->view ?: null;
            $page = $request->input('page') ? $request->input('page') : null;
            $sortBy = $request->input('sort_by') ?: 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'desc' : 'asc';
            $dateRange = request()->date_range ?: 'this_week';
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            return response()->json($this->journalService->list($sortBy, $orderBy, $dateRange, $start, $end, $page, $view));
        } catch (HttpException $e) {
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

    /**
     * PDF generate

     * @param Request $request
     *
     * @return JsonResponse
     */
    public function pdf(Request $request)
    {
        try {
            $view = (int)request()->view ?: null;
            $page = $request->input('page') ? $request->input('page') : null;
            $sortBy = $request->input('sort_by') ?: 'transaction_date';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'desc' : 'asc';
            $dateRange = request()->date_range ?: 'this_week';
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->journalService->pdf('pdf',
                        $sortBy, $orderBy, $dateRange, $start, $end, $page, $view)));
            }else{
                return response()->json(base64_encode($this->journalService->pdf('pdf',
                    $sortBy, $orderBy, $dateRange, $start, $end, $page, $view)));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
