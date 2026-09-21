<?php

namespace App\Http\Middleware;

use App\Models\Organization\Organization;
use App\Models\Store\Store;
use App\Services\NumberPreferenceService;
use App\Services\PreferenceService;
use Closure;
use DomainException;
use Exception;
use Firebase\JWT\ExpiredException;
use Illuminate\Http\JsonResponse;

class ValidateStoreToken
{
    /**
     * Check if the provided store_token and store_url is valid or not
     *
     * @param $request
     * @param Closure $next
     * @return JsonResponse|mixed
     */
    public function handle($request, Closure $next)
    {
        try {
            $data = $request->all();
            $store_url = (isset($data['store_url']) && $data['store_url']) ? $data['store_url'] : null;
            $store_token = (isset($data['store_token']) && $data['store_token']) ? $data['store_token'] : null;
            //dd($store_url,$store_token);
            if(!$store_token){
                return response()->json(['message' => 'Invalid store token', 'status' => 422], 422);
            }
            if(!$store_url){
                return response()->json(['message' => 'Invalid store url', 'status' => 422], 422);
            }
            $key = EncryptDecryptString($store_token, 'decrypt');
            $store = Store::where(['store_url' => $store_url, 'store_token' => $key])->first();
            // store not found
            if(!$store){
                return response()->json(['message' => 'Store Not Found', 'status' => 404], 404);
                //abort(404, "Store Not Found");
            }
            return $next($request);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Invalid store url or store token.', 'status' => 402], 402);
        }
    }
}
