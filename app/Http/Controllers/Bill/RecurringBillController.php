<?php

namespace App\Http\Controllers\Bill;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bill\StoreRecurringBillFormRequest;
use App\Http\Requests\Bill\UpdateRecurringBillFormRequest;
use App\Services\AttachmentService;
use App\Http\Requests\Bill\BillBulkDeleteRequest;
use App\Http\Requests\Bill\ConvertToBillFormRequest;
use App\Http\Requests\Bill\StoreBillFormRequest;
use App\Http\Requests\Bill\UpdateBillFormRequest;
use App\Http\Requests\ExportCurrentViewRequest;
use App\Http\Requests\ExportRequest;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Services\Bill\RecurringBillService;
use App\Services\CheckLimitService;
use App\Services\Bill\BillImportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\JsonResponse;
use Exception;
use PDOException;

class RecurringBillController extends Controller
{
    /**
     * @var RecurringBillService
     */
    private $recurringBillService;

    /**
     * @var checkLimitService
     */
    private $checkLimitService;

    /**
     * BillController constructor.
     */
    public function __construct()
    {
        $this->recurringBillService = new RecurringBillService();

    }

    /**
     * Get list of Recurring bills
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $view = (int)$request->input('view') ?: null;
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $filter = strtolower($request->filter) ?: 'all';
            $page = ($request->input('page')) ? $request->input('page') : 1;
            $search = $request->input('search') ? $request->input('search') : null;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->recurringBillService->list($sortBy, $orderBy, $filter, (int)$page, $view, $search,$start,$end, $contact));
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
     * Fetch  Recurring bill item details
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($billId)
    {
        try {
            return response()->json($this->recurringBillService->show($billId));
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
     * Returns create data for Recurring bill create
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request)
    {
        try {
            $status['status']=true;
            if($status['status']) {
                $contactId = (isset($request->contactId) && $request->contactId) ? $request->contactId : null;
                return response()->json($this->recurringBillService->getCreateData($contactId));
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
     * Recurring Bill store unreceived
     *
     * @param StoreRecurringBillFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function recurringBillStoreUnreceived(StoreRecurringBillFormRequest $request)
    {
        try {
            $status['status']=true;
            if($status['status']) {
                return response()->json([
                    'message' => 'Recurring Bill stored successfully.',
                    'data' => $this->recurringBillService->billStoreUnreceived($request->all())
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
     * Fetches bill create data
     *
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($billId)
    {
        try {
            return response()->json($this->recurringBillService->getEditData($billId));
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
     * @param UpdateRecurringBillFormRequest $request
     * @param integer $billId
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateRecurringBillFormRequest $request, $billId)
    {
        try {
            $this->recurringBillService->update($request->all(), $billId);
            return response()->json(['message' => 'Recurring bill updated successfully.'], 201);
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
            $this->recurringBillService->destroy((int)$billId);
            return response()->json(['message' => 'Recurring Bill deleted successfully.'], 200);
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
            return response()->json($this->recurringBillService->bulkDestroy($request->ids));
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
            return response()->json($this->recurringBillService->getDropDownContacts('recurring-bills',$view,$page,$search,$contactId));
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
            return response()->json($this->recurringBillService->getDropDownItems($view,$page,$search,$itemIds));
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
     * set Recurring Bill Status
     * api: get/ recurring_bill/{id}/{status}
     *
     * @return JsonResponse
     */
    public function recurringBillsStatus($rBill_id,$rStatus)
    {
        try {
            $response =  $this->recurringBillService->recurringBillStatus($rBill_id,$rStatus);
            if($response){
                return response()->json(["message" => "Recurring Bill Status Updated Successfully."]);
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
