<?php

namespace App\Http\Controllers\SalesReturn;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExportCurrentViewRequest;
use App\Http\Requests\ExportRequest;
use App\Http\Requests\SalesReturn\SalesReturnBulkDeleteRequest;
use App\Http\Requests\SalesReturn\SalesReturnBulkMarkAsConfirmedRequest;
use App\Http\Requests\SalesReturn\SalesReturnCreateRequest;
use App\Http\Requests\SalesReturn\SalesReturnUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Models\ActivityLog;
use App\Models\SalesReturn\ReturnReceives;
use App\Models\SalesReturn\SaleReturn;
use App\Services\ContactAddressService;
use App\Services\SalesReturn\SalesReturnImportExportService;
use App\Services\SalesReturn\SalesReturnService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SalesReturnController extends Controller
{
    private $salesReturnService;
    private $contactAddressService;
    private $salesReturnExportImportService;

    /**
     * SalesReturnController constructor
     */
    public function __construct()
    {
        $this->salesReturnService = new SalesReturnService;
        $this->contactAddressService = new ContactAddressService;
        $this->salesReturnExportImportService = new SalesReturnImportExportService;
    }

    /**
     * get sales order create data
     * api: get/ salesorders/create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->salesReturnService->getCreateData());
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
     * store sales order data
     * api: post/ salesorders
     *
     * @return JsonResponse
     */
    public function store(SalesReturnCreateRequest $request)
    {
        try {
            $salesReturn = $this->salesReturnService->store($request->all());
            return response()->json(["message" => "Sales Return created successfully.", "data" => $salesReturn]);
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
     * get sales order list
     * api: get/ salesorders
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (int)request()->view ?: null;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $filter = request()->filter ?: 'all';
            $sortBy = request()->sort_by ? (request()->sort_by == 'display_name' ? 'contacts.display_name' : request()->sort_by) : 'created_at';
            $search = request()->search ? request()->search : null;
            $page = request()->page ? request()->page : 1;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->salesReturnService->list($filter, $sortBy, $orderBy, $view, $page, $search, $start, $end, $contact));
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
     * get data for sales order create item list
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function getSalesReturnItemList($id)
    {
        try {
            return response()->json($this->salesReturnService->getSalesReturnItemList($id));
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
     * get data for sales order edit
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->salesReturnService->getEditData($id));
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
     * api: get/ salesorders/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json(['sales_return'=>$this->salesReturnService->show($id),
                'activity_log'=>$this->salesReturnService->saleReturnActivityLogById($id)]);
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
     * api: put/ salesorders/{id}
     *
     * @param SalesReturnUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function update(SalesReturnUpdateRequest $request, $id)
    {
        try {
            $this->salesReturnService->update($request->all(), $id);
            return response()->json(["message" => "Sales Return updated successfully."]);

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
     * api: delete/ salesorders/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->salesReturnService->destroy((int)$id);
            return response()->json(['message' => 'Sales Return deleted successfully.']);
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
     * sales order bulk delete
     * api: delete/ salesorders
     *
     * @param SalesReturnBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(SalesReturnBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->salesReturnService->bulkDestroy($request->all()));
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
     * sales order mark as void
     * api: put/ salesorders/{id}/void
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsVoid($id)
    {
        try {
            $this->salesReturnService->marAsVoid($id);
            return response()->json(["message" => "Sales Return mark as void successfully."]);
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
     * sales order mark as confirmed
     * api: put/ salesorders/{id}/confirmed
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsConfirmed($id)
    {
        try {
            $this->salesReturnService->markAsConfirmed($id);
            return response()->json(["message" => "Sales Return mark as confirmed successfully."]);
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
     * sales order mark as confirmed
     * api: put/ salesorders/{id}/confirmed
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function convertToDraft($id)
    {
        try {
            $this->salesReturnService->convertToDraft($id);
            return response()->json(["message" => "Sales Return mark as confirmed successfully."]);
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
     * sales order bulk mark as confirmed
     * api: put/ salesorders/confirmed
     *
     * @param SalesReturnBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsConfirmed(SalesReturnBulkMarkAsConfirmedRequest $request)
    {
        try {
            return response()->json($this->salesReturnService->bulkMarkAsConfirmed($request->all()));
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
     * api: get/ salesorders/dropship
     *
     * @param SalesReturnBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    /*public function dropshipItems(Request $request)
    {
        try {
            return response()->json($this->salesReturnService->dropshipItems($request->all()));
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
     * get sales order backorder items
     *
     * @param Request $request
     * api: get/ salesorders/backorder
     */
    /*public function backorderItems(Request $request)
    {
        try {
            return $this->salesReturnService->backorderItems($request->all());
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
     * get sales order clone data
     *
     * @param integer $id
     * @return void
     */
    /*public function clone($id)
    {
        try {
            return $this->salesReturnService->clone($id);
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
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesReturnService->pdf($salesReturnId, 'pdf')));
            }else{
                return response()->json(base64_encode($this->salesReturnService->pdf($salesReturnId, 'pdf')));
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

            return response()->json($this->salesReturnService->pdfMobile($salesReturnId));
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
            return response()->json($this->salesReturnService->pdfMobileDelete($id, $folderdate));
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
            return response()->json($this->salesReturnService->pdf($salesReturnId, 'print'));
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
     * @param integer $salesReturnId
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($salesReturnId)
    {
        try {
            return response()->json($this->salesReturnService->readyMail($salesReturnId));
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
     * @param int $salesReturnId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $salesReturnId)
    {
        try {
            $this->salesReturnService->sendMail(
                $salesReturnId,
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
     * api: get/ salesorders/{id}/invoices
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function salesReturnInvoiceList($id)
    {
        try {
            return response()->json($this->salesReturnService->salesReturnInvoiceList($id));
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
     * sales order package list
     * api: get/ salesorders/{id}/packages
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function salesReturnPackageList($id)
    {
        try {
            return response()->json($this->salesReturnService->salesReturnPackageList($id));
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
     * sales order item previous sold price
     * api: get/ salesorders/previoussoldprice
     *
     *
     * @return JsonResponse
     */
    /*public function previousSoldPrice()
    {
        try {
            $customerId = (int)request()->customer_id ?: null;
            $itemId = (int)request()->item_id ?: null;
            return response()->json($this->salesReturnService->previousSoldPrice($customerId, $itemId));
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
                $this->salesReturnExportImportService->export(
                    strtolower($request->input('filter')),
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
                $this->salesReturnExportImportService->exportCurrentView(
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
     * Activity log for sales return
     *
     * @param $id
     * @return array
     */
    public function activityLogById($id)
    {
        try {
            return response()->json($this->salesReturnService->activityLogById((int) $id));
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

}
