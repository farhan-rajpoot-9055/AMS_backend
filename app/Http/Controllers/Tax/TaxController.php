<?php

namespace App\Http\Controllers\tax;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tax\TaxCreateRequest;
use App\Http\Requests\Tax\TaxUpdateRequest;
use App\Services\Tax\TaxService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TaxController extends Controller
{
    private $taxService;

    public function __construct()
    {
        $this->taxService = new TaxService;
    }

    /**
     * Get all taxes of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {

        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            $list = $this->taxService->list($sortBy, $orderBy, $request->input('view'));
            $enable = $this->taxService->checkEnabledFixedTax();
            return response()->json(['taxes' => $list, 'enable_fixed_tax' => $enable]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function books(Request $request)
    {

        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';

            return response()->json($this->taxService->list_books($sortBy, $orderBy, $request->input('view')));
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
     * Create a new tax of an organization
     *
     * @param TaxCreateRequest $request
     * @return JsonResponse
     */
    public function store(TaxCreateRequest $request)
    {
        try {
            return response()->json([
                    'message' => 'Tax created successfully.',
                    'data' => $this->taxService->store($request->all())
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
     * Get a specific tax of an organization
     *
     * @param integer $taxId
     * @return JsonResponse
     */
    public function show($taxId)
    {
        try {
            return response()->json($this->taxService->show((int)$taxId));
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
     * Get a specific tax of an organization for editing
     *
     * @param integer $taxId
     * @return JsonResponse
     */
    public function edit($taxId)
    {
        try {
            return response()->json($this->taxService->getEditData((int)$taxId));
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
     * Update a specific tax of an organization
     *
     * @param TaxUpdateRequest $request
     * @param integer $taxId
     * @return JsonResponse
     */
    public function update(TaxUpdateRequest $request, $taxId)
    {
        try {
            $this->taxService->update($request->all(), (int)$taxId);

            return response()->json(['message' => 'Tax updated successfully.']);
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
     * Delete a specific tax of an organization
     *
     * @param integer $taxId
     * @return JsonResponse
     */
    public function destroy($taxId)
    {
        try {
            $this->taxService->destroy((int)$taxId);

            return response()->json(['message' => 'Tax deleted successfully.']);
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
