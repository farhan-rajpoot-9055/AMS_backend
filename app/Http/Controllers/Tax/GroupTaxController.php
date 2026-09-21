<?php

namespace App\Http\Controllers\Tax;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tax\TaxGroupCreateRequest;
use App\Http\Requests\Tax\TaxGroupUpdateRequest;
use App\Services\Tax\TaxGroupService;
use Illuminate\Http\Request;
use Exception;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GroupTaxController extends Controller
{

    private $taxgroupService;

    public function __construct()
    {
        $this->taxgroupService = new TaxGroupService;
    }

    /**
     * Get all Group taxes of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';

            return response()->json($this->taxgroupService->list($sortBy, $orderBy, $request->input('view')));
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
     * Create a new tax group of an organization
     *
     * @param TaxGroup CreateRequest $request
     * @return JsonResponse
     */
    public function store(TaxGroupCreateRequest $request)
    {

        try {
            return response()->json([
                'message' => 'Tax Group created successfully.',
                'data' => $this->taxgroupService->store($request->all())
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
     * Get a specific tax group of an organization
     *
     * @param integer $taxId
     * @return JsonResponse
     */
    public function show($taxgroupId)
    {
        try {
            return response()->json($this->taxgroupService->show((int)$taxgroupId));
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
     * Get a specific tax group of an organization for editing
     *
     * @param integer $taxgroupId
     * @return JsonResponse
     */
    public function edit($taxgroupId)
    {
        try {
            return response()->json($this->taxgroupService->getEditData((int)$taxgroupId));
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
     * Update a specific tax group of an organization
     *
     * @param TaxUpdateRequest $request
     * @param integer $taxgroupId
     * @return JsonResponse
     */
    public function update(TaxGroupUpdateRequest $request, $taxgroupId)
    {
        try {
            $this->taxgroupService->update($request->all(), (int)$taxgroupId);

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
     * Delete a specific tax group of an organization
     *
     * @param integer $taxgroupId
     * @return JsonResponse
     */
    public function destroy($taxgroupId)
    {
        try {
            $this->taxgroupService->destroy((int)$taxgroupId);

            return response()->json(['message' => 'Tax Group deleted successfully.']);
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
