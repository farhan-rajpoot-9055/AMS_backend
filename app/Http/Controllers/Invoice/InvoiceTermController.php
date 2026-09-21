<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\InvoiceTermBulkUpdateRequest;
use App\Services\Invoice\InvoiceTermService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;

class InvoiceTermController extends Controller
{
    private $invoiceTermService;

    public function __construct()
    {
        $this->invoiceTermService = new InvoiceTermService();
    }

    /**
     * Get all invoice terms
     *
     * @return JsonResponse
     */
    public function index()
    {
        try {
            $view = (int)request()->view ?: null;

            return response()->json($this->invoiceTermService->list($view));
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
     * Create a Invoice Term
     *
     * @param InvoiceTermBulkUpdateRequest $request
     * @return JsonResponse
     */
    public function store(InvoiceTermBulkUpdateRequest $request)
    {
        try {
            $invoiceTerm= $this->invoiceTermService->store($request->all());
            return response()->json(["message" => "Payment term created successfully.", "data" => $invoiceTerm]);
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
     * Get a specific payment method of an organization
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->invoiceTermService->edit($id));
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
     * Create an invoice term
     *
     * @param InvoiceTermBulkUpdateRequest $request
     * @return JsonResponse
     */
    public function update(InvoiceTermBulkUpdateRequest $request,$id)
    {
        try {
            DB::beginTransaction();

            $this->invoiceTermService->update($request->all(),$id);

            DB::commit();

            return response()->json(['message' => 'Payment term updated successfully']);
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
     * Delete a specific payment method of an organization
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->invoiceTermService->destroy((int)$id);

            return response()->json(['message' => 'Payment term deleted successfully.']);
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
