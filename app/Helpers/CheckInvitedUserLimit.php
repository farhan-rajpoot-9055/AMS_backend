<?php

function checkInvitedUserLimit($invite) {
    // currently there is not limit for invite users in books so this will be always true until we will not implement package plans here
    return ['status' => true];
    /*$limit = \App\Model\V1\PackagePlan\OrganizationPackagePlan::where(['organization_id' => $invite->organization_id])->select('organization_users_limit')->first();
    $users = \App\Model\V1\Organization\OrganizationUser::where(['organization_id' => $invite->organization_id])->count();
    if($users < $limit->organization_users_limit) {
        return ['status' => true];
    }else {
        $pending_invites = \App\Model\V1\Invite::where(['organization_id'=>$invite->organization_id,'has_joined'=>0])->get();
        foreach ($pending_invites as $p_invite){
            $p_invite->delete();
        }
        return ['status' => false];
    }*/
}