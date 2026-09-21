<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Log;

class CustomThrottleRequests extends ThrottleRequests
{
    public function handle($request, \Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = '')
    {
        $key = $this->resolveRequestSignature($request);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            Log::info("Too many attempts for {$key}, allowed: {$maxAttempts}, current: {$this->limiter->attempts($key)}");
            abort(429, 'Too Many Requests');
            //return $this->buildResponse($key, $maxAttempts);
        }
        //Log::info("Too many attempts for {$key}, allowed: {$maxAttempts}, current: {$this->limiter->attempts($key)}");
        $this->limiter->hit($key, $decayMinutes * 60);

        $response = $next($request);

        return $this->addHeaders(
            $response, $maxAttempts,
            $this->calculateRemainingAttempts($key, $maxAttempts)
        );
    }
}
