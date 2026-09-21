<?php
use App\Models\FilterPreferences\UserFilterPreferences;
/**
 * @param $moduleName
 */
function UserFilterPreference($moduleName)
{
    $date_range = null;
    $start = null;
    $end = null;
    $contactId = null;
    $status = null;
    $userId = request()->_current_user->id;
    $currentBalanceFilter = null;
    $currentBalanceStartRange = 0;
    $currentBalanceEndRange = 0;
    $categoryId = null;
    $stockStatus = null;
    $type = null;
    $account_category_id = null;
    $account_type_id = null;
    $account_subtype_id = null;
    $added_by = null;
    $organizationId = request()->_current_user->current_organization_id;

    $userFilterSetting = UserFilterPreferences::where('slug', $moduleName)
    ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userFilterSetting){
            $userFilterSetting =  \App\Models\FilterPreferences\GeneralFilterPreferences::where('slug', $moduleName)
                ->first();
        }
        if($userFilterSetting){
            $userFilterPreference = json_decode($userFilterSetting->preferences,true);
            foreach ($userFilterPreference as $key=>$preference) {
                if($preference['slug'] == 'date_range'){
                    if($preference['id']){
                        $date_range = $preference['id'];
                    }
                    if($date_range == 'custom'){
                        $start = $preference['start'];
                        $end = $preference['end'];
                    }
                }
                if($preference['slug'] == 'customer_id'){
                    if($preference['id']){
                        $contactId = $preference['id'];
                    }
                }
                if($preference['slug'] == 'status'){
                    if($preference['id']){
                        $status = $preference['id'];
                    }
                }
                if($preference['slug'] == 'current_balance'){
                    if($preference['id']){
                        $currentBalanceFilter = $preference['id'];
                    }
                    if($currentBalanceFilter == 'is_between'){
                        $currentBalanceStartRange = $preference['start_range'];
                        $currentBalanceEndRange = $preference['end_range'];
                    }  
                }
                if($preference['slug'] == 'category_id'){
                    if($preference['id']){
                        $categoryId = $preference['id'];
                    }
                }
                if($preference['slug'] == 'stock_status'){
                    if($preference['id']){
                        $stockStatus = $preference['id'];
                    }
                }
                if($preference['slug'] == 'type'){
                    if($preference['id']){
                        $type = $preference['id'];
                    }
                }
                if($preference['slug'] == 'account_category_id'){
                    if($preference['id']){
                        $account_category_id = $preference['id'];
                    }
                }
                if($preference['slug'] == 'account_type_id'){
                    if($preference['id']){
                        $account_type_id = $preference['id'];
                    }
                }
                if($preference['slug'] == 'account_subtype_id'){
                    if($preference['id']){
                        $account_subtype_id = $preference['id'];
                    }
                }
                if($preference['slug'] == 'added_by'){
                    if($preference['id']){
                        $added_by = $preference['id'];
                    }
                }
            }
        }
    return [
        'date_range' => $date_range,
         'start' => $start,
         'end'=> $end,
         'contact_id'=> $contactId,
         'status'=> $status,
         'current_balance_filter'=> $currentBalanceFilter,
         'current_balance_start_range'=> $currentBalanceStartRange,
         'current_balance_end_range'=> $currentBalanceEndRange,
         'category_id'=> $categoryId,
         'stock_status'=> $stockStatus,
         'type'=> $type,
         'account_category_id'=> $account_category_id,
         'account_type_id'=> $account_type_id,
         'account_subtype_id'=> $account_subtype_id,
         'added_by'=> $added_by
        ];

}
