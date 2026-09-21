<?php

namespace App\Http\Controllers\Item;

use App\Http\Controllers\Controller;
use App\Http\Requests\Item\ItemUnitCreateRequest;
use App\Services\Item\ItemUnitService;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ItemUnitController extends Controller
{
    private $itemUnitService;

    public function __construct()
    {
        $this->itemUnitService = new ItemUnitService;
    }

    /**
     * Get all item units
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (int)request()->view ?: null;

            return response()->json($this->itemUnitService->list($view));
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
     * Create an item unit
     *
     * @param ItemUnitCreateRequest $request
     * @return JsonResponse
     */
    public function store(ItemUnitCreateRequest $request)
    {
        try {
            return response()->json([
                'message' => 'Item unit created successfully',
                'data' => $this->itemUnitService->store($request->all())
            ]);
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
     * Delete an item unit
     *
     * @param string $name
     * @return JsonResponse
     */
    public function destroy($name)
    {
        try {
            $this->itemUnitService->destroy($name);

            return response()->json(['message' => 'Item unit deleted successfully']);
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
