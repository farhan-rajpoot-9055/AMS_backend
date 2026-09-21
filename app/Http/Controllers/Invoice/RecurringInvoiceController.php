<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\RecurringInvoiceCreateRequest;
use App\Http\Requests\Invoice\RecurringInvoiceUpdateRequest;
use App\Services\Invoice\RecurringInvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Http\JsonResponse;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RecurringInvoiceController extends Controller
{
    protected $recurringInvoiceService;
    /**
     * @var checkLimitService
     */
    private $checkLimitService;

    /**
     * invoiceController constructor
     */
    public function __construct()
    {
        $this->recurringInvoiceService = new RecurringInvoiceService;
    }

    /**
     * get Recurring invoice list
     * api: get/ invoices
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (request()->view) ? (int)request()->view : null;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $filter = request()->filter ?: 'all';
            $sortBy = request()->sort_by ?: 'created_at';
            //if($sortBy == 'display_name'){ $sortBy =  'contacts.display_name'; }
            $search = request()->search ? request()->search : null;
            $page = request()->page ? request()->page : 1;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->recurringInvoiceService->list($filter, $sortBy, $orderBy, $page, $view, $search, $start,$end, $contactId));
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
            return response()->json($this->recurringInvoiceService->getDropDownContacts('sales_order',$view,$page,$search,$contactId));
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
            return response()->json($this->recurringInvoiceService->getDropDownItems($view,$page,$search,$itemId));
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
     * get Recurring invoice create data
     * api: get/ recurring_invoice/create
     *
     * @return JsonResponse
     */
    public function create(Request $request)
    {
        try {
            $status['status'] = true;
            if($status['status']) {
                return response()->json($this->recurringInvoiceService->getCreateData());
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
     * store Recurring invoice data
     * api: post/ invoices
     *
     * @return JsonResponse RecurringInvoiceCreateRequest
     */
    public function store(RecurringInvoiceCreateRequest $request)
    {
        try {
            $status['status'] = true;
            if($status['status']) {
                $invoice = $this->recurringInvoiceService->store($request->all());
                return response()->json(["message" => "Recurring Invoice created successfully.", "data" => $invoice]);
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



    /**
     * get Recurring invoice details
     * api: get/ invoices/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->recurringInvoiceService->show($id));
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
     * get data for edit
     * api: put/ recurring_invoices/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->recurringInvoiceService->getEditData($id));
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
     * @param integer $id
     * @return JsonResponse RecurringInvoiceUpdateRequestRequest
     */
    public function update(RecurringInvoiceUpdateRequest $request, $id)
    {
        try {
            $this->recurringInvoiceService->update($request->all(), $id);
            return response()->json(["message" => "Recurring Invoice updated successfully."]);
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
     * delete Recurring invoice
     * api: delete/ invoices/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->recurringInvoiceService->destroy((int)$id);
            return response()->json(['message' => ' Recurring Invoice deleted successfully.']);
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
            return response()->json($this->recurringInvoiceService->bulkDestroy($request->all()));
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
     * set Recurring Invoice Status
     * api: get/  recurring_invoice/{id}/{status}
     *
     * @return JsonResponse
     */
    public function recurringInvoiceStatus($rInv_id,$rStatus)
    {
        try {
            $response =  $this->recurringInvoiceService->recurringInvoiceStatus($rInv_id,$rStatus);
            if($response){
                return response()->json(["message" => "Recurring Invoice Status Updated Successfully."]);
            }

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

}
