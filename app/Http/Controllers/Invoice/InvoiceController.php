<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Http\Requests\ExportCurrentViewRequest;
use App\Http\Requests\ExportRequest;
use App\Http\Requests\Invoice\InvoiceBulkDeleteRequest;
use App\Http\Requests\Invoice\InvoiceBulkMarkAsSentRequest;
use App\Http\Requests\Invoice\InvoiceBulkMarkAsVoidRequest;
use App\Http\Requests\Invoice\InvoiceCreateRequest;
use App\Http\Requests\Invoice\InvoiceUpdateRequest;
use App\Http\Requests\NotesUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Services\AttachmentService;
use App\Services\CheckLimitService;
use App\Services\Invoice\InvoiceImportExportService;
use App\Services\Invoice\InvoiceService;
use App\Traits\AttachmentLimitTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Http\JsonResponse;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InvoiceController extends Controller
{
    use AttachmentLimitTrait;
    protected $invoiceService;
    protected $invoiceExportImportService;
    protected $attachmentService;
    /**
     * @var checkLimitService
     */
    private $checkLimitService;

    /**
     * invoiceController constructor
     */
    public function __construct()
    {
        $this->invoiceService = new InvoiceService;
        $this->invoiceExportImportService = new InvoiceImportExportService();
        $this->checkLimitService = new CheckLimitService();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * get invoice list
     * api: get/ invoices
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (request()->view) ? (int)request()->view : null;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $status = request()->status ?: 'all';
            $sortBy = request()->sort_by ?: 'created_at';
            //if($sortBy == 'display_name'){ $sortBy =  'contacts.display_name'; }
            $search = request()->search ? request()->search : null;
            $page = request()->page ? request()->page : 1;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            $screenResolution = request()->resolution;
            $date_range = request()->date_range ?: null;
            $isApplied = request()->is_applied;
            return response()->json($this->invoiceService->list($status, $sortBy, $orderBy, $page, $view, $search, $start,$end, $contactId, $screenResolution, $date_range, $isApplied));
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
     * get invoice create data
     * api: get/ invoice/create
     *
     * @return JsonResponse
     */
    public function create(Request $request)
    {
        try {
            $status = $this->checkInvoiceLimits('create');
            if($status['status']) {
                return response()->json(
                    (isset($request->estimate_id) && $request->estimate_id != null) ? $this->invoiceService->getEstimateInvoiceCreateData($request->estimate_id) :
                        ((isset($request->sales_order_id) && $request->sales_order_id != null) ? $this->invoiceService->getSalesOrderInvoiceCreateData($request->sales_order_id):
                        $this->invoiceService->getCreateData())
                );
            } else {
                return response()->json($status, 400);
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
     * get invoice details
     * api: get/ invoices/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->invoiceService->show($id));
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
     * get data for sales order edit
     * api: put/ invoices/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->invoiceService->getEditData($id));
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
     * invoice update
     * api: put/ invoices/{id}
     *
     * @param InvoiceUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function update(InvoiceUpdateRequest $request, $id)
    {
        try {
            $inv = $this->invoiceService->update($request->all(), $id);
            return response()->json(["message" => "Invoice updated successfully.", 'data' => $inv]);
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
     * delete invoice
     * api: delete/ invoices/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->invoiceService->destroy((int)$id);
            return response()->json(['message' => 'Invoice deleted successfully.']);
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
     * invoice bulk delete
     * api: delete/ invoices
     *
     * @param InvoiceBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(InvoiceBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->invoiceService->bulkDestroy($request->all()));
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
     * Update an invoice note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateInvoiceNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->invoiceService->updateInvoiceNote($request->all(), (int)$id);
            return response()->json([
                "message" => "Invoice note updated successfully."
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
     * invoice mark as void
     * api: put/ invoices/{id}/void
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsVoid($id)
    {
        try {
            $this->invoiceService->markAsVoid($id);
            return response()->json(["message" => "Successfully marked invoice as void."]);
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
     * invoice mark as sent
     * api: put/ invoices/{id}/sent
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsSent($id)
    {
        try {
            $this->invoiceService->marAsSent($id);
            return response()->json(["message" => "Invoice mark as sent successfully."]);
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
     * invoice bulk mark as void
     * api: put/ invoices/void
     *
     * @param InvoiceBulkMarkAsVoidRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsVoid(InvoiceBulkMarkAsVoidRequest $request)
    {
        try {
            return response()->json($this->invoiceService->bulkMarkAsVoid($request->all()));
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
     * invoice bulk mark as sent
     * api: put/ invoices/sent
     *
     * @param InvoiceBulkMarkAsSentRequest $request
     * @return void
     */
    public function bulkMarkAsSent(InvoiceBulkMarkAsSentRequest $request)
    {
        try {
            return response()->json($this->invoiceService->bulkMarkAsSent($request->all()));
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
            $search = request()->search ? request()->search : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->invoiceService->getDropDownContacts('sales_order',$view,$page,$search,$contactId));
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
            $page = request()->page ? (int)request()->page : 1;
            $search = request()->search ? request()->search : null;
            $itemId = (isset(request()->itemId) && request()->itemId) ? request()->itemId : null;
            return response()->json($this->invoiceService->getDropDownItems($view,$page,$search,$itemId));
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
     * Returns list of invoiceable confirmed sales orders for given customer id
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getInvoiceableConfirmedSalesOrders($customerId)
    {
        try {
            return response()->json($this->invoiceService->getInvoiceableConfirmedSalesOrders($customerId));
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
     * store sales order data
     * api: post/ invoice
     *
     * @return JsonResponse
     */
    public function convertEstimateToInvoice($estimateId)
    {
        try {
            $invoice = $this->invoiceService->convertEstimateToInvoice($estimateId) ;
            return response()->json(["message" => "Invoice created successfully.", "data" => $invoice]);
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
     * store invoice data
     * api: post/ invoices
     *
     * @return JsonResponse InvoiceCreateRequest
     */
    public function store(InvoiceCreateRequest $request)
    {
        try {
           $status = $this->checkInvoiceLimits('store');
            if($status['status']) {
                $invoice = $this->invoiceService->store($request->all());
                if(isset($request->is_cloned) && $request->is_cloned== true){
                    $message = "Invoices Cloned successfully.";
                }else{
                    $message = "Invoices created successfully.";
                }
                return response()->json(["message" => $message, "data" => $invoice]);
            } else {
                return response()->json($status, 400);
            }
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

    public function paymentRecords($id)
    {
        try {
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $sortBy = request()->sort_by ?: 'created_at';
            return $this->invoiceService->paymentRecords((int)$id, $orderBy, $sortBy);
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
     * PDF generate
     *
     * @param integer $invoiceId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $invoiceId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->invoiceService->pdf($invoiceId,'pdf')));
            }else{
                return response()->json(base64_encode($this->invoiceService->pdf($invoiceId,'pdf')));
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
     * @param integer $invoiceId
     * @return JsonResponse
     */
    public function pdfMobile($invoiceId)
    {
        try {

            return response()->json($this->invoiceService->pdfMobile($invoiceId));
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
            return response()->json($this->invoiceService->pdfMobileDelete($id, $folderdate));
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
     * Print generate
     *
     * @param integer $invoiceId
     * @return JsonResponse
     */
    public function print($invoiceId)
    {
        try {
            return response()->json($this->invoiceService->pdf($invoiceId,'print'));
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
     * Ready mail
     *
     * @param integer $invoiceId
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($invoiceId)
    {
        try {
            return response()->json($this->invoiceService->readyMail($invoiceId));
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
     * Sent mail
     *
     * @param SendMailRequest $request
     * @param integer $invoiceId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $invoiceId)
    {
        try {
            $this->invoiceService->sendMail(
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

    /**
     * Activity log for invoice
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function invoiceActivityLogById($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            return response()->json($this->invoiceService->invoiceActivityLogById((int) $id, $sortBy, $orderBy));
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
     * Invoice Credit Notes list
     * api: get/ invoices/{id}/creditnotes
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function InvoiceCreditNotesList($id)
    {
      try {
        return response()->json($this->invoiceService->InvoiceCreditNotesList($id));
      } catch (HttpException $e) {
        return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
      } catch (Exception $e) {
        if (config('app.debug')) {
          return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
        }
        return response()->json(['message' => __('response.catch')], 500);
      }
    }

    public function checkInvoiceLimits ($type)
    {
        $status = $this->checkLimitService->checkLimit('invoice', $type);
        return $status;
    }

    public function export( ExportRequest $request){
        try {
            return response()->json(
                $this->invoiceExportImportService->export(
                    strtolower($request->input('status')),
                    $request->input('starting_date'),
                    $request->input('ending_date')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    public function exportCurrentView( ExportCurrentViewRequest $request){
        try {
            return response()->json(
                $this->invoiceExportImportService->exportCurrentView(
                    $request->input('ids')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Create new invoice attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $countAttachments = $this->checkAttachmentLimit($subjectId, 'invoice', request()->get('_current_user')->current_organization_id);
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
                'data' => $this->attachmentService->store([$file], $subjectId, 'invoice', $name)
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
     * download invoice attachment
     * api: get/ invoices/{id}/download-attachment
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
     * download invoice attachment
     * api: get/ invoices/{id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'invoice'));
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
     * delete invoice attachment
     * api: delete/ invoices/attachment/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Invoice attachment deleted successfully.']);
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
     * delete invoice all attachment
     * api: delete/ invoices/attachment/delete_all/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'invoice');
            return response()->json(['message' => 'Invoice all attachments deleted successfully.']);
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
     * get Invoice clone data
     *
     * @param integer $id
     * @return void
     */
    public function clone($id)
    {
        try {
            return $this->invoiceService->clone($id);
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
     * Get customer unpaid invoices
     * @param integer $id
     *
     * @return JsonResponse
     */
    public function getCustomerUnpaidInvoices($id){
        try {
            return response()->json($this->invoiceService->getUnpaidInvoices($id));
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
