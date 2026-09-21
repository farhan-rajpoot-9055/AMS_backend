<?php

namespace App\Http\Middleware;

use App\Models\Account\Account;
use App\Models\Account\ImsBmsAccountsPivot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OldAccountMappingCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $userOldAccounts = ImsBmsAccountsPivot::whereNull('bms_account_id')
            ->where('organization_id', \Request::get('_current_user')->current_organization_id)->get();
        if(count($userOldAccounts) > 0){
            return response()->json(['message' => 'Please map old accounts.' ], 405);
        }
        return $next($request);
    }
}
