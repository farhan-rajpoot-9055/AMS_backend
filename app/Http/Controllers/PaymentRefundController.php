<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\AdvancePaymentRefundCreateRequest;
use App\Services\Invoice\AdvancePaymentRefundService;
use App\Services\SalesReturn\CreditRefundService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentRefundController extends Controller
{
    private $creditRefundService;
    private $advancePaymentRefundService;

    /**
     * CreditNotesController constructor
     */
    public function __construct()
    {
        $this->creditRefundService = new CreditRefundService();
        $this->advancePaymentRefundService = new AdvancePaymentRefundService();
    }

    /**
     * store advance payment refund data
     * api: get/ advancerefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function list($id)
    {
        try {
            return response()->json($this->advancePaymentRefundService->list($id));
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
     * get advance payment refund create data
     * api: get/ advancerefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function create($id)
    {
        try {
            return response()->json($this->advancePaymentRefundService->getCreateData($id)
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
     * store advance payment refund data
     * api: post/ advancerefund
     *
     * @param AdvancePaymentRefundCreateRequest $request
     * @return JsonResponse
     */
    public function store(AdvancePaymentRefundCreateRequest $request)
    {
        try {
            $this->advancePaymentRefundService->store($request->all());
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
     * get advance payment refund details
     * api: get/ advancerefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->advancePaymentRefundService->show($id));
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
     * delete advance payment refund
     * api: delete/ advancerefund/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->advancePaymentRefundService->destroy($id);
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
