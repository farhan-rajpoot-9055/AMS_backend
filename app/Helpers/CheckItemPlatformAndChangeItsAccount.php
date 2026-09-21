<?php
use App\Models\Account\ImsBmsAccountsPivot;
use App\Models\Organization\Organization;
/**
 * check Estimate Modules permission before converting estimate to SO or Invoice
 * @param $userId
 * @param $organizationId
 * @param $moduleName
 * @return string
 */
function CheckItemPlatformAndChangeItsAccount($organizationId,$accountId)
{
    $bmsAccount = null;
    if($accountId){
        $associatedAccount = ImsBmsAccountsPivot::where('organization_id',$organizationId)->where('ims_account_id',$accountId)->first();
        if($associatedAccount){
            $bmsAccount['id'] = $associatedAccount->bms_account_id;
        }else{
            $associatedAccount = ImsBmsAccountsPivot::where('organization_id',$organizationId)->where('bms_account_id',$accountId)->first();
            if($associatedAccount){
                $bmsAccount['id'] = $associatedAccount->bms_account_id;
            }
        }
    }
    return $bmsAccount;

}

function checkOrganizationPlatformType($organizationId){
    $platformType = '["books"]';
    $organization = Organization::where('id',$organizationId)->first();
    if($organization->platform_type == '["ims","books"]'){
        $platformType =  '["ims","books"]';
    }
    return $platformType;
}