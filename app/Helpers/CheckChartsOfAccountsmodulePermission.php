<?php

/**
 * check Estimate Modules permission before converting estimate to SO or Invoice
 * @param $userId
 * @param $organizationId
 * @param $moduleName
 * @return string
 */
function CheckChartsOfAccountsmodulePermission($organizationId, $moduleName )
{
     $modulesPermission =  DB::table('modules_permissions')
            ->join('general_modules', 'modules_permissions.general_modules_id', '=', 'general_modules.id')
            ->select('modules_permissions.*', 'general_modules.slug')
            ->where('organization_id', $organizationId)
            ->where('general_modules.slug', $moduleName)
            ->first();
        if(empty($modulesPermission) || $modulesPermission->set_status == 0){
           return false;
        }
    return true;
}