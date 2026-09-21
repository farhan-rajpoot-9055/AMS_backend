<?php

namespace App\Http\Controllers\Bill;

use App\Http\Controllers\Controller;
use App\Http\Requests\NotesUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Services\AttachmentService;
use App\Http\Requests\Bill\BillBulkDeleteRequest;
use App\Http\Requests\Bill\ConvertToBillFormRequest;
use App\Http\Requests\Bill\StoreBillFormRequest;
use App\Http\Requests\Bill\UpdateBillFormRequest;
use App\Http\Requests\ExportCurrentViewRequest;
use App\Http\Requests\ExportRequest;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Services\Bill\BillService;
use App\Services\CheckLimitService;
use App\Services\Bill\BillImportExportService;
use App\Traits\AttachmentLimitTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\JsonResponse;
use Exception;
use PDOException;

class BillController extends Controller
{
    use AttachmentLimitTrait;
    /**
     * @var BillService
     */
    private $billService;
    private $billImportExportService;
    protected $attachmentService;

    /**
     * @var checkLimitService
     */
    private $checkLimitService;

    /**
     * BillController constructor.
     */
    public function __construct()
    {
        $this->billService = new BillService();
        $this->checkLimitService = new CheckLimitService();
        $this->attachmentService = new AttachmentService();
        $this->billImportExportService = new BillImportExportService();

    }

    /**
     * Get list of bills
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $view = (int)$request->input('view') ?: null;
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $status = strtolower($request->status) ?: 'all';
            $page = ($request->input('page')) ? $request->input('page') : 1;
            $search = $request->input('search') ? $request->input('search') : null;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            $resolution = request()->resolution;
            $date_range = request()->date_range ?: null;
            $isApplied = request()->is_applied;
            return response()->json($this->billService->list($sortBy, $orderBy, $status, (int)$page, $view, $search,$start,$end, $contact, $resolution, $date_range, $isApplied));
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
     * Get purchase order bills
     *
     * @param integer $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPurchaseOrderBills($purchaseOrderId)
    {
        try {
            return response()->json($this->billService->getPurchaseOrderBills($purchaseOrderId));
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
     * Fetch bill item details
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($billId)
    {
        try {
            return response()->json($this->billService->show($billId));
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
     * Returns create data for bill create
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request)
    {
        try {
            //For Books only
            $status = $this->checkBillLimits('create');
            $status['status'] = true;
            if($status['status']) {
                $contactId = (isset($request->contactId) && $request->contactId) ? $request->contactId : null;
                return response()->json($request->purchase_order_id ?
                    $this->billService->getPurchaseOrderBillCreateData($request->purchase_order_id) :
                    $this->billService->getCreateData($contactId)
                );
            } else {
                return response()->json($status, 400);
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
     * Returns list of billable issued purchase orders for a specified vendor_id
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function billableIssuedPurchaseOrders($vendorId)
    {
        try {
            return response()->json($this->billService->getBillableIssuedPurchaseOrders($vendorId));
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
     * Bill store unreceived
     *
     * @param StoreBillFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function billStoreUnreceived(StoreBillFormRequest $request)
    {
        try {
            // For  Books Only
            $status = $this->checkBillLimits('store');
            $status['status'] = true;
            if($status['status']) {
                return response()->json([
                    'message' => 'Bill created successfully.',
                    'data' => $this->billService->billStoreUnreceived($request->all())
                ], 201);
            } else {
                return response()->json($status, 400);
            }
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
     * Returns data required to convert a receive to bill
     *
     * @param integer $receiveId
     * @return \Illuminate\Http\JsonResponse
     */
    public function convertReceiveToBillCreateData($receiveId)
    {
        try {
            return response()->json($this->billService->convertReceiveToBillCreateData($receiveId));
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
     * Convert purchase order receive to bill
     *
     * @param ConvertToBillFormRequest $request
     * @param $receiveId
     * @return \Illuminate\Http\JsonResponse
     */
    public function purchaseOrderBillStoreReceived(ConvertToBillFormRequest $request, $receiveId)
    {
        try {
            $status = $this->checkBillLimits('store');
            if($status['status']) {
                return response()->json([
                    'message' => 'Bill created from this receive successfully.',
                    'data' => $this->billService->purchaseOrderBillStoreReceived($request->all(), $receiveId)], 201);
            } else {
                return response()->json($status, 400);
            }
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
     * Fetches bill create data
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($billId)
    {
        try {
            return response()->json($this->billService->getEditData($billId));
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
     * Updates a particular bill
     *
     * @param UpdateBillFormRequest $request
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateBillFormRequest $request, $billId)
    {
        try {
            return response()->json(['message' => 'Bill updated successfully.', 'data' => $this->billService->update($request->all(), $billId)], 201);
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
     * Deletes a particular bill
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($billId)
    {
        try {
            $this->billService->destroy((int)$billId);
            return response()->json(['message' => 'Bill deleted successfully.'], 200);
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
     * Bill bulk delete
     *
     * @param BillBulkDeleteRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bulkDestroy(BillBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->billService->bulkDestroy($request->ids));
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
     * @param integer $billId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $billId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->billService->pdf($billId,'pdf')));
            }else{
                return response()->json(base64_encode($this->billService->pdf($billId,'pdf')));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
    /**
     * PDF generate and store Jpg
     *
     * @param integer $billId
     * @return JsonResponse
     */
    public function pdfMobile($billId)
    {
        try {

            return response()->json($this->billService->pdfMobile($billId));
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
            return response()->json($this->billService->pdfMobileDelete($id, $folderdate));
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
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function print($billId)
    {
        try {
            return response()->json($this->billService->pdf($billId, 'print'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Mark a bill as open
     *
     * @param $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsOpen($billId)
    {
        try {
            $this->billService->markAsOpen((int) $billId);
            return response()->json(["message" => "Marked as open."]);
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
     * Mark a bill as void
     *
     * @param $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsVoid($billId)
    {
        try {
            $this->billService->markAsVoid((int) $billId);
            return response()->json(["message" => "Marked as void."]);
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
     * Converts void bill to draft
     *
     * @param $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function convertToDraft($billId)
    {
        try {
            $this->billService->convertToDraft((int) $billId);
            return response()->json(["message" => "Converted to draft."]);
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
     * Activity logs for bill
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function billActivityLogById($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            return response()->json($this->billService->billActivityLogById((int) $id, $sortBy, $orderBy));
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
     * Export bills
     *
     * @param ExportRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function export(ExportRequest $request)
    {
        try {
            return response()->json(
                $this->billImportExportService->export(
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

    /**
     * Export selected bills
     *
     * @param ExportCurrentViewRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportSelected(ExportCurrentViewRequest $request)
    {
        try {
            return response()->json(
                $this->billImportExportService->exportSelected($request->input('ids'))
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

    public function checkBillLimits ($type)
    {
        $status = $this->checkLimitService->checkLimit('bill', $type);
        return $status;
    }

    /**
     * Create new bill attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $countAttachments = $this->checkAttachmentLimit($subjectId, 'bill', request()->get('_current_user')->current_organization_id);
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
                'data' => $this->attachmentService->store([$file], $subjectId, 'bill', $name)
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
     * download bill attachment
     * api: get/ bills/{id}/download-attachment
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
     * download bills attachment
     * api: get/ bills/{id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'bill'));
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
     * delete bills attachment
     * api: delete/ bills/attachment/{id}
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
     * delete bills all attachment
     * api: delete/ bills/attachment/delete_all/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'bill');
            return response()->json(['message' => 'All attachments deleted successfully.']);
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

            return response()->json($this->billService->getDropDownContacts('bills',$view,$page,$search,$contactId));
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
            return response()->json($this->billService->getDropDownItems($view,$page,$search,$itemIds));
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
    public function updateBillNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->billService->updateBillNote($request->all(), (int)$id);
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

    /**
     * Get vendor unpaid bills
     * @param integer $id
     *
     * @return JsonResponse
     */
    public function getVendorUnpaidBills($id){
        try {
            return response()->json($this->billService->getVendorUnpaidBills($id));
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
     * @param integer $billId
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($billId)
    {
        try {
            return response()->json($this->billService->readyMail($billId));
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
     * @param integer $billId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $billId)
    {
        try {
            $this->billService->sendMail(
                $billId,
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
     * get Bill clone data
     *
     * @param integer $id
     * @return mixed
     */
    public function clone($id)
    {
        try {
            return $this->billService->clone($id);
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
