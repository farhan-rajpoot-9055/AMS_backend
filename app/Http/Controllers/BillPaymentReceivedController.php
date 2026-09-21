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
use App\Services\BillPaymentReceivedService;
use App\Services\PaymentReceivedService;
use App\Traits\AttachmentLimitTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Services\AttachmentService;

class BillPaymentReceivedController extends Controller
{
    use AttachmentLimitTrait;
    protected $billPaymentReceivedService;
    protected $attachmentService;

    /**
     * invoiceController constractor
     */
    public function __construct()
    {
        $this->billPaymentReceivedService = new BillPaymentReceivedService();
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
            $sortBy = request()->sort_by ?: 'payment_date';
            $search = request()->search ? request()->search : null;
            $page = request()->page ? request()->page : 1;
            $resolution = request()->resolution;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $date_range = request()->date_range ?: null;
            $filter = request()->filter ? request()->filter : null;
            $isApplied = request()->is_applied;
            $contactId = isset(request()->contactId) ? request()->contactId : null;
            return response()->json($this->billPaymentReceivedService->list($filter, $sortBy, $orderBy, $page, $view,
                $search, $resolution, $start, $end, $date_range, $isApplied, $contactId));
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
     * Returns the payment received record details
     *
     * @param $payment_no
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($payment_no)
    {
        try {
            return response()->json($this->billPaymentReceivedService->show($payment_no));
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
    public function Pdf(Request $request, $payment_no)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->billPaymentReceivedService->pdf($payment_no)));
            }else{
                return response()->json(base64_encode($this->billPaymentReceivedService->pdf($payment_no)));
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
     * delete invoice advance payment record
     * api: delete/ advancepayment/{id}
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->billPaymentReceivedService->destroy((int)$id);
            return response()->json(['message' => 'Payment record deleted successfully.']);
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
            return response()->json($this->billPaymentReceivedService->bulkDestroy($request->all()));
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
    public function readyMail($payment_no)
    {
        try {
            return response()->json($this->billPaymentReceivedService->readyMail($payment_no));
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
    public function sendMail(SendMailRequest $request, $payment_no)
    {
        try {
            $this->billPaymentReceivedService->sendMail(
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
    public function ActivityLog($id,$type)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            return response()->json($this->billPaymentReceivedService->ActivityLog((int) $id,$type, $sortBy,$orderBy));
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
            $module = ($request->input('module'))  ? $request->input('module') : 'bill_payments';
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
        $model_val = Attachment::where(['subject_id' => $id])->first();
        if($model_val){
            $model = $model_val->model;
        }else{
            $model = NULL;
        }
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id,'bill_payments'));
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
     * Update an invoice note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateBillPaymentNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->billPaymentReceivedService->updateBillPaymentNote($request->all(), (int)$id);
            return response()->json([
                "message" => "Bill note updated successfully."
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
}
