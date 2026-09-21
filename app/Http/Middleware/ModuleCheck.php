<?php

namespace App\Http\Middleware;

use App\Models\Modules\ModulesPermissions;
use Closure;

class ModuleCheck
{
    /**
     * Check if the user has permission to access the route.
     *
     * @param $request
     * @param Closure $next
     * @param $slug
     * @return \Illuminate\Http\JsonResponse|mixed
     */
    public function handle($request, Closure $next, $slug)
    {
        $test = \Request::get('_current_user')->organizations;
        $userStatus = $test->contains(function ($val) {
          return ((int)$val->organization_id === (int)\Request::header('organization') && $val->status === 1);
        });

        if($userStatus === false){
            return response()->json(['message' => 'Sorry you can not access this Organization any more.', 'status'=>'logout'], 401);
        }
        // check if organization had module permission or not
        $organizationModulePermission = ModulesPermissions::where(['organization_id' => \Request::get('_current_user')->current_organization_id,
            'slug' => $slug])->first();
        if($organizationModulePermission && $organizationModulePermission->set_status == 0){
            return response()->json(['message' => 'Module access is not allowed.', 'status'=> 'access_denied' ], 403);
        }else if(!$organizationModulePermission){
            return response()->json(['message' => 'Module permissions are not found.', 'status'=> 'access_denied' ], 403);
        }
        return $next($request);
    }
}
