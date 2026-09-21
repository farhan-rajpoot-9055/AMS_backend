<?php

namespace App\Services\User;

use App\Events\DeleteUserEvent;
use App\Events\RoleSwitchEvent;
use App\Models\Invite;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\ResetPasswordCode;
use App\Models\Role;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
use App\Services\Invite\InviteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Mail\UserConfirmationMail;

use Illuminate\Support\Facades\App;

class UserService
{
    /**
     * @var User
     */
    private $user;
    private $activityLogService;
    private $checkEmailService;

    /**
     * UserService constructor.
     */
    public function __construct()
    {
        $this->user = new User();
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
        $this->invitesService = new InviteService();
    }

    /**
     * Returns list of organization users
     *
     * @return mixed
     */
//    public function list($view,$page,$search,$userId,$filter = null)
//    {
//        $allUser = User::select('users.*', 'roles.name as role_name', 'roles.type as role_type', 'organization_user.status as status')
//        ->join('organization_user', function ($join) {
//            $join->on('organization_user.user_id', 'users.id')
//                ->where('organization_user.organization_id', request()->get('_current_user')->current_organization_id)->whereNull('organization_user.deleted_at');
//        })
//        ->join('roles', 'roles.id', 'organization_user.role_id')
//        ->orderBy('users.name', 'asc')
//        ->whereNull('users.deleted_at');
//
//        if($filter == 'active'){
//            $allUser = $allUser->where('organization_user.status',1);
//        }elseif ($filter == 'in_active'){
//            $allUser = $allUser->where('organization_user.status',0);
//        }
//        $superAdmin = $allUser->where('roles.id',1)->get();
//        $user = $allUser->WhereJsonContains('users.platform_type',config('app.platformtype_name'));
//       /* if($filter == 'active'){
//            $user = $user->where('organization_user.status',1);
//        }elseif ($filter == 'in_active'){
//            $user = $user->where('organization_user.status',0);
//        }*/
//        // ->get();
//        if($search){
//            $users = $user->where('users.name', 'like', '%' .$search. '%' )
//                ->orderByRaw('CASE
//                WHEN users.name LIKE "'.$search.'%" THEN 1
//                WHEN users.name LIKE "%'.$search.'%" THEN 2
//                ELSE 3
//                END');
//        }
//
//        if($userId){
//            $users = $user->where('users.id', $userId);
//        }
//        if($view){
//            $users = $user->paginate($view);
//        }else{
//            $users = $user->get();
//        }
//        $users = $superAdmin->merge($user);
//        return $users;
//
//    }
    public function list($view,$page,$search,$userId,$filter = null)
    {
//        $allUser = User::select('users.*', 'roles.name as role_name', 'roles.type as role_type', 'organization_user.status as status')
//        ->join('organization_user', function ($join) {
//            $join->on('organization_user.user_id', 'users.id')
//                ->where('organization_user.organization_id', request()->get('_current_user')->current_organization_id)->whereNull('organization_user.deleted_at');
//        })
//        ->join('roles', 'roles.id', 'organization_user.role_id')
//        ->orderBy('users.name', 'asc')
//        ->whereNull('users.deleted_at');
        $allUser = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id);
        if($filter == 'active'){
            $allUser = $allUser->where('status',1);
        }elseif ($filter == 'in_active'){
            $allUser = $allUser->where('status',0);
        }
        $allUser = $allUser->WhereJsonContains('platform_type',config('app.platformtype_name'));
        $userIds = $allUser->pluck('user_id')->toArray();
        $user = User::select('users.*', 'roles.name as role_name', 'roles.type as role_type', 'organization_user.status as status')
            ->join('organization_user', function ($join) {
                $join->on('organization_user.user_id', 'users.id')
                    ->where('organization_user.organization_id', request()->get('_current_user')->current_organization_id)
                    ->WhereJsonContains('organization_user.platform_type',config('app.platformtype_name'))
                    ->whereNull('organization_user.deleted_at');
            })
            ->join('roles', 'roles.id', 'organization_user.role_id')
            ->orderBy('users.name', 'asc')
            ->whereNull('users.deleted_at')
            ->whereIn('users.id',$userIds);
        if($search){
            $users = $user->where('users.name', 'like', '%' .$search. '%' )
                ->orderByRaw('CASE
                WHEN users.name LIKE "'.$search.'%" THEN 1
                WHEN users.name LIKE "%'.$search.'%" THEN 2
                ELSE 3
                END');
        }

        if($userId){
            $users = $user->where('users.id', $userId);
        }
        if($view){
            $users = $user->paginate($view);
        }else{
            $users = $user->get();
        }
        return $users;

    }
    /**
     * Returns list of organization users including invited Users
     *
     * @return mixed
     */
    public function allUsers($view,$page,$search,$userId,$filter,$orderBy,$sortBy)
    {
        $organizationsUsers = $this->list($view,$page,$search,$userId,$filter)->toArray();
        $invitedUsers =  with(new InviteService())->list()->toArray();
        foreach ($invitedUsers as $key=>$list){
            $platform = json_decode($list['platform_type']);
            $value = implode(",", $platform);
            $invitedUsers[$key]['platform_type'] = $value;
        }
        //for all organization Users
        if($organizationsUsers){
            foreach ($organizationsUsers as $key=>$organizationUser){
                $organizationsUsers[$key]['is_invited'] = 0;
            }
        }
        //for all invited users
        if($invitedUsers){
            foreach ($invitedUsers as $key=>$invitedUser){
                $invitedUsers[$key]['is_invited'] = 1;
            }
        }
        //result of all users
        $allUsers = array_merge($organizationsUsers,$invitedUsers);
        if(isset($orderBy)){
            $allUsers = $orderBy == 'desc' ? array_values(collect($allUsers)->sortByDesc($sortBy)->toArray()) :
                array_values(collect($allUsers)->sortBy($sortBy)->toArray());
        }
        //filter result
        if(isset($filter)){
            switch ($filter){
                case 'all' :
                    break;
                case 'invited' :
                    $allUsers = $invitedUsers;
                    break;
                case 'active' :
                    $allUsers = $organizationsUsers;
                    break;
                case 'in_active' :
                    $allUsers = $organizationsUsers;
                    break;
            }
        }
        return $allUsers;
    }

    /**
     * Returns data required for organization user edit
     *
     * @param integer $userId
     * @return mixed
     */
    public function getOrganizationUserEditData($userId)
    {
        $data = [];
        $organizationUser = OrganizationUser::where('user_id', $userId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$organizationUser) {
            abort(404, "There are no users registered by this id in this organization.");
        }
        //$data['user_info'] = User::select('users.name', 'users.email', 'invites.name as invite_name', 'roles.id as role_id', 'roles.name as role_name')
        $data['user_info'] = User::select('users.name', 'users.email', 'users.name as invite_name', 'roles.id as role_id', 'roles.name as role_name')
            ->where('users.id', $userId)
            //->join('organization_user', 'organization_user.user_id', 'users.id')
            ->join('organization_user', function ($join) {
              $join->on('organization_user.user_id', 'users.id')
                ->where('organization_user.organization_id', request()->get('_current_user')->current_organization_id)->whereNull('organization_user.deleted_at');
            })
            ->join('roles', 'roles.id', 'organization_user.role_id')
           // ->join('invites', 'invites.email', 'users.email')
            ->where('organization_user.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('users.deleted_at')
            ->first();
        $data['roles'] = Role::select( DB::raw('(roles.name) AS label'),'roles.id', 'roles.name')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->get();
        return $data;
    }

    /**
     * Update organization user info
     *
     * @param $data
     * @param integer $userId
     */
    public function organizationUserUpdate($data, $userId)
    {
        $user = User::where('id', $userId)->first();
        $invite = Invite::where('email', $user->email)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        $role = Role::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $data['role_id'])
            ->first();
        $organizationUser = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('user_id', $userId)
            ->first();
        $previousRoleId = $organizationUser->role_id;

        DB::beginTransaction();
        if($invite) {
            $invite->update(['name' => $data['name']]);
        }
        $organizationUser->update(['role_id' => $data['role_id']]);
        $user->update(['name' => $data['name']]);
        DB::commit();

//        dd($previousRoleId);
        broadcast(new RoleSwitchEvent($user->id, $role, $previousRoleId))->toOthers();
    }

    public function organizationUserDelete($userId)
    {
        DB::beginTransaction();
        $organizationUser = OrganizationUser::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('user_id', $userId)
            ->first();
        if (!$organizationUser) {
            abort(404, "There are no users registered by this id in this organization.");
        }
        if ($organizationUser->role_id == 1) {
            abort(422, 'You can not delete super admin');
        }
        $user = User::where('id', $userId)->first();
        if (request()->get('_current_user')->id == $userId) {
            abort(422, "You can not delete yourself from an organization.");
        }
        if (request()->get('_current_user')->id == $userId) {
            abort(422, "You can not delete yourself from an organization.");
        }
        $hasTransaction = User::hasTransaction($userId, request()->get('_current_user')->current_organization_id);

        if($hasTransaction){

            abort(422, "This user cannot be deleted because there are associated transactions linked to it.");

        }
        $invite = Invite::where(['organization_id' => request()->get('_current_user')->current_organization_id,'email' => $user->email])->first();
        if($invite){
            $invite->delete();
        }
        $organizationUser->delete();
        DB::commit();
        broadcast(new DeleteUserEvent($user->id, request()->get('_current_user')->current_organization_id, false, true))->toOthers();
    }

    /**
     * Sends user confirmation email after registration
     */
    private function sendUserConfirmationMail()
    {
        $emailStatus = $this->checkEmailService->checkEmail($this->user->email);
        if($emailStatus['status']) {
            Mail::to($this->user)->send(new UserConfirmationMail(
                $this->user->email,
                'Confirm your Books account',
                $this->user->name,
                app('request')->header('origin') . '/account/confirm?token=' . $this->user->confirm_token
            ));
        }
    }

    /**
     * Registers a new user
     *
     * @param $data
     * @return User
     */
    public function store($data)
    {
        $this->user = User::create([
            'name' => !empty($data['name']) ? $data['name'] : null,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'confirm_token' => uniqid() . md5(time()),
            'confirm_token_date' => date('Y-m-d'),
            'user_status' => 'not confirmed',
            'basic_role_id' => 1,
            'platform_type' => config('app.platform_type'),

        ]);
        if (!App::environment('testing')) {
            $this->sendUserConfirmationMail();
        }
        return $this->user;
    }

    public function reconfirm($user)
    {
      $this->user = User::where('id', $user->id)->first();
      if (!App::environment('testing')) {
        $this->sendUserConfirmationMail();
      }
      return $this->user;
    }

    /**
     * get data needed for user update
     *
     * @return mixed
     */
    public function getEditData()
    {
        $user = User::where('id', request()->get('_current_user')->id)->first();
        return $user->makeHidden(['confirm_token', 'confirm_token_date'])->toArray();
    }

    /**
     * Update user details
     *
     * @param $data
     */
    public function update($data)
    {
        $user = User::where('id', request()->get('_current_user')->id)->first();
        $user->update([
            'name' => $data['name'],
            'phone' => isset($data['phone']) ? $data['phone'] : null
        ]);
    }

    /**
     * Reset user password
     *
     * @param $data
     * @return \Illuminate\Http\JsonResponse
     */
    public function passwordReset($data)
    {
        $user_id = request()->_current_user->id;
        $user_email = request()->_current_user->email;
        $checkCode = $this->checkCode($user_id, $user_email, $data['code']);
        if($checkCode == 'found'){
            /*if (!Hash::check($data['current_password'], request()->get('_current_user')->password)) {
                abort(422, 'Invalid current password');
            }*/

            User::find(request()->get('_current_user')->id)
                ->update([
                    "password" => $data['password']
                ]);
            $reset_password = ResetPasswordCode::where('user_id',request()->get('_current_user')->id)->first();
            if($reset_password){
                $reset_password->used = true;
                $reset_password->save();
            }
        } else{
            abort(422, $checkCode);
        }

    }

    public function checkCode($user_id, $user_email, $code){
        $resetPassword = ResetPasswordCode::where(['email'=>$user_email, 'user_id' => $user_id])->first();
        if(!$resetPassword){
            return 'Invalid Code not Found';
        }
        $date_now = date("Y-m-d H:i:s"); // this format is string comparable
        if($resetPassword->used){
            return 'Code is Expired';
        }
        if ($date_now <= $resetPassword->expire_time) {
            if($code == $resetPassword->reset_code) {
                return 'found';
            }else{
                return 'Invalid Code';
            }
        }
        return 'Time Expired';
    }

    /**
     * Store a new invited user
     *
     * @param array $data
     * @return User
     */
    public function storeInvitedUser($data)
    {
        $inviteDetails = Invite::where(['email' => $data['email'], 'token' => $data['invitation_token'], 'has_joined' => 0])
            ->whereJsonContains('platform_type',config('app.platformtype_name')) //books
            ->first();

        if (!$inviteDetails) {
            abort(422, "Your invitation may have been deleted");
        }

        $this->user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'confirm_token' => uniqid() . md5(time()),
            'confirm_token_date' => date('Y-m-d'),
            'user_status' => 'confirmed',
            'platform_type' => config('app.platform_type'),
        ]);

        OrganizationUser::create([
            "user_id" => $this->user->id,
            "role_id" => $inviteDetails->role_id,
            "organization_id" => $inviteDetails->organization_id,
            "platform_type" => config('app.platform_type'),
        ]);

        $inviteDetails->update([ "has_joined" => 1 ]);
        User::logActivity($this->user->id, User::SIGN_UP_LOG_SUBJECT, $inviteDetails->organization_id);
        return $this->user;
    }

    /**
     * User mark as active or inactive
     *
     * @param integer $contactId
     * @param string $status
     * @return mixed
     */
    public function markAsActiveOrInactive($userId, $status)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $organizationUser = OrganizationUser::where(['user_id'=>$userId, 'organization_id'=>$organizationId])->first();
        $organization = Organization::where('id',$organizationId)->first();
        if($organization->owner_id == $userId){
            abort(422,'you cannot make owner of organization '.$status);
        }

        if (!$organizationUser) {
            abort(404, 'User not found.');
        }

        DB::beginTransaction();

        $organizationUser->status = $status == 'inactive' ? 0 : 1;
        $organizationUser->save();

        $title = 'User Activities';
        $description = json_encode([
            'ip' => request()->getClientIp(),
            'auth_id' => request()->_current_user->id,
            'organization_id' => $organizationId,
        ]);
        $subject_id = $organizationUser->id;
        $subject = $status.'-organization-user';
        $model_key = $organizationUser->id;
        $model_name = "OrganizationUser";
        $this->activityLogService->store($title,null,$subject_id,$subject,$description,$model_name,$model_key);
        DB::commit();
        broadcast(new DeleteUserEvent($userId, request()->get('_current_user')->current_organization_id, $organizationUser->status, false ))->toOthers();
        return $organizationUser;
    }

    public function checkLimit($invite) {
        $limit = OrganizationPackagePlan::where(['organization_id' => $invite->organization_id])->select('organization_users_limit')->first();
        $users = OrganizationUser::where(['organization_id' => $invite->organization_id])->count();
        if($users < $limit->organization_users_limit) {
            return ['status' => true];
        }else {
            Invite::where(['organization_id' => $invite->organization_id, 'has_joined' => 0])->delete();
            return ['status' => false];
        }
    }

}
