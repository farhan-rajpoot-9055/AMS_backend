<?php

namespace App\Http\Controllers\PurchaseOrder;

use App\Http\Requests\ExportCurrentViewRequest;
use DB;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendMailRequest;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Http\Requests\PurchaseOrder\PurchaseOrderStoreRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderUpdateRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderBulkDestroyRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderBulkCancelRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderBulkIssueRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderCancelItemsRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderExportRequest;
use App\Services\PurchaseOrder\PurchaseOrderService;
use App\Services\PurchaseOrder\PurchaseOrderImportExportService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PurchaseOrderController extends Controller
{

    /**
     * @var PurchaseOrderService
     */
    private $purchaseOrderService;

    /**
     * @var PurchaseOrderImportExportService
     */
    private $purchaseOrderImportExportService;

    /**
     * PurchaseOrderController constructor.
     */
    public function __construct()
    {
        $this->purchaseOrderService = new PurchaseOrderService();
        $this->purchaseOrderImportExportService = new PurchaseOrderImportExportService();
    }

    /**
     * Returns the purchase order list
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ? $request->input('sort_by') : 'created_at';
            $orderBy = strtolower($request->input('order_by')) === 'asc' ? 'asc' : 'desc';
            $view = !empty((int)$request->input('view')) ? (int)$request->input('view'): 20;
            $page = (int)$request->input('page');
            $filter = $request->input('filter') ? strtolower($request->input('filter')) : null;
            $search = $request->input('search') ? $request->input('search') : null;
            $start = $request->input('start') ? $request->input('start') : null;
            $end = $request->input('end') ? $request->input('end') : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            $resolution = request()->resolution;
            return response()->json($this->purchaseOrderService->list($sortBy, $orderBy, $view, $page, $filter, $search, $start, $end, $contact, $resolution));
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
     * Return the purchase order details
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->purchaseOrderService->show((int)$id));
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
     * Returns the necessary data for purchase order creation
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request)
    {
        try {
            return response()->json($this->purchaseOrderService->getCreateData($request->all()));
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
     * Returns the necessary data for purchase order clone
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function clone($id)
    {
        try {
            return response()->json($this->purchaseOrderService->getCloneData($id));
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
     * Returns the necessary data for purchase order edit
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->purchaseOrderService->getEditData($id));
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
     * Stores the new purchase order
     *
     * @param PurchaseOrderStoreRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(PurchaseOrderStoreRequest $request)
    {
        try {
            return response()->json([
                'message' => 'Purchase order added successfully.',
                'data' => $this->purchaseOrderService->store($request->all())
            ], 201);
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
     * Updates the particular purchase order
     *
     * @param PurchaseOrderUpdateRequest $request
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(PurchaseOrderUpdateRequest $request, $id)
    {
        try {
            $this->purchaseOrderService->update($request->all(), $id);
            return response()->json(['message' => 'Purchase order updated successfully.']);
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
     * Destroys the particular purchase order
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->purchaseOrderService->destroy($id);
            return response()->json(['message' => 'Purchase order deleted successfully.'], 200);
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
     * Bulk purchase order destroy
     *
     * @param PurchaseOrderBulkDestroyRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bulkDestroy(PurchaseOrderBulkDestroyRequest $request)
    {
        try {
            return response()->json($this->purchaseOrderService->bulkDestroy($request->all()), 200);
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
     * Marks a purchase order as issued
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsIssued($id)
    {
        try {
            $this->purchaseOrderService->markAsIssued($id);
            return response()->json(['message' => 'Purchase order status changed successfully.'], 200);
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
     * Mark bulk purchase order as issued
     *
     * @param PurchaseOrderBulkIssueRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bulkMarkAsIssued(PurchaseOrderBulkIssueRequest $request)
    {
        try {
            return response()->json($this->purchaseOrderService->bulkMarkAsIssued($request->all()));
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
     * Marks a purchase order as cancelled
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsCancelled($id)
    {
        try {
            $this->purchaseOrderService->markAsCancelled($id);
            return response()->json(['message' => 'Purchase order status changed successfully.'], 200);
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
     * Mark bulk purchase order as cancelled
     *
     * @param PurchaseOrderBulkCancelRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bulkMarkAsCancelled(PurchaseOrderBulkCancelRequest $request)
    {
        try {
            return response()->json($this->purchaseOrderService->bulkMarkAsCancelled($request->all()));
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
     * Returns the cancellable items of a purchase order
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCancellableItems($id)
    {
        try {
            return response()->json($this->purchaseOrderService->getPurchaseOrderCancellableItems($id), 200);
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
     * Purchase order cancel items
     *
     * @param PurchaseOrderCancelItemsRequest $request
     * @param $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancelItems(PurchaseOrderCancelItemsRequest $request, $purchaseOrderId)
    {
        try {
            $this->purchaseOrderService->cancelItems($request->all(), $purchaseOrderId);
            return response()->json(['message' => 'Purchase order items are cancelled successfully.'], 200);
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
     * Reopen cancelled items from purchase order
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function reopenCancelledItems($id)
    {
        try {
            $this->purchaseOrderService->reopenCancelledItems($id);
            return response()->json(['message' => 'Purchase order cancelled items has been reopened.'], 200);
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
     * @param integer $purchaseOrderId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $purchaseOrderId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->purchaseOrderService->pdf($purchaseOrderId, 'pdf')));
            }else{
                return response()->json(base64_encode($this->purchaseOrderService->pdf($purchaseOrderId, 'pdf')));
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
     * @param integer $purchaseOrderId
     * @return JsonResponse
     */
    public function pdfMobile($purchaseOrderId)
    {
        try {

            return response()->json($this->purchaseOrderService->pdfMobile($purchaseOrderId));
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
            return response()->json($this->purchaseOrderService->pdfMobileDelete($id, $folderdate));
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
     * @param integer $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function print($purchaseOrderId)
    {
        try {
            return response()->json($this->purchaseOrderService->pdf($purchaseOrderId, 'print'));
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
     * Ready Mail
     *
     * @param integer $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     * @throws \Throwable
     */
    public function readyMail($purchaseOrderId)
    {
        try {
            return response()->json($this->purchaseOrderService->readyMail($purchaseOrderId));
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
     * Sent mail
     *
     * @param SendMailRequest $request
     * @param integer $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMail(SendMailRequest $request, $purchaseOrderId)
    {
        try {
            $this->purchaseOrderService->sendMail(
                $purchaseOrderId,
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
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Exports purchase order
     *
     * @param PurchaseOrderExportRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function export(PurchaseOrderExportRequest $request)
    {
        try {
            return response()->json(
                $this->purchaseOrderImportExportService->export(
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

    /**
     * Exports selected purchase orders
     *
     * @param ExportCurrentViewRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportSelected(ExportCurrentViewRequest $request)
    {
        try {
            return response()->json(
                $this->purchaseOrderImportExportService->exportSelected($request->input('ids'))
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

    /**
     * sales order item previous purchase price
     * api: get/ purchaseorders/previouspurchaseprice
     *
     *
     * @return JsonResponse
     */
    public function previousPurchasePrice()
    {
        try {
            $vendorId = (int)request()->vendor_id ?: null;
            $itemId = (int)request()->item_id ?: null;
            $objectType = request()->object ?: null;
            $objectId = request()->object_id ?: null;
            return response()->json($this->purchaseOrderService->previousPurchasePrice($vendorId, $itemId, $objectType, $objectId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function previousPurchasePricePost( Request $request )
    {
        try {
            $vendorId = $request->input('vendor_id') ?: null;
            $itemId = $request->input('item_id') ?: null;
            $objectType = $request->input('object') ?: null;
            $objectId = $request->input('object_id') ?: null;
            return response()->json($this->purchaseOrderService->previousPurchasePricePost($vendorId, $itemId, $objectType, $objectId));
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
     * @return mixed
     */
    public function getContacts()
    {
        try {
            $view = env('CONTACT_DROP_DOWN_LISTING') ?: 20;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->purchaseOrderService->getDropDownContacts('purchase_order',$view,$page,$search,$contactId));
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
            $itemId = (isset(request()->itemId) && request()->itemId) ? request()->itemId : null;
            return response()->json($this->purchaseOrderService->getDropDownItems($view,$page,$search,$itemId));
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
