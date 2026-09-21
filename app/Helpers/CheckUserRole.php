<?php

function CheckUserRole($user)
{
    $orgId = request()->get('_current_organization_user');
    $roleId = null;
    $salesPerson = false;
    $roleId = $orgId->role_id;
//    dd($roleId);
    if($roleId ==  1){
        $salesPerson = false;
    }else {
        $role = $orgId->role;
        if ($role->slug == 'sales_person') {
            $salesPerson = true;
        }
        if (!empty($role->slug) && $role->slug !== 'sales_person') {
            $salesPerson = $role->slug;
        }
    }
    return $salesPerson;
}