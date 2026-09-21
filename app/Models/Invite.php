<?php

namespace App\Models;

use App\Models\BaseModel;
use App\Models\Organization\OrganizationUser;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invite extends BaseModel
{
    use SoftDeletes;

    protected $table = "invites";

    protected $fillable = [
        'name',
        'email',
        'token',
        'token_date',
        'has_joined',
        'role_id',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    /**
     * @param $value
     * @return array|mixed
     */
//    public function getPlatformTypeAttribute($value)
//    {
//        if(is_array(json_decode($value, true))){
//            if(!empty($value)) {
//                $decode_arr = json_decode($value);
//                $value = implode(",", $decode_arr);
//            }
//        }
//        return $value;
//    }

    /**
     * @param $email
     * @return mixed
     */
    public function checkIfUserHasBeenInvited($email)
    {
        //dd(request()->get('_current_user')->current_organization_id);
        return Invite::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('email', $email)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->exists();
    }

    /**
     * @param $id
     * @return mixed
     */
    public static function doesInviteeExist($id)
    {
        return Invite::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->where('id', $id)
            ->exists();
    }

    /**
     * checks if invitee has already accepted invite
     *
     * @param integer $id
     * @return mixed
     */
    public static function hasInviteeJoinedTheOrganization($id)
    {
        return Invite::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->where('id', $id)
            ->where('has_joined', 1)
            ->exists();
    }

    public function role()
    {
        return $this->hasOne('App\Models\Role', 'id', 'role_id');
    }
    public static function checkSalesManagerExist($roleId){
        $role = Role::where('id',$roleId)->whereJsonContains('platform_type',config('app.platformtype_name'))
            ->where('slug','sales_manager')->first();
        if($role){
            $organizationUser = OrganizationUser::where('role_id',$roleId)
                ->whereJsonContains('platform_type',config('app.platformtype_name'))
                ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
            if($organizationUser){
                return true;
            }else{
                return false;
            }
        }
        return false;
    }
}
