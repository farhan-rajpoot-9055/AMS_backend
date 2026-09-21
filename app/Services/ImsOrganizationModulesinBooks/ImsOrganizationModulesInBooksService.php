<?php

namespace App\Services\ImsOrganizationModulesInBooks;

use App\Models\ImsOrganizationModulesInBooks;
use App\Models\Modules\ModulesPermissions;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\SalesOrder\SalesOrder;
use Illuminate\Support\Facades\Auth;
use DB;

//use App\Events\RoleUpdateEvent;
//use function GuzzleHttp\json_encode;

class ImsOrganizationModulesInBooksService
{
    /**
     * Fetch Modules Permissions list
     *
     * @return mixed
     */
    public function list($sortBy = 'organization_id', $orderBy = 'desc', $view = null)
    {
        $result = ImsOrganizationModulesInBooks::select('*')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->orderBy($sortBy, $orderBy);
        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

    /**
     * Add a new Modules Permissions
     *
     * @param $modules
     * @return mixed
     */
    public function store($modules)
    {
        $userId = Auth::user()->id;
        $organization_id = $modules['organization_id'];

        foreach($modules['modules']  as $module){
            $checkModule = ModulesPermissions::where('organization_id', $organization_id)
                ->where('general_modules_id', $module['general_modules_id'])
                ->first();
            if($checkModule){
                $checkModule->update([
                    "general_modules_id" => $module['general_modules_id'],
                    "set_status" => $module['set_status'],
                    "organization_id" => $organization_id,
                    "platform_type" => config('app.platform_type'),
                    "created_by" => $userId,
                    "updated_by" => 'user'
                ]);
            }else{
                ModulesPermissions::create([
                    "general_modules_id" => $module['general_modules_id'],
                    "set_status" => $module['set_status'],
                    "organization_id" => $organization_id,
                    "platform_type" => config('app.platform_type'),
                    "created_by" => $userId,
                    "updated_by" => 'system'
                ]);
            }
        }
        return "Modules Permissions created/ Updated successfully.";
    }

    /**
     * Get edit data
     *
     * @param integer $id
     * @return mixed
     */
    public function edit($id)
    {
        $modulesPermissions = ImsOrganizationModulesInBooks::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$modulesPermissions) {
            abort(404, "There are no Permissions registered by this id");
        }

        return $modulesPermissions;
    }

    /**
     * Update a Modules Permissions
     *
     * @param array $data
     * @param integer $id
     */
    public function update($data, $id)
    {
        $modulesPermissions = ImsOrganizationModulesInBooks::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$modulesPermissions) {
            abort(404, "There are no Permissions registered by this id");
        }

        $modulesPermissions->update([
            'status' => !empty($data['status']) ? $data['status'] :1,
            'permissions' => json_encode($data['permissions']),
        ]);
//        broadcast(new RoleUpdateEvent($role))->toOthers();
    }

    /**
     * Delete a Modules Permissions
     *
     * @param integer $id
     */
    public function destroy($id)
    {
        $modulesPermissions = ImsOrganizationModulesInBooks::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$modulesPermissions) {
            abort(404, "There are no roles registered by this id");
        }

//        if (ImsOrganizationModulesInBooks::isRoleInUse($id)) {
//            abort(422, "Assigned roles cannot be deleted");
//        }

        $modulesPermissions->delete();
    }

    /**
     * Returns current user role.
     * @return \Illuminate\Http\JsonResponse
     */
    public function currentUserRoles()
    {
        //$org = Organization::where(['id' => request()->get('_current_user')->current_organization_id])->first();
        $user = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('user_id', request()->get('_current_user')->id)
            ->first();
        $role = Role::find($user->role_id);
        /*if(isset($org->readonly) && $org->readonly == 1) {
            $allPermissions = $this->getOnlyViewPermissions();
            $role->permissions = $allPermissions;
            return $role;
        } else {*/
            $role->permissions = json_decode($role->permissions);
            return $role;
       // }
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
}