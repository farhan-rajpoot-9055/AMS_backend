<?php

/**
 * @param $userId
 * @param $organizationId
 * @param $moduleName
 * @return string
 */
function CheckModulesPermission($userId, $organizationId, $moduleName )
{
     $modulesPermission =  DB::table('modules_permissions')
            ->join('general_modules', 'modules_permissions.general_modules_id', '=', 'general_modules.id')
            ->select('modules_permissions.*', 'general_modules.slug')
            ->where('organization_id', $organizationId)
            ->where('general_modules.slug', $moduleName)
            ->where('set_status',1)
            ->first();
        if(empty($modulesPermission) || $modulesPermission->set_status == 0){
            abort(403, 'Module Permission Access Denied');
           
        }

    $checkOrganization = \App\Models\Organization\Organization::whereJsonContains('platform_type',config('app.ims'))
    ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();//books

    if(!empty($checkOrganization)){
        $response = [ 
            'status' => 1,
            'message' =>"shared",
            'data' => $checkOrganization
        ];
        return $response;
    }

    $checkOrganizationPlatform = \App\Models\Organization\Organization::whereJsonContains('platform_type',config('app.platformtype_name'))->first();//books

    if(!empty($checkOrganizationPlatform)){
        $response = [
            'status' => 1,
            'message' =>"unshared",
            'data' => $checkOrganizationPlatform
         ];
        return $response;
    }
        
    
}