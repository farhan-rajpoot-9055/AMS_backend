<?php

namespace App\Http\Controllers\SalesOrder;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesOrder\SalesOrderBulkDeleteRequest;
use App\Http\Requests\SalesOrder\SalesOrderBulkMarkAsConfirmedRequest;
use App\Http\Requests\SalesOrder\SalesOrderCreateRequest;
use App\Http\Requests\SalesOrder\SalesOrderExportCurrentViewRequest;
use App\Http\Requests\SalesOrder\SalesOrderUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Services\ContactAddressService;
use App\Services\ContactService;
use App\Services\SalesOrder\SalesOrderService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Services\SalesOrder\SalesOrderImportExportService;
use App\Http\Requests\SalesOrder\SalesOrderExportRequest;
use Imagick;
use Illuminate\Support\Facades\File;
class SalesOrderController extends Controller
{
    private $salesOrderService;
    private $contactAddressService;
    private $salesOrderImportExportService;
    private $contactService;

    /**
     * SalesOrderController constructor
     */
    public function __construct()
    {
        $this->salesOrderService = new SalesOrderService;
        $this->contactAddressService = new ContactAddressService;
        $this->contactService = new ContactService();
        $this->salesOrderImportExportService = new SalesOrderImportExportService;
    }

    /**
     * get sales order create data
     * api: get/ salesorders/create
     *
     * @return JsonResponse
     */
    public function create(Request $request)
    {
        try {
            $contactId = (isset($request->contactId) && $request->contactId) ? $request->contactId : null;
            return response()->json($request->estimate_id ?
                $this->salesOrderService->getEstimateSaleOrderCreateData($request->estimate_id) :
                $this->salesOrderService->getCreateData($contactId)
            );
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
    public function store(SalesOrderCreateRequest $request)
    {
        try {
//            return $request->all();
            $salesOrder = $this->salesOrderService->store($request->all());
            return response()->json(["message" => "Sales order created successfully.", "data" => $salesOrder]);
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
     * store sales order data
     * api: post/ salesorders
     *
     * @return JsonResponse
     */
    public function convertEstimateToSaleOrder($estimateId)
    {
        // dd($estimateId);
        try {
            $salesOrder = $this->salesOrderService->convertEstimateToSaleOrder($estimateId) ;
            return response()->json(["message" => "Sales order created successfully.", "data" => $salesOrder]);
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
            $page = (int)request()->page ?: 1;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $filter = request()->filter ?: 'all';
            $resolution = request()->resolution;
            //$sortBy = request()->sort_by ? (request()->sort_by == 'display_name' ? 'contacts.display_name' : request()->sort_by) : 'created_at';
            $sortBy = request()->sort_by ? request()->sort_by : 'created_at';
            $search = request()->search ? request()->search : null;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->salesOrderService->list($filter, $sortBy, $orderBy, $view, $page, $resolution, $search, $start, $end, $contact));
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
    public function getSalesOrderItemList($id)
    {
        try {
            return response()->json($this->salesOrderService->getSalesOrderItemList($id));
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
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->salesOrderService->getEditData($id));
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
            return response()->json($this->salesOrderService->show($id));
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
     * @param SalesOrderUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function update(SalesOrderUpdateRequest $request, $id)
    {
        try {
            $this->salesOrderService->update($request->all(), $id);
            return response()->json(["message" => "Sales order updated successfully."]);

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
     * delete sales order
     * api: delete/ salesorders/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->salesOrderService->destroy((int)$id);
            return response()->json(['message' => 'Sales order deleted successfully.']);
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
     * @param SalesOrderBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(SalesOrderBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->salesOrderService->bulkDestroy($request->all()));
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
            $this->salesOrderService->marAsVoid($id);
            return response()->json(["message" => "Sales order mark as void successfully."]);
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
            $this->salesOrderService->markAsConfirmed($id);
            return response()->json(["message" => "Sales order mark as confirmed successfully."]);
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
     * @param SalesOrderBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsConfirmed(SalesOrderBulkMarkAsConfirmedRequest $request)
    {
        try {
            return response()->json($this->salesOrderService->bulkMarkAsConfirmed($request->all()));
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
     * @param SalesOrderBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function dropshipItems(Request $request)
    {
        try {
            return response()->json($this->salesOrderService->dropshipItems($request->all()));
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
     * api: get/ salesorders/backorder
     */
    public function backorderItems(Request $request)
    {
        try {
            return $this->salesOrderService->backorderItems($request->all());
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
            return $this->salesOrderService->clone($id);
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
     * @param integer $salesOrderId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $salesOrderId)
    {

        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->salesOrderService->pdf($salesOrderId)));

            }else{
                return response()->json(base64_encode($this->salesOrderService->pdf($salesOrderId)));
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
     * @param integer $salesOrderId
     * @param Request $request2
     * @return JsonResponse
     */
    public function pdfMobile(Request $request, $salesOrderId)
    {
        try {

            return response()->json($this->salesOrderService->pdfMobile($salesOrderId));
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
     * @param integer $salesOrderId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdfMobileDelete($orderid, $folderdate)
    {
        try {
            return response()->json($this->salesOrderService->pdfMobileDelete($orderid, $folderdate));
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
     * @param integer $salesOrderId
     * @return JsonResponse
     */
    public function print($salesOrderId)
    {
        try {

            return response()->json($this->salesOrderService->print($salesOrderId));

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
     * @param integer $salesOrderId
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($salesOrderId)
    {
        try {
            return response()->json($this->salesOrderService->readyMail($salesOrderId));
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
     * @param integer $salesOrderId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $salesOrderId)
    {
        try {
            $this->salesOrderService->sendMail(
                $salesOrderId,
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
    public function salesOrderInvoiceList($id)
    {
        try {
            return response()->json($this->salesOrderService->salesOrderInvoiceList($id));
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
     * api: get/ salesorders/{id}/packages
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function salesOrderPackageList($id)
    {
        try {
            return response()->json($this->salesOrderService->salesOrderPackageList($id));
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
     * api: get/ salesorders/{id}/salesreturn
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function salesOrderSalesReturnList($id)
    {
        try {
            return response()->json($this->salesOrderService->salesOrderSalesReturnList($id));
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
     * sales order item previous sold price
     * api: get/ salesorders/previoussoldprice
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
            return response()->json($this->salesOrderService->previousSoldPrice($customerId, $itemId, $objectType, $objectId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function previousSoldPricePost( Request $request )
    {
        try {
            $customerId = $request->input('customer_id') ?: null;
            $itemId = $request->input('item_id') ?: null;
            $objectType = $request->input('object') ?: null;
            $objectId = $request->input('object_id') ?: null;
            return response()->json($this->salesOrderService->previousSoldPricePost($customerId, $itemId, $objectType, $objectId));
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
            return response()->json($this->salesOrderService->getDropDownContacts('sales_order',$view,$page,$search,$contactId));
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
            return response()->json($this->salesOrderService->getDropDownItems($view,$page,$search,$itemId));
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

    public function export(SalesOrderExportRequest $request)
    {
        try {
            return response()->json(
                $this->salesOrderImportExportService->export(
                    strtolower($request->input('filter')),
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

    public function exportCurrentView(SalesOrderExportCurrentViewRequest $request)
    {
        try {
            return response()->json(
                $this->salesOrderImportExportService->exportCurrentView(
                    $request->input('sales_order_ids')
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
            return response()->json($this->salesOrderImportExportService->importHeader($request->file('file')));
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
