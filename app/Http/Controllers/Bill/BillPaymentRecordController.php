<?php

namespace App\Http\Controllers\Bill;

use App\Services\Bill\BillPaymentRecordService;
use App\Http\Requests\Bill\BillPaymentRecordStoreFormRequest;
use App\Http\Requests;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Requests\SendMailRequest;
use Exception;
use Illuminate\Http\JsonResponse;

class BillPaymentRecordController extends Controller
{
    private $billPaymentRecordService;

    public function __construct()
    {
        $this->billPaymentRecordService = new BillPaymentRecordService();
    }

    /**
     * Get list of bill payment records
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function billPaymentRecordList($billId)
    {
        try {
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $sortBy = request()->sort_by ?: 'created_at';
            return response()->json($this->billPaymentRecordService->billPaymentRecordList((int)$billId,$orderBy,$sortBy));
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
     * Returns the bill payment record details
     *
     * @param $billPaymentRecordId
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($billPaymentRecordId)
    {
        try {
            return response()->json($this->billPaymentRecordService->show((int)$billPaymentRecordId));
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
     * Gets bill payment create data
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function billPaymentRecordCreate($billId)
    {
        try {
            return response()->json($this->billPaymentRecordService->billPaymentRecordGetCreateData((int)$billId));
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
     * Stores bill payment
     *
     * @param BillPaymentRecordStoreFormRequest $request
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function billPaymentRecordStore(BillPaymentRecordStoreFormRequest $request, $billId)
    {
        try {
            return response()->json([
                'message' => 'Payment successful.',
                'data' => $this->billPaymentRecordService->billPaymentRecordStore($request->all(), $billId)
            ], 201);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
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
     * Deletes a payment
     *
     * @param integer $paymentRecordId
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($paymentRecordId)
    {
        try {
            $this->billPaymentRecordService->destroy((int)$paymentRecordId);
            return response()->json(['message' => 'Payment record deleted successfully.'], 200);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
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
     * PDF generate
     *
     * @param integer $billPaymentRecordId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $billPaymentRecordId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->billPaymentRecordService->pdf($billPaymentRecordId)));
            }else{
                return response()->json(base64_encode($this->billPaymentRecordService->pdf($billPaymentRecordId)));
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

    /**
     * Ready payment mail
     *
     * @param integer $paymentId
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($paymentId)
    {
        try {
            return response()->json($this->billPaymentRecordService->readyMail($paymentId));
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
     * Sent payment mail
     *
     * @param SendMailRequest $request
     * @param integer $invoiceId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $invoiceId)
    {
        try {
            $this->billPaymentRecordService->sendMail(
                $invoiceId,
                $request->input('email'),
                $request->input('subject'),
                $request->input('body'),
                $request->input('cc'),
                $request->input('files'),
                json_decode($request->input('defaultFileStatus'))
            );
            return response()->json('Sent',200);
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
