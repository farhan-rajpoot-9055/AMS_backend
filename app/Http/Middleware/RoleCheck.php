<?php

namespace App\Http\Middleware;

use App\Models\Organization\Organization;
use Closure;
use App\Models\Role;
use App\Models\Organization\OrganizationUser;

class RoleCheck
{
    /**
     * Check if the user has permission to access the route.
     *
     * @param $request
     * @param Closure $next
     * @param $action
     * @return \Illuminate\Http\JsonResponse|mixed
     */
    public function handle($request, Closure $next, $action)
    {
        if(isset($request->organization_id) && $request->organization_id != null){
            $organizationId = $request->organization_id;
        }else{
            $organizationId = \Request::get('_current_user')->current_organization_id;
        }
        $action = str_replace('@', '', $action);
        if(strpos($action, 'Controller') !== false){
            $action = str_replace('Controller', '', $action);
        }
        $test = \Request::get('_current_user')->organizations;
//        dd($test);
        $userStatus = $test->contains(function ($val) {
//        dd($val->organization_id,$val->status);
          return ((int)$val->organization_id === (int)\Request::header('organization') && $val->status === 1);
        });

        if($userStatus === false){
            return response()->json(['message' => 'Sorry you can not access this Organization any more.', 'status'=>'logout'], 401);
        }
        $org = Organization::where(['id' => $organizationId])->first();
        $userOrganization = OrganizationUser::where('organization_id', $organizationId)
            ->where('user_id', \Request::get('_current_user')->id)->first();
        $role = Role::find($userOrganization->role_id);
        // if organization on readonly state because inactivity of last 60 days
        if(isset($org->readonly) && $org->readonly == 1) {
            if($userOrganization->role_id == 1) {
                $rolePermission = $this->getOnlyViewPermissions();
                if ((!isset($rolePermission[$action]) || $rolePermission[$action] == false)) {
                    return response()->json(['message' => 'Business access denied'], 202);
                }
                return $next($request);
            }
            else {
                $rolePermission = json_decode($role->permissions);
                $roleViewPermission = $this->getOnlyViewPermissionsForOtherUser($rolePermission);
                if ((!isset($rolePermission->$action) || $rolePermission->$action == false)) {
                    return response()->json(['message' => 'Access is not allowed.', 'status'=> 'access_denied' ], 403);
                }
                elseif ((!isset($roleViewPermission[$action]) || $roleViewPermission[$action] == false)) {
                    return response()->json(['message' => 'Business access denied'], 202);
                }
                return $next($request);
            }

        } else {
            $rolePermission = json_decode($role->permissions);
            if ($role->id != 1 && (!isset($rolePermission->$action) || $rolePermission->$action == false)) {
                return response()->json(['message' => 'Access is not allowed.', 'status'=> 'access_denied'], 403);
            }
            return $next($request);
        }
    }

    public function getOnlyViewPermissions() {
        $permissions = [];
        $roles = Role::orderBy('created_at','desc')->take(10)->get();
        foreach($roles as $role) {
            $role_permissions = json_decode($role->permissions);
            foreach($role_permissions as $key=>$p){
                if(isset($permissions[$key])){
                    continue;
                } else {
                    if(strpos($key, 'View')){
                        $permissions[$key] = true;
                    } else {
                        $permissions[$key] = false;
                    }
                }

            }
        }
        return $permissions;
    }

    public function getOnlyViewPermissionsForOtherUser($userPermissions) {
        $permissions = [];
        $roles = Role::orderBy('created_at','desc')->take(10)->get();
        foreach($roles as $role) {
            $role_permissions = json_decode($role->permissions);
            foreach($role_permissions as $key=>$p){
                if(isset($permissions[$key])){
                    continue;
                } else {
                    if(strpos($key, 'View')){
                        if(isset($userPermissions->$key)){
                            $permissions[$key] = $userPermissions->$key;
                        }else{
                            $permissions[$key] = false;
                        }

                    } else {
                        $permissions[$key] = false;
                    }
                }

            }
        }
        return $permissions;
    }
}
