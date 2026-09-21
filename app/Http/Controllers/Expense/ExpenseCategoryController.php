<?php

namespace App\Http\Controllers\Expense;

use App\Http\Controllers\Controller;
use App\Services\Expense\ExpenseCategoryService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;
use Symfony\Component\HttpKernel\Exception\HttpException;


class ExpenseCategoryController extends Controller
{
    protected $expenseCategoryServices;
    /**
     * CategoryController constructor
     */
    public function __construct()
    {
        $this->expenseCategoryServices = new ExpenseCategoryService();
    }
    /**
     * Display a listing of the resource.
     * api: get/ expensecategory
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $view = $request->input('view') ? $request->input('view') : null;
            return response()->json($this->expenseCategoryServices->listExpenseCategory($sortBy, $orderBy, $view));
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
     * api: get/ expensecategory/create
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     * api: post/ expensecategory
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            return response()->json([
                'message' => 'Expense Category created successfully.',
                'data' => $this->expenseCategoryServices->store($request->all())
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
     * api: get/ expensecategory/{id}
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            return response()->json($this->expenseCategoryServices->show((int)$id));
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
     * api: get/ expensecategory/{id}/edit
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        try {
            return response()->json($this->expenseCategoryServices->getEditData((int)$id));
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
     * api: put/ expensecategory/{id}
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        try {
            $this->expenseCategoryServices->update($request->all(), (int)$id);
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
     * Expense Category mark as active
     * api: put/ expensecategory/{id}/active
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsActive($id)
    {
        try {
            return response()->json($this->expenseCategoryServices->markAsActiveOrInactive((int)$id, 'active'));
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
     * Expense Category mark as inactive
     * api: put/ expensecategory/{id}/inactive
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function markAsInactive($id)
    {
        try {
            return response()->json($this->expenseCategoryServices->markAsActiveOrInactive((int)$id, 'inactive'));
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
     * Bulk Expense Category mark as active
     * api: put/ expensecategory/active
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkMarkAsActive(Request $request)
    {
        try {
            return response()->json(
                $this->expenseCategoryServices->bulkMarkAsActiveOrInactive($request->input('ids'), 'active')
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
     * Bulk Expense Category mark as inactive
     * api: put/ expensecategory/inactive
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkMarkAsInactive(Request $request)
    {
        try {
            return response()->json(
                $this->expenseCategoryServices->bulkMarkAsActiveOrInactive($request->input('ids'), 'inactive')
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
     * api: delete/ expensecategory/{id}
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $this->expenseCategoryServices->destroy((int)$id);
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
