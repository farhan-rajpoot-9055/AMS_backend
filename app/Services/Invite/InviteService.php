<?php

namespace App\Services\Invite;

use App\Mail\Invitation;
use App\Models\ActivityLog;
use App\Models\Invite;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\CheckLimitService;
use App\Services\EmailCheckService;
use App\Services\Role\RoleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

use Illuminate\Support\Facades\App;

class InviteService
{
    /**
     * @var
     */
    private $inviteeDetails;
    /**
     * @var RoleService
     */
    private $roleService;

    private $activityLogService;
    private $checkEmailService;

    public function __construct()
    {
        $this->roleService = new RoleService();
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
    }

    /**
     * fetch list of pending invites
     *
     * @return mixed
     */
    public function list($sortBy = 'name', $orderBy = 'desc', $view = null)
    {
        $inviteList = Invite::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('has_joined', '!=', 1)
            ->with(['role'])
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))  //books
            ->orderBy($sortBy, $orderBy);
        if ($view) {
            return $inviteList->paginate($view);
        }

        return $inviteList->get();
    }


    /**
     * Fetches data needed for invite create
     * @return mixed
     */
    public function getCreateData()
    {
        return $this->roleService->list();
    }

    /**
     * Invite someone to join the organization
     *
     * @param array $data
     * @return mixed
     */
    public function inviteNewUser($data)
    {
        $checkSalesManager = Invite::checkSalesManagerExist($data['role_id']);
        if($checkSalesManager){
            abort(422, 'Your organization already has a sales manager');
        }
        DB::beginTransaction();
        $this->inviteeDetails = Invite::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'has_joined' => 0,
            'role_id' => $data['role_id'],
            'token' => uniqid() . md5(time()),
            'token_date' =>  date('Y-m-d'),
            'created_by' => request()->get('_current_user')->id,
            'platform_type' => config('app.platform_type'),
        ]);

        $this->sendInvitation($this->inviteeDetails->id);
        DB::commit();
        return $this->inviteeDetails->makeHidden(['token'])->toArray();
    }

    /**
     * send another invite to the invitee
     *
     * @param integer $id
     */
    public function inviteAgain($id)
    {
        $invite = Invite::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $id)
            ->first();
        if(!$invite) {
            abort(404, "There are no invitees registered by this id");
        }

        if(Invite::hasInviteeJoinedTheOrganization($id)) {
            abort(404, "Invitee has already accepted your invitation.");
        }
        DB::beginTransaction();
        $invite->update([
            'token' =>  uniqid() . md5(time()),
            'token_date' =>  date('Y-m-d'),
        ]);
        $this->sendInvitation($id);
        DB::commit();
    }

    /**
     * send invitation via mail
     *
     * @param integer $id
     */
    public function sendInvitation($id)
    {
        $inviteeDetails = Invite::find($id);
        $organizationDetails = Organization::find($inviteeDetails->organization_id);
        $inviterDetails = User::find($inviteeDetails->created_by);

        $emailStatus = $this->checkEmailService->checkEmail($inviteeDetails->email);
        if($emailStatus['status']) {
            Mail::to($inviteeDetails)->send(new Invitation(
              $organizationDetails,
              $inviteeDetails,
              $inviterDetails,
              "Join " . $organizationDetails->name . "'s SeeBiz Books Account"
            ));
        }
    }


    /**
     * Fetch data needed for editing an invite
     *
     * @param integer $id
     * @return array
     */
    public function getEditData($id)
    {
        if(!Invite::doesInviteeExist($id)) {
            abort(404, "There are no invitees registered by this id.");
        }

        $invitedUserInfo = Invite::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['role'])
            ->first();

        $roles = $this->roleService->list();

        return [
            'invitee_details' => $invitedUserInfo->makeHidden(['token'])->toArray(),
            'roles' => $roles
        ];
    }

    /**
     * Update invitee info
     *
     * @param array $data
     * @param integer $id
     */
    public function update($data, $id)
    {
        $invite = Invite::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $id)
            ->first();
        if (!$invite) {
            abort(404, "There are no invitees registered by this id.");
        }

        $invite->update([
            "name" => $data['name'],
            "role_id" => $data['role_id']
        ]);
    }

    /**
     * Deletes an invite
     *
     * @param integer $id
     */
    public function destroy($id)
    {
        $invitedUser = Invite::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if(!$invitedUser) {
            abort(404, "There are no invitees registered by this id.");
        }
        if($invitedUser->has_joined != 0) {
            abort(422, "Invitee has already joined your organization");
        }

        $invitedUser->delete();
    }

    /**
     * Verifies invite token and checks if invitee is already a member of the organization
     *
     * @param $token
     * @return mixed
     */
    public function acceptInvite($token)
    {
        $invitedUser = Invite::where('token', $token)->where('platform_type',config('app.platform_type'))->first();
        if(!$invitedUser) {
            abort(422, "Your invitation is deleted or expired");
        }
//        for books only
//        $status = $this->checkLimit($invitedUser);
        $status['status'] = true;
        if($status['status']) {
            $user = User::where('email', $invitedUser->email)->first();

            $user ? $data['new_user'] = false : $data['new_user'] = true;

            $data['name'] = $invitedUser->name;
            $data['email'] = $invitedUser->email;

            DB::beginTransaction();

            if(!$data['new_user']) {
                OrganizationUser::create([
                    "user_id" => $user->id,
                    "role_id" => $invitedUser->role_id,
                    "organization_id" => $invitedUser->organization_id,
                    "status" => true,
                    "platform_type" => $invitedUser->platform_type,
                    "created_by_platform" => $invitedUser->platform_type
                ]);

                $invitedUser->update([
                    'has_joined' => 1
                ]);

//                SummaryFields::updateOrganization($user->id, 'add access');
            }

            DB::commit();

            return $data;
        } else {
            abort(422, "Your invitation is deleted or expired");
        }
    }

    public function checkLimit($invite) {
        return ['status' => true];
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