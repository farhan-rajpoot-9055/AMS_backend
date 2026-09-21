<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Password\ResetPasswordService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ResetPasswordController extends Controller
{
    private $resetPasswordService;

    public function __construct()
    {
        $this->resetPasswordService = new ResetPasswordService();
    }

    /**
     * Create password reset for user
     *
     * @return JsonResponse
     */
    public function resetPassword()
    {
        try {
            return response()->json($this->resetPasswordService->storeResetPassword());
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
     * Get a specific reset password of an user
     * Request $request
     *
     * @return JsonResponse
     */
    public function getResetPassword(Request $request)
    {
        try {
            return response()->json($this->resetPasswordService->show($request->all()));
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
