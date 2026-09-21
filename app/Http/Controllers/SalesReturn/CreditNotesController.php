<?php

namespace App\Http\Controllers\SalesReturn;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Http\Requests\CreditNote\CreditNotesBulkDeleteRequest;
use App\Http\Requests\CreditNote\CreditNotesBulkMarkAsConfirmedRequest;
use App\Http\Requests\CreditNote\CreditNotesCreateRequest;
use App\Http\Requests\CreditNote\CreditNotesUpdateRequest;
use App\Http\Requests\ExportCurrentViewRequest;
use App\Http\Requests\ExportRequest;
use App\Http\Requests\NotesUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Models\SalesReturn\CreditNotes;
use App\Services\AttachmentService;
use App\Services\ContactAddressService;
use App\Services\SalesReturn\CreditNotesImportExportService;
use App\Services\SalesReturn\CreditNotesService;
use App\Traits\AttachmentLimitTrait;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreditNotesController extends Controller
{
    use AttachmentLimitTrait;
    private $creditNotesService;
    private $contactAddressService;
    private $creditNotesImportExportService;
    protected $attachmentService;

    /**
     * CreditNotesController constructor
     */
    public function __construct()
    {
        $this->creditNotesService = new CreditNotesService;
        $this->contactAddressService = new ContactAddressService;
        $this->creditNotesImportExportService = new CreditNotesImportExportService();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * get return receives create data
     * api: get/ creditnote/create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->creditNotesService->getCreateData());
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
     * store credit Notes data
     * api: post/ creditnote
     *
     * @return JsonResponse
     */
    public function store(CreditNotesCreateRequest $request)
    {
        try {
            $creditNote = $this->creditNotesService->store($request->all());
            return response()->json(["message" => "Credit Note created successfully.", "data" => $creditNote]);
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
     * get credit Notes list
     * api: get/ creditnote
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (int)request()->view ?: null;
            $page = request()->page ? request()->page : 1;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $status = request()->status ?: 'all';
            $sortBy = request()->sort_by ? (request()->sort_by == 'display_name' ? 'contacts.display_name' : request()->sort_by) : 'created_at';
            $search = request()->search ? request()->search : null;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            $resolution = request()->resolution;
            $date_range = request()->date_range ?: null;
            $isApplied = request()->is_applied;
            $fromDashboard = request()->dashboard ? request()->dashboard : false;
            return response()->json($this->creditNotesService->list($status, $sortBy, $orderBy, $view, $page, $resolution, $search, $start, $end, $contact, $date_range, $isApplied, $fromDashboard));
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
     * get credit Notes utilize on invoices list
     * api: get/ creditnotes/{id}/utilizaecredits
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function utilizeCreditsList($id)
    {
        try {
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $sortBy = request()->sort_by ?: 'credit_utilize_date';
            return response()->json($this->creditNotesService->utilizeCreditonInvoicesList($id,$sortBy,$orderBy));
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
     * get data for credit Notes create item list
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function getCreditNotesItemList($id)
    {
        try {
            return response()->json($this->creditNotesService->getCreditNotesItemList($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }*/

    /**
     * get data for credit Notes edit
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->creditNotesService->getEditData($id));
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
     * get salesorder details
     * api: get/ creditnote/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->creditNotesService->show($id));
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
     * credit Notes update
     * api: put/ creditnote/{id}
     *
     * @param CreditNotesUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function update(CreditNotesUpdateRequest $request, $id)
    {
        try {
            //$this->creditNotesService->update($request->all(), $id);
            return response()->json(["data"=>$this->creditNotesService->update($request->all(), $id),"message" => "Credit Note updated successfully."]);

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
     * delete sales return
     * api: delete/ creditnote/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->creditNotesService->destroy((int)$id);
            return response()->json(['message' => 'Credit Note deleted successfully.']);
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
     * credit Notes bulk delete
     * api: delete/ creditnote
     *
     * @param CreditNotesBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(CreditNotesBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->creditNotesService->bulkDestroy($request->all()));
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
     * credit Notes mark as void
     * api: put/ creditnote/{id}/void
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsVoid($id)
    {
        try {
            $this->creditNotesService->markAsVoid($id);
            return response()->json(["message" => "Credit Note mark as void successfully."]);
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
     * Credit Notes mark as draft
     * api: put/ creditnotes/{id}/draft
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsDraft($id)
    {
        try {
            $this->creditNotesService->markAsDraft($id);
            return response()->json(["message" => "Credit Note mark as draft successfully."]);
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
     * credit Notes mark as confirmed
     * api: put/ creditnote/{id}/confirmed
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsConfirmed($id)
    {
        try {
            $this->creditNotesService->markAsConfirmed($id);
            return response()->json(["message" => "credit Note mark as open successfully."]);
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
     * credit Notes bulk mark as confirmed
     * api: put/ creditnote/confirmed
     *
     * @param CreditNotesBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsConfirmed(CreditNotesBulkMarkAsConfirmedRequest $request)
    {
        try {
            return response()->json($this->creditNotesService->bulkMarkAsConfirmed($request->all()));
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
     * get credit Notes dropship items
     * api: get/ creditnote/dropship
     *
     * @param CreditNotesBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    /*public function dropshipItems(Request $request)
    {
        try {
            return response()->json($this->creditNotesService->dropshipItems($request->all()));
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
    }*/

    /**
     * get credit Notes backorder items
     *
     * @param Request $request
     * api: get/ creditnote/backorder
     */
    /*public function backorderItems(Request $request)
    {
        try {
            return $this->creditNotesService->backorderItems($request->all());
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
    }*/

    /**
     * get credit Notes clone data
     *
     * @param integer $id
     * @return void
     */
    /*public function clone($id)
    {
        try {
            return $this->creditNotesService->clone($id);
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
    }*/

    /**
     * PDF generate
     *
     * @param integer $salesReturnId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $salesReturnId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->creditNotesService->pdf($salesReturnId, 'pdf')));
            }else{
                return response()->json(base64_encode($this->creditNotesService->pdf($salesReturnId, 'pdf')));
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
    public function pdfMobile($salesReturnId)
    {
        try {

            return response()->json($this->creditNotesService->pdfMobile($salesReturnId));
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
            return response()->json($this->creditNotesService->pdfMobileDelete($id, $folderdate));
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
     * @param integer $salesReturnId
     * @return JsonResponse
     */
    public function print($salesReturnId)
    {
        try {
            return response()->json($this->creditNotesService->pdf($salesReturnId,'print'));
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
     * @param integer $id
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($id)
    {
        try {
            return response()->json($this->creditNotesService->readyMail($id));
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
     * @param integer $id
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $id)
    {
        try {
            $this->creditNotesService->sendMail(
                $id,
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
     * credit Notes invoice list
     * api: get/ creditnote/{id}/invoices
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function salesReturnInvoiceList($id)
    {
        try {
            return response()->json($this->creditNotesService->salesReturnInvoiceList($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }*/

    /**
     * credit Notes package list
     * api: get/ creditnote/{id}/packages
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function salesReturnPackageList($id)
    {
        try {
            return response()->json($this->creditNotesService->salesReturnPackageList($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }*/

    /**
     * credit Notes item previous sold price
     * api: get/ creditnote/previoussoldprice
     *
     *
     * @return JsonResponse
     */
    /*public function previousSoldPrice()
    {
        try {
            $customerId = (int)request()->customer_id ?: null;
            $itemId = (int)request()->item_id ?: null;
            return response()->json($this->creditNotesService->previousSoldPrice($customerId, $itemId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }*/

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

    public function export(ExportRequest $request){
        try {
            return response()->json(
                $this->creditNotesImportExportService->export(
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

    public function exportSelected(ExportCurrentViewRequest $request){
        try {
            return response()->json(
                $this->creditNotesImportExportService->exportCurrentView(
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
     * Update an Customer note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateCustomerNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->creditNotesService->updateCustomerNote($request->all(), (int)$id);
            return response()->json([
                "message" => "Customer note updated successfully."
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
     * Create new Item attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $countAttachments = $this->checkAttachmentLimit($subjectId, 'credit-notes', request()->get('_current_user')->current_organization_id);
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
//            $creditNote = CreditNotes::where('id',$subjectId)->first();
//            if(config('constants.IMS_DATA_EDIT') == false) {
//              if($creditNote->platform_type == 'ims'){
//                 abort(403,"you cannot upload attachment against IMS Credit Note");
//              }
//            }
            return response()->json([
                'message' => 'Attachment uploaded successfully.',
                'data' => $this->attachmentService->store([$file], $subjectId, 'credit-notes', $name)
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
     * download Item attachment
     * api: get/ items/{attachment_id}/download-attachment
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
     * download Item attachment
     * api: get/ items/{item_id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'credit-notes'));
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
     * delete Item attachment
     * api: delete/ Item/attachment/{attachment_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Credit Note Attachment deleted successfully.']);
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
     * api: delete/ items/attachment/delete_all/{item_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'credit-notes');
            return response()->json(['message' => 'Item all attachments deleted successfully.']);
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
            return response()->json($this->creditNotesService->getDropDownContacts('credit-notes',$view,$page,$search,$contactId));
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
