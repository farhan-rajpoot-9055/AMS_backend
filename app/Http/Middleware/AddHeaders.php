<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Routing\Redirector;
use Illuminate\Http\Request;
use Illuminate\Foundation\Applicaion;


class AddHeaders
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        $response->header('Cache-Control', 'max-age=0');
        $response->header('Cache-Control', 'no-cache');
        $response->header('expires', '-1');
        $response->header('expires', 'Tue, 01 Jan 1980 11:00:00 GMT');
        $response->header('pragma', 'no-cache');

        return $response;
    }
}