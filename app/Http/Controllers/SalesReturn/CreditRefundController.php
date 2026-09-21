<?php

namespace App\Http\Controllers\SalesReturn;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreditRefund\CreditRefundCreateRequest;
use App\Services\SalesReturn\CreditRefundService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreditRefundController extends Controller
{
    private $creditRefundService;

    /**
     * CreditNotesController constructor
     */
    public function __construct()
    {
        $this->creditRefundService = new CreditRefundService();
    }

    /**
     * store credit refund data
     * api: get/ creditrefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function list($id)
    {
        try {
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $sortBy = request()->sort_by ?: 'refund_date';
            return response()->json($this->creditRefundService->list($id,$sortBy,$orderBy));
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
     * get credit refund create data
     * api: get/ creditrefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function create($id)
    {
        try {
            return response()->json($this->creditRefundService->getCreateData($id)
            );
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
     * store credit refund data
     * api: post/ creditrefund
     *
     * @param CreditRefundCreateRequest $request
     * @return JsonResponse
     */
    public function store(CreditRefundCreateRequest $request)
    {
        try {
            $this->creditRefundService->store($request->all());
            return response()->json(["message" => "Credit Refund created successfully."]);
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
     * get credit refund details
     * api: get/ creditrefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->creditRefundService->show($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }


    /**
     * delete credit refund
     * api: delete/ creditrefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->creditRefundService->destroy($id);
            return response()->json(['message' => 'Credit Refund deleted successfully.']);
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
