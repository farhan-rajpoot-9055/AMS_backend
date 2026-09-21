<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Http\JsonResponse;

class RequestValidation
{
    /**
     * Check if the provided token is valid or not
     *
     * @param $request
     * @param Closure $next
     * @return JsonResponse|mixed
     */
    public function handle($request, Closure $next)
    {
        $filterArray = ['_current_organization_user', '_current_user', '_current_organization', '_current_organization_preferences'];
        try {
            $requestArray = $request->all();
            foreach ($requestArray as $key => $r){
                if(!in_array($key,$filterArray)){
                    $type = gettype($key);
                    if ($type === 'array' || $type === 'object'){
                        continue;
                    }

                    if (is_string($r)) {
                        if (strtotime($r) !== false) {
                            continue;
                        }
                        $find = preg_match('/[^\p{L}]/u', $r, $output);
                        if ($find == 1) {
//                            $requestArray[$key] = preg_replace('/[^\p{L}]/u', '', $r);
                            $requestArray[$key] = preg_replace('/[^\x00-\x7F]/', '', $r);
                        }
                    }
                    if(is_numeric($r)){
                        // Match the amount before 'e'
                        if (preg_match('/^(\d+(?:\.\d*)?)e/i', $r, $matches)) {
                            $amountBeforeE = $matches[1];
                            $requestArray[$key] = $amountBeforeE;
                        }
                    }
                }
            }
//            $requestArray = str_replace('"', '', $requestArray);
            $request->replace($requestArray);
//            dd($request);
            return $next($request);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 422);
            }
            return response()->json(['message' => 'Request cannot be processed.'], 422);
        }
    }
}
