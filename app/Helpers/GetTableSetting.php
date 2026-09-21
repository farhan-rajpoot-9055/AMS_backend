<?php

/**
 * Returns invoice/bill number for next invoice/bill
 *
 * @param string $type
 * @param integer $orgId
 *
 * @return string
 */
function GetTableSetting($slug, $userId, $orgId)
{
    $userTableSetting = \App\Models\TableSettings\UserTableSetting::where('slug',$slug)
        ->where('created_by',$userId)->where('organization_id',$orgId)->first();
    if($userTableSetting != null){
        return $userTableSetting;
    }else{
        $generalTableSetting = \App\Models\TableSettings\GeneralTableSettings::where('slug',$slug)->first();
        return $generalTableSetting;
    }
}