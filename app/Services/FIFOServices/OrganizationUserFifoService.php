<?php

namespace App\Services\FIFOServices;

use App\Models\Invite;
use App\Models\Organization\OrganizationUser;

class OrganizationUserFifoService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        //echo 'org users org id: '. $organizationId;
        //echo "\r\n";
        $org_users = OrganizationUser::with(['users', 'role'])->where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        //echo ' total org users ' . count($org_users);
        //echo "\r\n";
        $count = 1;
        if(count($org_users) <= $package->organization_users_limit) {
            return $org_users;
        }
        if($package->organization_users_limit == null){
            return $org_users;
        }

        $users = [];
        $limit = $package->organization_users_limit -1;

        foreach($org_users as $org_user){
            if($org_user->role->name != 'Super Admin'){
                //echo 'user id is '. $org_user->id . ' and name is ' . $org_user->users->name;
                //echo "\r\n";
                $users[] = $org_user;
            }
        }
        //dd($limit);

        foreach ($users as $key=>$org_user) {
                if($count <= $limit) {
                    //echo $org_user->id . ' not de activated ----- count '. $org_user->users->name . ' ' .$count;
                    //echo "\r\n";
                    $count++;
                } else {
                    //echo $org_user->id . ' de activated ----- count '. $org_user->users->name. ' ' .$count;
                    //echo "\r\n";
                    $org_user->status = 0;
                    $org_user->save();
                }
            }

        // when limit is complete, extra invited users will be deleted
        $invitedUsers = Invite::where(['organization_id' => $organizationId, 'has_joined' => 0])->get();
        if(count($invitedUsers) > 0) {
            foreach ($invitedUsers as $invitedUser) {
                $invitedUser->delete();
            }
        }
        return $org_users;
    }
}
