<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMode\PaymentModeUpdateRequest;
use App\Http\Requests\PaymentMode\PaymentModeCreateRequest;
use App\Services\PaymentModeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentModeController extends Controller
{
    protected $paymentModeService;

    /**
     *  PaymentModeController constructor
     */
    public function __construct()
    {
        $this->paymentModeService = new PaymentModeService();
    }

    /**
     * Get all payment methods
     *
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $view = (int)request()->view ?: null;
            $page = $request->input('page') ? $request->input('page') : null;
            return response()->json($this->paymentModeService->list($page, $view));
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
     * Create a payment method
     *
     * @param PaymentModeCreateRequest $request
     * @return JsonResponse
     */
    public function store(PaymentModeCreateRequest $request)
    {
        try {
            $paymentMode = $this->paymentModeService->store($request->all());
            return response()->json(["message" => "Payment Method created successfully.", "data" => $paymentMode]);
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
     * @param integer $paymentMethodId
     * @return JsonResponse
     */
    public function show($paymentMethodId)
    {
        try {
            return response()->json($this->paymentModeService->show((int)$paymentMethodId));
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
     * Update a specific payment method of an organization
     *
     * @param PaymentModeUpdateRequest $request
     * @param integer $paymentMethodId
     * @return JsonResponse
     */
    public function update(PaymentModeUpdateRequest $request, $paymentMethodId)
    {
        try {
            $this->paymentModeService->update($request->all(), (int)$paymentMethodId);
            return response()->json(['message' => 'Payment Method updated successfully.']);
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
     * Delete a specific payment method of an organization
     *
     * @param integer $paymentMethodId
     * @return JsonResponse
     */
    public function destroy($paymentMethodId)
    {
        try {
            $this->paymentModeService->destroy((int)$paymentMethodId);

            return response()->json(['message' => 'Payment Method deleted successfully.']);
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
