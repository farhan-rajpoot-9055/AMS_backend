<?php
namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\AdvanceInvoicePaymentCreateRequest;
use App\Http\Requests\Invoice\AdvanceInvoicePaymentUpdateRequest;
use App\Http\Requests\Invoice\PaymentReceivedBulkDeleteRequest;
use App\Http\Requests\SendMailRequest;
use App\Services\Invoice\InvoicePaymentRecordService;
use App\Http\Requests\Invoice\InvoicePaymentRecordCreateRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InvoicePaymentRecordController extends Controller
{
    protected $invoicePaymentService;
    protected $invoicePaymentRecordService;

    /**
     * invoiceController constractor
     */
    public function __construct()
    {
        $this->invoicePaymentRecordService = new InvoicePaymentRecordService();
    }

    /**
     * get data for invoice payment record
     * api: get/ invoicepaymentrecords/{invoice_id}/create
     *
     * @param integer $invoice_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function create($invoice_id)
    {
        try {
            return response()->json($this->invoicePaymentRecordService->getCreateData($invoice_id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Returns the invoice payment record details
     *
     * @param $invoicePaymentRecordId
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($invoicePaymentRecordId)
    {
        try {
            return response()->json($this->invoicePaymentRecordService->show((int)$invoicePaymentRecordId));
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
     * store invoice payment record
     * api: post/ invoicepaymentrecords
     *
     * @param InvoicePaymentRecordCreateRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(InvoicePaymentRecordCreateRequest $request)
    {
        try {
            $invoicePayment = $this->invoicePaymentRecordService->store($request->all());
            return response()->json(["message" => "Invoices payment recorded successfully.", "data" => $invoicePayment]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * delete invoice payment record
     * api: delete/ invoicepaymentrecords/{id}
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->invoicePaymentRecordService->destroy((int)$id);
            return response()->json(['message' => 'Invoice payment record deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * PDF generate
     *
     * @param integer $invoicePaymentRecordId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $invoicePaymentRecordId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->invoicePaymentRecordService->pdf($invoicePaymentRecordId)));
            }else{
                return response()->json(base64_encode($this->invoicePaymentRecordService->pdf($invoicePaymentRecordId)));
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
            return response()->json($this->invoicePaymentRecordService->readyPaymentMail($paymentId));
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
            $this->invoicePaymentRecordService->sendMail(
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