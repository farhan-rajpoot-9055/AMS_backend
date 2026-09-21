<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warehouse\WarehouseBulkDeleteRequest;
use App\Http\Requests\Warehouse\WarehouseCreateRequest;
use App\Models\Item\Item;
use App\Models\Stock;
use App\Services\CheckLimitService;
use App\Services\WarehouseService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WarehouseController extends Controller
{
    private $warehouseService;
    private $checkLimitService;

    public function __construct()
    {
        $this->warehouseService = new WarehouseService;
        $this->checkLimitService = new CheckLimitService();
    }

    /**
     * Get all warehouses of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {

        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';

            return response()->json($this->warehouseService->list($sortBy, $orderBy, $request->input('view')));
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
     * Get create data for warehouse creation
     *
     * @return JsonResponse
     */
    public function create()
    {

        try {
            $status = $this->checkWareHouseLimits('create');
            if($status['status']) {
                return response()->json($this->warehouseService->getCreateData());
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
     * Create a new warehouse of an organization
     *
     * @param WarehouseCreateRequest $request
     * @return JsonResponse
     */
    public function store(WarehouseCreateRequest $request)
    {
        try {
            $status = $this->checkWareHouseLimits('store');
            if($status['status']) {
                return response()->json(
                    [
                        'message' => 'Warehouse created successfully.',
                        'data' => $this->warehouseService->store($request->all())
                    ]
                );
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
     * Get a specific warehouse of an organization
     *
     * @param integer $warehouseId
     * @return JsonResponse
     */
    public function show($warehouseId)
    {
        try {
            return response()->json($this->warehouseService->show((int)$warehouseId));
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
     * Get a specific warehouse of an organization for editing
     *
     * @param integer $warehouseId
     * @return JsonResponse
     */
    public function edit($warehouseId)
    {
        try {
            return response()->json($this->warehouseService->getEditData((int)$warehouseId));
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
     * Update a specific warehouse of an organization
     *
     * @param WarehouseCreateRequest $request
     * @param integer $warehouseId
     * @return JsonResponse
     */
    public function update(WarehouseCreateRequest $request, $warehouseId)
    {
        try {
            $this->warehouseService->update($request->all(), (int)$warehouseId);
            return response()->json(['message' => 'Warehouse updated successfully.']);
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
     * Delete a specific warehouse of an organization
     *
     * @param integer $warehouseId
     * @return JsonResponse
     */
    public function destroy($warehouseId)
    {
        try {
            $this->warehouseService->destroy((int)$warehouseId);
            return response()->json(['message' => 'Warehouse deleted successfully.']);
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
     * Delete warehouses of an organization
     *
     * @param WarehouseBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(WarehouseBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->warehouseService->bulkDestroy($request->input('ids')));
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
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Mark as primary warehouse
     *
     * @param $warehouseId
     * @return JsonResponse
     */
    public function markAsPrimary($warehouseId)
    {
        try {
            $this->warehouseService->markAsPrimary((int)$warehouseId);
            return response()->json(['message' => 'Marked as primary.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function checkWareHouseLimits ($type)
    {
        $status = $this->checkLimitService->checkLimit('warehouse', $type);
        return $status;
    }

}
