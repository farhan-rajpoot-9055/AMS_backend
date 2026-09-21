<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Http\Requests\Invoice\AdvanceInvoicePaymentCreateRequest;
use App\Http\Requests\Invoice\AdvanceInvoicePaymentUpdateRequest;
use App\Http\Requests\Invoice\PaymentReceivedBulkDeleteRequest;
use App\Http\Requests\NotesUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Models\Attachment;
use App\Services\PaymentReceivedService;
use App\Traits\AttachmentLimitTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Services\AttachmentService;

class PaymentReceivedController extends Controller
{
    use AttachmentLimitTrait;
    protected $paymentReceivedService;
    protected $attachmentService;

    /**
     * invoiceController constractor
     */
    public function __construct()
    {
        $this->paymentReceivedService = new PaymentReceivedService();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * get payments list
     * api: get/ invoicepaymentrecords
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (request()->view) ? (int)request()->view : null;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $status = request()->status ?: 'all';
            $sortBy = request()->sort_by ?: 'payment_date';
            $search = request()->search ? request()->search : null;
            $contactId = isset(request()->contactId) ? request()->contactId : null;
            $page = request()->page ? request()->page : 1;
            $resolution = request()->resolution;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $date_range = request()->date_range ?: null;
            $filter = request()->filter ?: 'all';
            $isApplied = request()->is_applied;
            if(!in_array($filter, ['invoice', 'advance', 'all'])) {
                $filter = 'all';
            }
            return response()->json($this->paymentReceivedService->list($status, $sortBy, $orderBy, $page, $view,
                (int)$contactId, $search, $resolution, $start, $end, $date_range, $filter, $isApplied));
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
     * get data for create advance payment record
     * api: get/ advancepayment/create
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function createAdvancePayment()
    {
        try {
            $sortBy = request()->sort_by ? : 'invoice_date';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'asc';
            $customerId = (isset(request()->customer_id) && request()->customer_id && request()->customer_id != 0) ? request()->customer_id : null;
            return response()->json($this->paymentReceivedService->getAdvancePaymentCreateData($customerId, $sortBy, $orderBy));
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
     * search invoices for specific customer
     * api: get/ invoice/search
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchCustomerInvoices()
    {
        try {
            $customer_id = isset(request()->customer_id) ? request()->customer_id : null;
            $start = isset(request()->start) ? request()->start : null;
            $end = isset(request()->end) ? request()->end : null;
            $invoiceNo = isset(request()->invoice_no) ? request()->invoice_no : null;
            $status = isset(request()->status) ? request()->status : 'all';
            return response()->json($this->paymentReceivedService->searchCustomerInvoices($customer_id, $start, $end, $invoiceNo,
            $status));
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
     * store advance invoice payment
     * api: post/ invoiceadvancepayment
     *
     * @param AdvanceInvoicePaymentCreateRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeAdvancePayment(AdvanceInvoicePaymentCreateRequest $request)
    {
        try {
            //$invoicePayment = $this->paymentReceivedService->storeInvoiceAdvancePayment($request->all());
            //return response()->json(["message" => "Invoices payment recorded successfully.", "data" => $invoicePayment]);
            return response()->json($this->paymentReceivedService->storeInvoiceAdvancePayment($request->all()));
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
     * get edit data for advance payment record
     * api: get/ advancepayment/{id}/edit
     *
     * @param $payment_no
     * @return \Illuminate\Http\JsonResponse
     */
    public function editAdvancePayment($payment_no)
    {
        try {
            return response()->json($this->paymentReceivedService->getAdvancePaymentEditData($payment_no));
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
     * update advance invoice payment
     * api: put/ advancepayment/{id}/update
     *
     * @param AdvanceInvoicePaymentUpdateRequest $request
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateAdvancePayment(AdvanceInvoicePaymentUpdateRequest $request, $id)
    {
        try {
            return response()->json($this->paymentReceivedService->updateAdvancePayment($request->all(),$id));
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
     * Returns the payment received record details
     *
     * @param $payment_no
     * @return \Illuminate\Http\JsonResponse
     */
    public function showPaymentReceived($payment_no)
    {
        try {
            return response()->json($this->paymentReceivedService->showPaymentReceived($payment_no));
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
     * PDF Payment Received generate
     *
     * @param integer $payment_no
     * @param Request $request
     * @return JsonResponse
     */
    public function paymentReceivedPdf(Request $request, $payment_no)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->paymentReceivedService->pdfPaymentReceived($payment_no)));
            }else{
                return response()->json(base64_encode($this->paymentReceivedService->pdfPaymentReceived($payment_no)));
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
     * PDF generate and store Jpg
     *
     * @param integer $salesReturnId
     * @return JsonResponse
     */
    public function pdfMobile($payment_no)
    {
        try {

            return response()->json($this->paymentReceivedService->pdfMobile($payment_no));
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
     * Printed Jpg delete
     *
     * @param integer $id
     * @param string $folderdate
     * @return JsonResponse
     */
    public function pdfMobileDelete($id, $folderdate)
    {
        try {
            return response()->json($this->paymentReceivedService->pdfMobileDelete($id, $folderdate));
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
     * delete invoice advance payment record
     * api: delete/ advancepayment/{id}
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroyAdvancePayment($id)
    {
        try {
            $this->paymentReceivedService->destroyAdvancePayment((int)$id);
            return response()->json(['message' => 'Customer payment record deleted successfully.']);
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
     * payments bulk delete
     * api: delete/ advancepayment
     *
     * @param PaymentReceivedBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(PaymentReceivedBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->paymentReceivedService->bulkDestroy($request->all()));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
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
     * Ready Advance Payment mail
     *
     * @param integer $payment_no
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyPaymentReceivedMail($payment_no)
    {
        try {
            return response()->json($this->paymentReceivedService->readyPaymentReceivedMail($payment_no));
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
     * Sent Advance Payment mail
     *
     * @param SendMailRequest $request
     * @param integer $payment_no
     * @return JsonResponse
     */
    public function sendPaymentReceivedMail(SendMailRequest $request, $payment_no)
    {
        try {
            $this->paymentReceivedService->sendPaymentReceivedMail(
                $payment_no,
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

    /**
     * Activity log for payments
     *
     * @param $id
     * @param $type
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentActivityLog($id,$type)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            return response()->json($this->paymentReceivedService->paymentActivityLog((int) $id,$type, $sortBy,$orderBy));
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
     * Create new Advance Payment attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $module = ($request->input('module')) ? $request->input('module') : 'advance_payment';
            $countAttachments = $this->checkAttachmentLimit($subjectId, $module, request()->get('_current_user')->current_organization_id);
            if(!$countAttachments['status']){
                abort(403,$countAttachments['message']);
            }
            $files = $request->input('files');
            $size = filesize($files[0]);
            $file_original_name = $files[0]->getClientOriginalName();
            $name = ($request->input('name'))  ? $request->input('name') : null;
             $file = [
              'file' => $files[0],
              'size' => $size,
              'name' => $file_original_name
            ];
            return response()->json([
                'message' => 'Attachment uploaded successfully.',
                'data' => $this->attachmentService->store([$file], $subjectId, $module, $name)
            ]);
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
     * download Advance Payment attachment
     * api: get/ advancepayment/{id}/download-attachment
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAttachment($id)
    {
        try {
            return response()->json($this->attachmentService->downloadFile((int)$id));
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
     * download Advance Payment attachment
     * api: get/ advancepayment/{id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        $model_val = Attachment::where(['subject_id' => $id, 'organization_id' => request()->get('_current_user')->current_organization_id])->first();
        if($model_val){
            $model = $model_val->model;
        }else{
            $model = NULL;
        }
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id,$model));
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
     * delete Advance Payment attachment
     * api: delete/ advancepayment/attachment/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Attachment deleted successfully.']);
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
     * delete Advance Payment all attachment
     * api: delete/ advancepayment/attachment/delete_all/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        $model_val = Attachment::where(['subject_id' => $id])->first();
        if($model_val){
            $model = $model_val->model;
        }else{
            $model = NULL;
        }
        try {
            $this->attachmentService->destroyAll((int)$id, $model);
            return response()->json(['message' => 'Payment Receive all attachments deleted successfully.']);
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
     * Update an Payment note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updatePaymentNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->paymentReceivedService->updatePaymentNote($request->all(), (int)$id);
            return response()->json([
                "message" => "Payment note updated successfully."
            ]);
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
     * Get contacts
     *
     * @return JsonResponse
     */
    public function getContacts()
    {
        try {
            $view = env('CONTACT_DROP_DOWN_LISTING') ?: 20;
            $page = (int)request()->page ?: 1;
            $invoiceNo = (isset(request()->invoice_no) && request()->invoice_no) ? request()->invoice_no : null;
            $search = request()->search ? request()->search : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            // After discussion with munaim, 'All' not be shown here because by default all customers data is shown
            $showAll = false;
            return response()->json($this->paymentReceivedService->getDropDownContacts('payment_receive',$view,$page,$search,$contactId,$invoiceNo,$showAll));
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
     * get edit data for advance payment record
     * api: get/ advancepayment/{payment_no}/create/refund
     *
     * @param $payment_no
     * @return \Illuminate\Http\JsonResponse
     */
    public function createRefund($payment_no)
    {
        try {
            return response()->json($this->paymentReceivedService->createRefundData($payment_no));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
