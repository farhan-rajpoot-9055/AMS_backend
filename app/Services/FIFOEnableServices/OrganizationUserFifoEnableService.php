<?php

namespace App\Services\FIFOEnableServices;

use App\Models\Organization\OrganizationUser;

class OrganizationUserFifoEnableService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        $org_users = OrganizationUser::with(['users', 'role'])->where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        $count = 1;

        $users = [];
        foreach($org_users as $org_user){
            if($org_user->role->name != 'Super Admin'){
                $users[] = $org_user;
            }
        }
        // if limit is null
        if($package->warehouses_limit == null) {
            foreach ($users as $key=>$org_user) {
                if($org_user->status == 0) {
                    $org_user->status = 1;
                    $org_user->save();
                }
            }
        } else {
            $limit = $package->warehouses_limit -1;
            foreach ($users as $key=>$org_user) {
                if($count <= $limit) {
                    $org_user->status = 1;
                    $org_user->save();
                    $count++;
                } else {
                    $count++;
                }
            }
        }
        return $org_users;
    }

}
