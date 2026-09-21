<?php

namespace App\Http\Controllers\Estimates;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Http\Requests\Estimates\EstimatesBulkDeleteRequest;
use App\Http\Requests\Estimates\EstimatesBulkMarkAsConfirmedRequest;
use App\Http\Requests\Estimates\EstimatesCreateRequest;
use App\Http\Requests\Estimates\EstimatesExportCurrentViewRequest;
use App\Http\Requests\Estimates\EstimatesUpdateRequest;
use App\Http\Requests\NotesUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Models\Estimates\Estimates;
use App\Services\AttachmentService;
use App\Services\ContactAddressService;
use App\Services\ContactService;
use App\Services\Estimates\EstimatesService;
use App\Traits\AttachmentLimitTrait;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Services\Estimates\EstimatesImportExportService;
use App\Http\Requests\Estimates\EstimatesExportRequest;
use Imagick;
use Illuminate\Support\Facades\File;
class EstimatesController extends Controller
{
    use AttachmentLimitTrait;
    private $EstimatesService;
    private $contactAddressService;
    private $EstimatesImportExportService;
    private $contactService;
    protected $attachmentService;

    /**
     * EstimatesController constructor
     */
    public function __construct()
    {
        $this->EstimatesService = new EstimatesService;
        $this->contactAddressService = new ContactAddressService;
        $this->contactService = new ContactService();
        $this->EstimatesImportExportService = new EstimatesImportExportService;
        $this->attachmentService = new AttachmentService();
    }

    /**
     * get estimates create data
     * api: get/ Estimates/create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->EstimatesService->getCreateData());
        } catch (HttpException  $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * store estimates data
     * api: post/ Estimates
     *
     * @return JsonResponse
     */
    public function store(EstimatesCreateRequest $request)
    {
        try {
//            return $request->all();
            $Estimates = $this->EstimatesService->store($request->all());
            if(isset($request->is_cloned) && $request->is_cloned== true){
                $message = "Estimates Cloned successfully.";
            }else{
                $message = "Estimates created successfully.";
            }
            return response()->json(["message" =>$message, "data" => $Estimates]);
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
     * get estimates list
     * api: get/ Estimatess
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (int)request()->view ?: null;
            $page = (int)request()->page ?: 1;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $status = request()->status ?: 'all';
            $date_range = request()->date_range ?: null;
            $screenResolution = request()->resolution;
            //$sortBy = request()->sort_by ? (request()->sort_by == 'display_name' ? 'contacts.display_name' : request()->sort_by) : 'created_at';
            $sortBy = request()->sort_by ? request()->sort_by : 'created_at';
            $search = request()->search ? request()->search : null;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            $isApplied = request()->is_applied;
            return response()->json($this->EstimatesService->list($status, $date_range, $sortBy, $orderBy, $view, $page, $search, $start, $end, $contact, $screenResolution, $isApplied));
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
     * get data for estimates create item list
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function getEstimatesItemList($id)
    {
        try {
            return response()->json($this->EstimatesService->getEstimatesItemList($id));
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
     * get data for estimates edit
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->EstimatesService->getEditData($id));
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
     * get estimates details
     * api: get/ Estimatess/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->EstimatesService->show($id));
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
     * sales order update
     * api: put/ estimates/{id}
     *
     * @param estimatesUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function update(EstimatesUpdateRequest $request, $id)
    {
        try {
            $this->EstimatesService->update($request->all(), $id);
            return response()->json(["message" => "Estimates updated successfully."]);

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
     * Update an estimate note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateEstimateNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->EstimatesService->updateEstimateNote($request->all(), (int)$id);
            return response()->json([
                "message" => "Estimate note updated successfully."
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
     * Update an estimate terms and conditions
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateEstimateTermsAndConditions(Request $request, $id)
    {
        try {
            $this->EstimatesService->updateEstimateTermsAndConditions($request->all(), (int)$id);
            return response()->json([
                "message" => "estimate terms and conditions updated successfully."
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
     * delete Estimates
     * api: delete/ Estimatess/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->EstimatesService->destroy((int)$id);
            return response()->json(['message' => 'Estimates deleted successfully.']);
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
     * Estimates bulk delete
     * api: delete/ Estimatess
     *
     * @param EstimatesBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(EstimatesBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->EstimatesService->bulkDestroy($request->all()));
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
     * Estimates mark as sent
     * api: put/ Estimates/{id}/sent
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsSent($id)
    {
        try {
            $this->EstimatesService->changeStatus($id, 'sent');
            return response()->json(["message" => "Estimates mark as sent successfully."]);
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
     * sales order mark as expired
     * api: put/ estimatess/{id}/expired
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsExpired($id)
    {
        try {
            $this->EstimatesService->changeStatus($id, 'expired');
            return response()->json(["message" => "Estimate mark as Expired successfully."]);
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
     * sales order mark as ccepted
     * api: put/ estimates/{id}/ccepted
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsAccepted($id)
    {
        try {
            $this->EstimatesService->changeStatus($id, 'accepted');
            return response()->json(["message" => "Estimate mark as Accepted successfully."]);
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
     * sales order mark as reject
     * api: put/ estimates/{id}/reject
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsRejected($id)
    {
        try {
            $this->EstimatesService->changeStatus($id, 'rejected');
            return response()->json(["message" => "Estimate mark as Reject successfully."]);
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


//    /**
//     * Change Estimate Status
//     * api: put/ Estimates/{id}/{status}
//     *
//     * @param integer $id
//     * @return JsonResponse
//     */
//    public function changeStatus($id, $status)
//    {
//        try {
//            // Validate the id and status
//            if (!is_numeric($id)) {
//                return response()->json(['message' => 'Invalid id. The id must be an integer.'], 422);
//            }
//
//            if (!preg_match('/^[A-Za-z]+$/', $status)) {
//                return response()->json(['message' => 'Invalid status. The status must be a string.'], 422);
//            }
//            $status = request()->status;
//            $this->EstimatesService->changeStatus($id, $status);
//            return response()->json(['message' => 'Estimates mark as '.$status.' successfully.']);
//        } catch (HttpException $e) {
//            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
//        } catch (PDOException $e) {
//            DB::rollBack();
//            if (config('app.debug')) {
//                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
//            }
//            return response()->json(["message" => "Oops! Something went wrong."], 500);
//        } catch (Exception $e) {
//            if (config('app.debug')) {
//                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
//            }
//            return response()->json(["message" => "Oops! Something went wrong."], 500);
//        }
//    }

    /**
     * sales order bulk mark as confirmed
     * api: put/ Estimatess/confirmed
     *
     * @param EstimatesBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsConfirmed(EstimatesBulkMarkAsConfirmedRequest $request)
    {
        try {
            return response()->json($this->EstimatesService->bulkMarkAsConfirmed($request->all()));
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
     * get sales order dropship items
     * api: get/ Estimatess/dropship
     *
     * @param EstimatesBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function dropshipItems(Request $request)
    {
        try {
            return response()->json($this->EstimatesService->dropshipItems($request->all()));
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
     * get sales order backorder items
     *
     * @param Request $request
     * api: get/ Estimatess/backorder
     */
    public function backorderItems(Request $request)
    {
        try {
            return $this->EstimatesService->backorderItems($request->all());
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
     * get sales order clone data
     *
     * @param integer $id
     * @return void
     */
    public function clone($id)
    {
        try {
            return $this->EstimatesService->clone($id);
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

    /**
     * PDF generate
     *
     * @param integer $EstimatesId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $EstimatesId)
    {

        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->EstimatesService->pdf($EstimatesId)));

            }else{
                return response()->json(base64_encode($this->EstimatesService->pdf($EstimatesId)));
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
     * @param integer $EstimatesId
     * @param Request $request2
     * @return JsonResponse
     */
    public function pdfMobile(Request $request, $EstimatesId)
    {
        try {

            return response()->json($this->EstimatesService->pdfMobile($EstimatesId));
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
     * @param integer $EstimatesId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdfMobileDelete($orderid, $folderdate)
    {
        try {
            return response()->json($this->EstimatesService->pdfMobileDelete($orderid, $folderdate));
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
     * @param integer $EstimatesId
     * @return JsonResponse
     */
    public function print($EstimatesId)
    {
        try {

            return response()->json($this->EstimatesService->print($EstimatesId));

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
     * @param integer $EstimatesId
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($EstimatesId)
    {
        try {
            return response()->json($this->EstimatesService->readyMail($EstimatesId));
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
     * Sent mail
     *
     * @param SendMailRequest $request
     * @param integer $EstimatesId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $EstimatesId)
    {
        try {
            $this->EstimatesService->sendMail(
                $EstimatesId,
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
     * sales order invoice list
     * api: get/ Estimatess/{id}/invoices
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function EstimatesInvoiceList($id)
    {
        try {
            return response()->json($this->EstimatesService->EstimatesInvoiceList($id));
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
     * sales order package list
     * api: get/ Estimatess/{id}/packages
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function EstimatesPackageList($id)
    {
        try {
            return response()->json($this->EstimatesService->EstimatesPackageList($id));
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
     * sales order Sales Return list
     * api: get/ Estimatess/{id}/salesreturn
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function EstimatesSalesReturnList($id)
    {
        try {
            return response()->json($this->EstimatesService->EstimatesSalesReturnList($id));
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
     * stimates item previous sold price
     * api: get/ estimates/previoussoldprice
     *
     *
     * @return JsonResponse
     */
    public function previousSoldPrice()
    {
        try {
            $customerId = (int)request()->customer_id ?: null;
            $itemId = (int)request()->item_id ?: null;
            $objectType = request()->object ?: null;
            $objectId = request()->object_id ?: null;
            return response()->json($this->EstimatesService->previousSoldPrice($customerId, $itemId, $objectType, $objectId));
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
     * estimates item previous sold price
     * api: post/ estimates/previoussoldprice
     *
     *
     * @return JsonResponse
     */
    public function previousSoldPricePost( Request $request )
    {
        try {
            $customerId = $request->input('customer_id') ?: null;
            $itemId = $request->input('item_id') ?: null;
            $objectType = $request->input('object') ?: null;
            $objectId = $request->input('object_id') ?: null;
            return response()->json($this->EstimatesService->previousSoldPricePost($customerId, $itemId, $objectType, $objectId));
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
            return response()->json($this->EstimatesService->getDropDownContacts('estimate',$view,$page,$search,$contactId));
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
            return response()->json($this->EstimatesService->getDropDownItems($view,$page,$search,$itemId));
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
     * Get contact addresses for a contact
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function contactAddressList($contactId)
    {
        try {
            return response()->json($this->contactAddressService->list((int)$contactId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function export( EstimatesExportRequest $request)
    {
        try {
            return response()->json(
                $this->EstimatesImportExportService->export(
                    strtolower($request->input('status')),
                    $request->input('starting_date'),
                    $request->input('ending_date')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    public function exportCurrentView( EstimatesExportCurrentViewRequest $request)
    {
        try {
            return response()->json(
                $this->EstimatesImportExportService->exportCurrentView(
                    $request->input('estimates_ids')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    public function importHeader(ItemImportHeaderRequest $request)
    {
        try {
            return response()->json($this->EstimatesImportExportService->importHeader($request->file('file')));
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
     * Create new estimates attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $countAttachments = $this->checkAttachmentLimit($subjectId, 'estimates', request()->get('_current_user')->current_organization_id);
            if(!$countAttachments['status']){
                abort(403,$countAttachments['message']);
            }
            $files = $request->input('files');
            $name = ($request->input('name'))  ? $request->input('name') : null;
            $size = filesize($files[0]);
            $file_original_name = $files[0]->getClientOriginalName();
            $estimate= Estimates::where('id',$subjectId)->first();
            $file = [
                'file' => $files[0],
                'size' => $size,
                'name' => $file_original_name
              ];
            if(config('constants.IMS_DATA_EDIT') == false) {
                if ($estimate->platform_type == 'ims') {
                    abort(403, "you cannot upload attachment against IMS Estimate");
                }
            }
            return response()->json([
                'message' => 'Attachment uploaded successfully.',
                'data' => $this->attachmentService->store([$file], $subjectId, 'estimates', $name)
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
     * download estimates attachment
     * api: get/ estimates/{attachment_id}/download-attachment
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
     * download estimates attachment
     * api: get/ estimates/{estimate_id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'estimates'));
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
     * delete estimates attachment
     * api: delete/ estimates/attachment/{attachment_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Estimate Attachment deleted successfully.']);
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
     * delete estimates all attachment
     * api: delete/ estimates/attachment/delete_all/{estimate_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'estimates');
            return response()->json(['message' => 'Estimates all attachments deleted successfully.']);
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
     * Invoice Credit Notes list
     * api: get/ invoices/{id}/creditnotes
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function EstimateInvoicesList($id)
    {
        try {
            return response()->json($this->EstimatesService->EstimateInvoicesList($id));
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
