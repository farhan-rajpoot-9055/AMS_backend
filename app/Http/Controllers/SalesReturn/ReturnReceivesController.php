<?php

namespace App\Http\Controllers\SalesReturn;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReturnReceive\ReturnReceivesBulkDeleteRequest;
use App\Http\Requests\ReturnReceive\ReturnReceivesBulkMarkAsConfirmedRequest;
use App\Http\Requests\ReturnReceive\ReturnReceivesCreateRequest;
use App\Http\Requests\ReturnReceive\ReturnReceivesUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Services\ContactAddressService;
use App\Services\SalesReturn\ReturnReceivesService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ReturnReceivesController extends Controller
{
    private $returnReceivesService;
    private $contactAddressService;

    /**
     * ReturnReceivesController constructor
     */
    public function __construct()
    {
        $this->returnReceivesService = new ReturnReceivesService;
        $this->contactAddressService = new ContactAddressService;
    }

    /**
     * get return receives create data
     * api: get/ returnreceives/create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->returnReceivesService->getCreateData());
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
     * store return receives data
     * api: post/ returnreceives
     *
     * @return JsonResponse
     */
    public function store(ReturnReceivesCreateRequest $request)
    {
        try {
            $returnReceive = $this->returnReceivesService->store($request->all());
            return response()->json(["message" => "Return Receive created successfully.", "data" => $returnReceive]);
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
     * get return receives list
     * api: get/ returnreceives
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
            return response()->json($this->returnReceivesService->list($filter, $sortBy, $orderBy, $view, $search));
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
     * get data for return receives create item list
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function getReturnReceivesItemList($id)
    {
        try {
            return response()->json($this->returnReceivesService->getReturnReceivesItemList($id));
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
     * get data for return receives edit
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->returnReceivesService->getEditData($id));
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
     * api: get/ returnreceives/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->returnReceivesService->getViewData($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function showAll()
    {
      try {
        return response()->json($this->returnReceivesService->getAllViewDataWithSaleReturn());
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
     * return receives update
     * api: put/ returnreceives/{id}
     *
     * @param ReturnReceivesUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function update(ReturnReceivesUpdateRequest $request, $id)
    {
        try {
            $this->returnReceivesService->update($request->all(), $id);
            return response()->json(["message" => "Return Receives updated successfully."]);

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
     * api: delete/ returnreceives/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->returnReceivesService->destroy((int)$id);
            return response()->json(['message' => 'Return Receives deleted successfully.']);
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
     * return receives bulk delete
     * api: delete/ returnreceives
     *
     * @param ReturnReceivesBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(ReturnReceivesBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->returnReceivesService->bulkDestroy($request->all()));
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
     * return receives mark as void
     * api: put/ returnreceives/{id}/void
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsVoid($id)
    {
        try {
            $this->returnReceivesService->marAsVoid($id);
            return response()->json(["message" => "Return Receives mark as void successfully."]);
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
     * return receives mark as confirmed
     * api: put/ returnreceives/{id}/confirmed
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsConfirmed($id)
    {
        try {
            $this->returnReceivesService->markAsConfirmed($id);
            return response()->json(["message" => "Return Receives mark as confirmed successfully."]);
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
     * return receives bulk mark as confirmed
     * api: put/ returnreceives/confirmed
     *
     * @param ReturnReceivesBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsConfirmed(ReturnReceivesBulkMarkAsConfirmedRequest $request)
    {
        try {
            return response()->json($this->returnReceivesService->bulkMarkAsConfirmed($request->all()));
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
     * get return receives dropship items
     * api: get/ returnreceives/dropship
     *
     * @param ReturnReceivesBulkMarkAsConfirmedRequest $request
     * @return JsonResponse
     */
    /*public function dropshipItems(Request $request)
    {
        try {
            return response()->json($this->returnReceivesService->dropshipItems($request->all()));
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
     * get return receives backorder items
     *
     * @param Request $request
     * api: get/ returnreceives/backorder
     */
    /*public function backorderItems(Request $request)
    {
        try {
            return $this->returnReceivesService->backorderItems($request->all());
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
     * get return receives clone data
     *
     * @param integer $id
     * @return void
     */
    /*public function clone($id)
    {
        try {
            return $this->returnReceivesService->clone($id);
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
     * @param integer $id
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $id)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->returnReceivesService->pdf($id)));
            }else{
                return response()->json(base64_encode($this->returnReceivesService->pdf($id)));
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
     * Ready mail
     *
     * @param integer $id
     * @return JsonResponse
     * @throws \Throwable
     */
    public function readyMail($id)
    {
        try {
            return response()->json($this->returnReceivesService->readyMail($id));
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
            $this->returnReceivesService->sendMail(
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
     * return receives invoice list
     * api: get/ returnreceives/{id}/invoices
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function salesReturnInvoiceList($id)
    {
        try {
            return response()->json($this->returnReceivesService->salesReturnInvoiceList($id));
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
     * return receives package list
     * api: get/ returnreceives/{id}/packages
     *
     * @param integer $id
     * @return JsonResponse
     */
    /*public function salesReturnPackageList($id)
    {
        try {
            return response()->json($this->returnReceivesService->salesReturnPackageList($id));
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
     * return receives item previous sold price
     * api: get/ returnreceives/previoussoldprice
     *
     *
     * @return JsonResponse
     */
    /*public function previousSoldPrice()
    {
        try {
            $customerId = (int)request()->customer_id ?: null;
            $itemId = (int)request()->item_id ?: null;
            return response()->json($this->returnReceivesService->previousSoldPrice($customerId, $itemId));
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

}
