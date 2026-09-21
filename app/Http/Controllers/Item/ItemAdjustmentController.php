<?php

namespace App\Http\Controllers\Item;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Services\Item\ItemAdjustmentService;
use App\Services\PreferenceService;
use App\Services\Item\ItemService;
use App\Http\Requests\Item\AddItemAdjustmentFormRequest;
use App\Http\Requests\Item\ItemAdjustmentBulkDeleteRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\JsonResponse;
use Exception;
use PDOException;

class ItemAdjustmentController extends Controller
{
    private $itemAdjustmentService;
    private $preferenceService;
    private $itemService;

    public function __construct()
    {
        $this->itemAdjustmentService = new itemAdjustmentService();
        $this->preferenceService = new PreferenceService();
        $this->itemService = new ItemService();
    }
    
    /**
     * Get list of item adjustments
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'desc';
            $search = $request->input('search') ? $request->input('search') : null;
            return response()->json($this->itemAdjustmentService->list($sortBy, $orderBy, (int) $request->input('view'), $search));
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
     * Show an item adjustment
     *
     * @param integer $itemAdjustmentId
     * @return JsonResponse
     */
    public function show($itemAdjustmentId)
    {
        try {
            return response()->json($this->itemAdjustmentService->show((int) $itemAdjustmentId));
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
     * Fetches data for item adjustment create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->itemAdjustmentService->getCreateData());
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
     * Fetches item and stock information for required warehouse id
     *
     * @param integer $warehouseId
     * @return JsonResponse
     */
    public function getItemListWithStockDetails($warehouseId)
    {
        try {
            $view = env('ITEM_DROP_DOWN_LISTING') ?: 20;
            $page = request()->page ? (int)request()->page : 1;
            $search = request()->search ? request()->search : null;
            $itemId = (isset(request()->itemId) && request()->itemId) ? request()->itemId : null;
            return response()->json($this->itemService->getItemListWithStockDetails((int)$warehouseId,$view,$page,$search,$itemId));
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
     * Creates a new item adjustment
     *
     * @param AddItemAdjustmentFormRequest $request
     * @return JsonResponse
     */
    public function store(AddItemAdjustmentFormRequest $request)
    {
        try {
            return response()->json([
                "message" => "Products adjustment successful.",
                "data" => $this->itemAdjustmentService->store($request->all())]);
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
     * Delete an item adjustment
     *
     * @param integer $itemAdjustmentId
     * @return JsonResponse
     */
    public function destroy($itemAdjustmentId)
    {
        try {
            $this->itemAdjustmentService->destroy((int)$itemAdjustmentId);
            return response()->json(['message' => 'Item adjustment deleted successfully.']);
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
     * bulk delete item adjustments
     *
     * @param ItemAdjustmentBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(ItemAdjustmentBulkDeleteRequest $request)
    {
        try {
            $this->itemAdjustmentService->bulkDestroy($request->input('ids'));
            return response()->json(['message' => 'Item adjustment bulk delete operation successful.']);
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
