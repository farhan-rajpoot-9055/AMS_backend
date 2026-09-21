<?php
/*
 * Get disk name against PlatformType By id
 * @param integer $id
 * @param string $platformType
 * return string
 *
 */
function GetDiskNameByPlatformTypeById($id,$platformType='organization'){
    if (!config('constants.UPLOAD_TO_CLOUD')) {
        return 'public';
    }
    if($id) {
        if ($platformType == 'organization') {
            $organization = \App\Models\Organization\Organization::where('id', $id)->first();
            if($organization){
                $org_platformType = $organization->created_by_platform;
                if($org_platformType == "ims"){
                    $diskName = "s3_ims";
                }elseif($org_platformType == "books"){
                    $diskName = "s3_books";
                }else{
                    $diskName = "s3_expense";
                }
                return $diskName;
            }
        }else{
            return 'Invalid Organization.';
        }
    }else{
        return 'Incorrect Organization ID.';
    }
}

