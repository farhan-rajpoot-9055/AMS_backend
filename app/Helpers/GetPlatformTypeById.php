<?php
/*
 * Get PlatformType By id
 * @param integer $id
 * @param string $platformType
 * return string
 *
 */
function GetPlatformTypeById($id,$platformType='organization'){
    if($id) {
        if ($platformType == 'organization') {
            $organization = \App\Models\Organization\Organization::where('id', $id)->first();
            if($organization){
                $org_platformType = $organization->created_by_platform;
                return $org_platformType;
            }else{
                return 'Incorrect Organization ID.';
            }

        } elseif($platformType == 'user') {
            $user = \App\Models\User::where('id', $id)->first();
            if($user){
                $user_platformType = $user->platform_type;
                return $user_platformType;
            }else{
                return 'Incorrect user ID.';
            }
        }else{
            return 'Incorrect Param Platform Type (organization/user)';
        }
    }else{
        return 'Incorrect ID.';
    }
}

