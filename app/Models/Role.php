<?php

namespace App\Models;

use App\Models\BaseModel;
use App\Models\Organization\OrganizationUser;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends BaseModel
{
    use SoftDeletes;

    protected $table = "roles";

    protected $fillable = [
        'name',
        'type',
        'slug',
        'permissions',
        'created_by',
        'organization_id',
        'platform_type',
        'description'
    ];

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

//    public function getPermissionsAttribute($value){
//        return json_decode($value);
//    }

    /**
     * Checks if a role exists in the current organization
     * @param integer $id
     * @return mixed
     */
    public static function doesRoleExist($id)
    {
        return Role::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    /**
     * Checks if a role has been already assigned to an user
     *
     * @param integer $id
     * @return mixed
     */
    public static function isRoleInUse($id)
    {
        $role = Role::find($id);
        $isRoleAssignedToUser = OrganizationUser::where('role_id', $role->id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
        $isRoleAssignedToInvitee = Invite::where('role_id', $role->id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
        if($isRoleAssignedToUser || $isRoleAssignedToInvitee) {
            return true;
        }
    }

    /**
     * Checks if role is of type sales
     *
     * @param integer $id
     * @return mixed
     */
    public static function isRoleOfTypeSales($id)
    {
        return Role::where('id', $id)
            ->where('type', 'sales')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    /**
     * Checks slug of role
     *
     * @param integer $id
     * @param string $slug
     * @return mixed
     */
    public static function checkRoleSlug($id, $slug)
    {
        return Role::where('id', $id)
            ->where('slug', $slug)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }
}
