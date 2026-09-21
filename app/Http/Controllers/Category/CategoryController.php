<?php

namespace App\Http\Controllers\Category;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\CategoryUpdateRequest;
use App\Services\Category\CategoryService;
use App\Http\Requests\Category\CategoryCreateRequest;
use Illuminate\Http\Request;
use Exception;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CategoryController extends Controller
{
    protected $categoryService;
    /**
     * CategoryController constructor
     */
    public function __construct()
    {
        $this->categoryService = new CategoryService();
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            $page = $request->input('page') ? $request->input('page') : null;
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $view = $request->input('view') ? $request->input('view') : null;
            $filter = request()->filter ? strtolower(request()->filter) : 'all';

            return response()->json($this->categoryService->listCategory($sortBy, $orderBy, $view, $page, $filter));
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
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function getGeneralCategories(Request $request)
    {
        $page = $request->input('page') ? $request->input('page') : null;
        $sortBy = $request->input('sort_by') ?: 'name';
        $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
        $view = $request->input('view') ? $request->input('view') : null;

        try {
            return response()->json($this->categoryService->getGeneralCategories($sortBy, $orderBy, $view, $page));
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
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  CategoryCreateRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(CategoryCreateRequest $request)
    {
        try {
            return response()->json([
                'message' => 'Category created successfully.',
                'data' => $this->categoryService->store($request->all())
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
     * import categories.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\Response
     */
    public function importCategories(Request $request)
    {
        try {
            return response()->json([
                'message' => 'Category Imported successfully.',
                'data' => $this->categoryService->importCategories($request->all())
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
     * Display the specified resource.
     *
     * @param  int  $categoryId
     * @return \Illuminate\Http\Response
     */
    public function show($categoryId)
    {
        try {
            return response()->json($this->categoryService->show((int)$categoryId));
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
     * Show the form for editing the specified resource.
     *
     * @param  int  $categoryId
     * @return \Illuminate\Http\Response
     */
    public function edit($categoryId)
    {
        try {
            return response()->json($this->categoryService->getEditData((int)$categoryId));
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
     * Update the specified resource in storage.
     *
     * @param  CategoryUpdateRequest  $request
     * @param  int  $categoryId
     * @return \Illuminate\Http\Response
     */
    public function update(CategoryUpdateRequest $request, $categoryId)
    {
        try {
            $this->categoryService->update($request->all(), (int)$categoryId);
            return response()->json(['message' => 'Category updated successfully.']);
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
     * Category mark as active
     *
     * @param integer $categoryId
     * @return JsonResponse
     */
    public function markAsActive($categoryId)
    {
        try {
            return response()->json($this->categoryService->markAsActiveOrInactive((int)$categoryId, 'active'));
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
     * Category mark as inactive
     *
     * @param integer $categoryId
     * @return JsonResponse
     */
    public function markAsInactive($categoryId)
    {
        try {
            return response()->json($this->categoryService->markAsActiveOrInactive((int)$categoryId, 'inactive'));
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
     * Bulk Category mark as active
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkMarkAsActive(Request $request)
    {
        try {
            return response()->json(
                $this->categoryService->bulkMarkAsActiveOrInactive($request->input('ids'), 'active')
            );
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
     * Bulk Category mark as inactive
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkMarkAsInactive(Request $request)
    {
        try {
            return response()->json(
                $this->categoryService->bulkMarkAsActiveOrInactive($request->input('ids'), 'inactive')
            );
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
     * Remove the specified resource from storage.
     *
     * @param  int  $categoryId
     * @return \Illuminate\Http\Response
     */
    public function destroy($categoryId)
    {
        try {
            $this->categoryService->destroy((int)$categoryId);

            return response()->json(['message' => 'Category deleted successfully.']);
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
