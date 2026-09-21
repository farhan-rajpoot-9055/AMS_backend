<?php

namespace App\Services\Role;

use App\Events\RoleUpdateEvent;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\Preference;
use App\Models\Role;
use DB;
//use App\Events\RoleUpdateEvent;
//use function GuzzleHttp\json_encode;

class RoleService
{
    /**
     * Fetch role list
     *
     * @return mixed
     */
    public function list($sortBy = 'name', $orderBy = 'desc', $view = null, $search = null)
    {
        $result =  Role::select( DB::raw('(name) AS label'),'roles.*','roles.created_at as created_on')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->WhereJsonContains('platform_type',config('app.platformtype_name')); //books

        if (isset($search)) {
           $result = $result
               ->where('roles.name', 'like', '%' .$search. '%' )
               ->orWhere('roles.description', 'like', '%' .$search. '%' )
               ->orderByRaw('CASE
                    WHEN roles.name LIKE "'.$search.'%" THEN 1
                    WHEN roles.name LIKE "%'.$search.'%" THEN 2
                    WHEN roles.description LIKE "'.$search.'%" THEN 3
                    WHEN roles.description LIKE "%'.$search.'%" THEN 4
                    ELSE 5
                    END');
        }

        if($sortBy != 'total_users' && $sortBy != 'role'){
            $result = $result->orderBy($sortBy, $orderBy);
        }
        if($sortBy == 'role'){
            $result = $result->orderBy('roles.name', $orderBy);
        }
        $result = $result->get();
        if($result){
            foreach ($result as $key=>$invitedUser){
                $result[$key]['total_users'] = organizationUser::
                where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->where('role_id' , $invitedUser->id)
                    ->count();
            }
        }
        if($sortBy == 'total_users' ){
            $result = $orderBy == 'desc' ? array_values($result->sortByDesc($sortBy)->toArray()) :
                     array_values($result->sortBy($sortBy)->toArray());
        }

        return $result;

        // if ($view) {
        //  return $result->paginate($view);
        // }
        // return $result->get();
    }

    /**
     * Get create data
     *
     * @return mixed
     */
    public function create()
    {
        $pref = Preference::where(['type'=>'roles','organization_id'=>request()->get('_current_user')->current_organization_id])->first();
        return ['role_preferences' => ($pref) ? json_decode($pref->preferences) : null];
    }

    /**
     * Add a new role
     *
     * @param $data
     * @return mixed
     */
    public function store($data)
    {
        if(!isset($data['permissions']['ContactCreate'])) {
            $data['permissions']['ContactCreate'] = true;
        }
        if(!isset($data['permissions']['ContactView'])) {
            $data['permissions']['ContactView'] = true;
        }
        if(!isset($data['permissions']['ContactEdit'])) {
            $data['permissions']['ContactEdit'] = true;
        }
        if(!isset($data['permissions']['ContactDelete'])) {
            $data['permissions']['ContactDelete'] = true;
        }
        return Role::create([
            'name' => $data['name'],
            'type' => !empty($data['sales_person']) ? 'sales' : null,
            'platform_type' => config('app.platform_type'),
            'permissions' => json_encode($data['permissions']),
            'slug' => (isset($data['slug']) && !empty($data['slug'])) ? $data['slug'] : null,
            'description' => isset($data['description']) ? $data['description'] : null,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id
        ]);
    }

    /**
     * Get edit data
     *
     * @param integer $id
     * @return mixed
     */
    public function edit($id)
    {
        $role = Role::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$role) {
            abort(404, "There are no roles registered by this id");
        }
        $role->role_preferences = null;
        $pref = Preference::where(['type'=>'roles','organization_id'=>request()->get('_current_user')->current_organization_id])->first();
        if($pref){
            $role->role_preferences = json_decode($pref->preferences);
        }
        $role->permissions = json_decode( $role->permissions);
        return $role;
    }

    /**
     * Update a role
     *
     * @param array $data
     * @param integer $id
     */
    public function update($data, $id)
    {
        $role = Role::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$role) {
            abort(404, "There are no roles registered by this id");
        }
        if(!isset($data['permissions']['ContactCreate'])) {
            $data['permissions']['ContactCreate'] = true;
        }
        if(!isset($data['permissions']['ContactView'])) {
            $data['permissions']['ContactView'] = true;
        }
        if(!isset($data['permissions']['ContactEdit'])) {
            $data['permissions']['ContactEdit'] = true;
        }
        if(!isset($data['permissions']['ContactDelete'])) {
            $data['permissions']['ContactDelete'] = true;
        }
        $role->update([
            'name' => $data['name'],
            'type' => !empty($data['sales_person']) ? 'sales' : null,
            'permissions' => json_encode($data['permissions']),
            'description' => isset($data['description']) ? $data['description'] : null,
            'slug' => (isset($data['slug']) && !empty($data['slug'])) ? $data['slug'] : null,
        ]);
        broadcast(new RoleUpdateEvent($role))->toOthers();
    }

    /**
     * Delete a role
     *
     * @param integer $id
     */
    public function destroy($id)
    {
        $role = Role::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$role) {
            abort(404, "There are no roles registered by this id");
        }

        if (Role::isRoleInUse($id)) {
            abort(422, "Assigned roles cannot be deleted");
        }

        $role->delete();
    }

    /**
     * Returns current user role.
     * @return \Illuminate\Http\JsonResponse
     */
    public function currentUserRoles($creatorId = null)
    {
        $userId = isset($creatorId)?$creatorId : request()->get('_current_user')->id;
        //$org = Organization::where(['id' => request()->get('_current_user')->current_organization_id])->first();
        $user = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('user_id', $userId)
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