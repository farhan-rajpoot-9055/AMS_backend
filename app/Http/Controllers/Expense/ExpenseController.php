<?php

namespace App\Http\Controllers\Expense;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\AddExpenseFormRequest;
use App\Http\Requests\Expense\UpdateExpenseFormRequest;
use App\Http\Requests\Expense\AddBulkExpenseFormRequest;
use App\Http\Requests\Expense\ExpenseBulkDeleteRequest;
use App\Services\Expense\ExpenseService;
use Exception;
use PDOException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ExpenseController extends Controller
{
    private $expenseService;

    public function __construct()
    {
        $this->expenseService = new expenseService;
    }

    /**
     * Get all Expenses of an organization
     * api: get/ expenses
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {

        try {
            $view = $request->input('view') ?$request->input('view'): null;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            return response()->json($this->expenseService->listExpense($view,$page,$search));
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
     * Show the form for creating a new Expense.
     * api: get/ expenses/create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->expenseService->getCreateData());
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
     * Create a new Expense of an organization
     * api: post/ expenses
     *
     * @param  \Illuminate\Http\AddExpenseFormRequest $request
     * @return \Illuminate\Http\Response
     */
    public function store(AddExpenseFormRequest $request)
    {
        try {
            return response()->json([
                'message' => 'Expense created successfully.',
                'data' => $this->expenseService->store($request->all())
            ]);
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
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Create a bulkExpense of an organization
     * api: post/ bulkexpenses
     *
     * @param  \Illuminate\Http\AddBulkExpenseFormRequest $request
     * @return \Illuminate\Http\Response
     */
    public function storeBulkExpense(AddBulkExpenseFormRequest $request)
    {
        try {
            return response()->json([
                'message' => 'Bulk Expenses created successfully.',
                'data' => $this->expenseService->storeBulkExpense($request->all())
            ]);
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
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get a specific Expense of an organization
     * api: get/ expenses/{id}
     *
     * @param integer $expenseId
     * @return JsonResponse
     */
    public function show($expenseId)
    {
        try {
            return response()->json($this->expenseService->show((int)$expenseId));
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
     * Get a specific Expense of an organization for editing
     * api: get/ expenses/{id}/edit
     *
     * @param integer $expenseId
     * @return JsonResponse
     */
    public function edit($expenseId)
    {
        try {
            return response()->json($this->expenseService->getEditData((int)$expenseId));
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
     * Update a specific Expense of an organization
     * api: put/ expenses/{id}
     *
     * @param  \Illuminate\Http\UpdateExpenseFormRequest $request
     * @return \Illuminate\Http\Response
     * @param integer $expenseId
     */
    public function update(UpdateExpenseFormRequest $request, $expenseId)
    {
        try {
            return response()->json([
                'message' => 'Expense updated successfully.',
                'data' => $this->expenseService->update($request->all(), $expenseId)
            ]);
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
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Delete a specific Expense of an organization
     * api: delete/ expenses/{id}
     *
     * @param integer $expenseId
     * @return JsonResponse
     */
    public function destroy($expenseId)
    {
        try {
            $this->expenseService->destroy((int)$expenseId);

            return response()->json(['message' => 'Expense deleted successfully.']);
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
     * expense bulk delete
     * api: delete/ expenses
     *
     * @param ExpenseBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(ExpenseBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->expenseService->bulkDestroy($request->all()));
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
     * Get contacts
     *
     * @return JsonResponse
     */
    public function getVendors()
    {
        try {
            $view = env('CONTACT_DROP_DOWN_LISTING') ?: 20;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->expenseService->getDropDownVendors('expense',$view,$page,$search,$contactId));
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
     * @return JsonResponse
     */
    public function getCustomer()
    {
        try {
            $view = env('CONTACT_DROP_DOWN_LISTING') ?: 20;
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $contactId = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->expenseService->getDropDownCustomers('expense',$view,$page,$search,$contactId));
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
