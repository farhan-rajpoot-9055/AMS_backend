<?php

function GetOrganizationSalesPersons($orgId,$userId)
{
    $role = \App\Models\Role::where(['slug'=>'sales_person','organization_id' => $orgId])->first();
    $orgUsers = [];
    if($role){
        $orgUsers = \App\Models\Organization\OrganizationUser::where(['organization_id' => $orgId, 'role_id' => $role->id])->get()->pluck('user_id')->toArray();
        array_push($orgUsers,$userId);
    }else{
        $orgUsers[] = $userId;
    }
    return $orgUsers;
}