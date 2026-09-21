<?php

function CheckPackagePlanStatus($currentOrgId)
{
    
    $currentPlan = \App\Models\PackagePlan\OrganizationPackagePlan::where(['organization_id' => $currentOrgId])->first();
    
    $data['current_plan'] = $currentPlan->name;
    $data['status'] = true; // package is not expired and not any limit matched
    $data['limit'] = 'no_limit_match'; // packaged any limit matched
    $data['limit_exceeded'] = false; // packaged any limit matched
    $data['expired'] = 'not_expired'; // package is expired
    //$data['plan'] = $currentPlan->expire_time;
    if($currentPlan->slug == 'free-package') {
        $data['status'] = false;
        $data['limit'] = 'free-package';
        $data['limit_exceeded'] = false;
        $data['expired'] = 'free-package';
        $data['pkg_type'] = 'free';
        return $data;
    }

    $earlier = new DateTime();
    $later = new DateTime($currentPlan->expire_time);
    $difference = $earlier->diff($later)->format("%r%a");
    $data['diff'] = $difference;
    if($difference <= 7 && $difference >= 0){
        $data['status'] = false;
        $data['expired'] = 'expiring_soon';
        return $data;
    }
    else if($difference < 0){
        $data['status'] = false;
        $data['expired'] = 'expired';
        return $data;
    }

    $bills = \App\Models\Bill\Bill::where(['organization_id' => $currentOrgId])
        ->whereBetween( 'created_at', [ $currentPlan->month_start, $currentPlan->month_end])->withTrashed()->count();
    //$data['bills'] = $bills;
    if($currentPlan->bills_limit !== null && $bills > $currentPlan->bills_limit) {
        $data['status'] = false;
        $data['limit'] = 'bills_limit_exceeded';
        $data['limit_exceeded'] = true;
        return $data;
    }
    $invoices = \App\Models\Invoice\Invoice::where(['organization_id' => $currentOrgId])
        ->whereBetween( 'created_at', [ $currentPlan->month_start, $currentPlan->month_end])->withTrashed()->count();
    //$data['invoices'] = $invoices;
    if($currentPlan->invoices_limit !== null && $invoices > $currentPlan->invoices_limit) {
        $data['status'] = false;
        $data['limit'] = 'invoices_limit_exceeded';
        $data['limit_exceeded'] = true;
        return $data;
    }
    $itemsLimit = \App\Models\Item\Item::where(['organization_id' => $currentOrgId, 'is_active' => true])->withTrashed()->count();
    //$data['itemsLimit'] = $itemsLimit;
    if($currentPlan->items_limit !== null && $itemsLimit > $currentPlan->items_limit) {
        $data['status'] = false;
        $data['limit'] = 'items_limit_exceeded';
        $data['limit_exceeded'] = true;
        return $data;
    }
    $wareHouses = \App\Models\Warehouse::where(['organization_id' => $currentOrgId, 'is_active' => true])->count();
    //$data['wareHouses'] = $wareHouses;
    if($currentPlan->warehouses_limit !== null && $wareHouses > $currentPlan->warehouses_limit) {
        $data['status'] = false;
        $data['limit'] = 'warehouses_limit_exceeded';
        $data['limit_exceeded'] = true;
        return $data;
    }
    $contacts = \App\Models\Contact\Contact::where(['organization_id' => $currentOrgId])->withTrashed()->count();
    //$data['contacts'] = $contacts;
    if($currentPlan->contacts_limit !== null && $contacts > $currentPlan->contacts_limit) {
        $data['status'] = false;
        $data['limit'] = 'contacts_limit_exceeded';
        $data['limit_exceeded'] = true;
        return $data;
    }
    $users = \App\Models\Organization\OrganizationUser::where(['organization_id' => $currentOrgId])->count();
    //$data['users'] = $users;
    if($currentPlan->organization_users_limit !== null && $users > $currentPlan->organization_users_limit) {
        $data['status'] = false;
        $data['limit'] = 'organization_users_limit_exceeded';
        $data['limit_exceeded'] = true;
        return $data;
    }
    return $data;          
}