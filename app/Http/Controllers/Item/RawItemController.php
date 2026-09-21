<?php

namespace App\Http\Controllers\Item;

use Exception;
use PDOException;
use App\Services\Item\RawItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RawItemController extends Controller
{
    protected $rawItemService;

    public function __construct()
    {
        $this->rawItemService = new RawItemService();
    }

    /**
     * Fetch list of items
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $filter = strtolower($request->input('filter')) ?: 'all';
            if (!in_array($filter, ['lowstock', 'inventory', 'noninventory', 'services', 'active', 'inactive', 'all',
                'tracked','untracked', 'market_place','woocom','shopify'])) {
                $filter = 'all';
            }
            $search = $request->input('search') ? urldecode($request->input('search')) : null;
            $page = $request->input('page') ? $request->input('page') : null;
            return response()->json($this->rawItemService->list($sortBy, $orderBy, $filter, (int)$request->input('view'), $search, $page));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     *
     *
     * @param $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->rawItemService->show((int)$id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Get form data required for adding a new item
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {

                return response()->json($this->rawItemService->getCreateData());

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Add a new item
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request)
    {
        try {
                return response()->json($this->rawItemService->store($request->all()));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Get form data required for item edit
     *
     * @param $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->rawItemService->getEditData((int)$id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Update an item
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            return response()->json($this->rawItemService->update($request->all(), (int)$id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Delete an item
     *
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            return response()->json( $this->rawItemService->destroy((int)$id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Item Bulk delete
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkDestroy(Request $request)
    {
        try {
            return response()->json($this->rawItemService->bulkDestroy($request->ids));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * mark a single item as active
     *
     * @param $id
     * @return JsonResponse
     */
    public function markAsActive($id)
    {
        try {
            return response()->json($this->rawItemService->markAsActiveOrInactive((int)$id, 'active'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * mark a single item as inactive
     *
     * @param $id
     * @return JsonResponse
     */
    public function markAsInactive($id)
    {
        try {
            return response()->json($this->rawItemService->markAsActiveOrInactive((int)$id, 'inactive'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * mark selected items as active
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkMarkAsActive(Request $request)
    {
        try {
            return response()->json($this->rawItemService->bulkMarkAsActiveOrInactive($request->input('ids'), 'active'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * mark selected items as inactive
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkMarkAsInactive(Request $request)
    {
        try {
            return response()->json($this->rawItemService->bulkMarkAsActiveOrInactive($request->input('ids'), 'inactive'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    public function updateOpeningStock(Request $request)
    {
        try {
            return response()->json($this->rawItemService->updateOpeningStock( $request->all()));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

}
