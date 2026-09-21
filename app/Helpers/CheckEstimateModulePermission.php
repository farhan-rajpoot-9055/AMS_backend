<?php

/**
 * check Estimate Modules permission before converting estimate to SO or Invoice
 * @param $userId
 * @param $organizationId
 * @param $moduleName
 * @return string
 */
function CheckEstimateModulePermission($userId, $organizationId, $moduleName )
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

function EstimatePreferenceDurationUpdate($age){
    $number = (int) filter_var($age, FILTER_SANITIZE_NUMBER_INT);
    $interval = preg_replace('/[0-9]+/', '', $age);
    if($interval == ' year'){
        if($number > 9){
            $numberStr = (string) $number;
            $firstDigit = $numberStr[0];
        }else{
            $firstDigit = $number;
        }
    }else{
        if($number > 99){
            $numberStr = (string) $number;
            $firstDigit = substr($numberStr, 0, 2);
        }
        else{
            $firstDigit = $number;
        }
    }
    return $firstDigit.$interval;
}