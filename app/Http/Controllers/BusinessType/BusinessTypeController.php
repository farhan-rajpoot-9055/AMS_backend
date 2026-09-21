<?php

namespace App\Http\Controllers\BusinessType;

use App\Http\Controllers\Controller;
use App\Services\BusinessType\BusinessTypeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BusinessTypeController extends Controller
{
    protected $businessTypeService;
     /**
     * CategoryController constructor
     */
    public function __construct()
    {
        $this->businessTypeService = new BusinessTypeService();
    }
    /**
     * Display a listing of the resource.
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $view = $request->input('view') ?$request->input('view'): null;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            return response()->json($this->businessTypeService->listBusinessType($view,$page,$search));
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
