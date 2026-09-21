<?php

namespace App\Services\TableSetting;

use App\Models\Item\ItemUnit;
use App\Models\Organization\Organization;
use App\Models\TableSettings\GeneralTableSettings;
use App\Models\TableSettings\UserTableSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use function Symfony\Component\String\width;


class TableSettingService
{

    /**
     * sorting
     *
     * @param string $module
     * @param string $screenResolution
     * @return mixed
     */
    //commenting this code for backup previous work and to implement new changes
    /* public function list($module,$screenResolution)
     {
         $slug = [];
         $slug['slug'] = $module;
         $updatedFound = false;
         $userId = request()->get('_current_user')->id;
         $organizationId = request()->_current_user->current_organization_id;
         $organization = Organization::where('id', $organizationId)->first();
         $organizationOwnerId = $organization->owner_id;
         if($screenResolution == null || $screenResolution == 0 ){
             return response()->json(['message' => 'Invalid Screen Resolution.', 'status'=> 'invalid'],403);
         }
         $generalTableSettings = GeneralTableSettings::where('slug', $module)->first();
         if($userId != $organizationOwnerId){
             // get user record if owner of organization or invited user record if org owner record exist then get lockable of his record
             $userTableSetting = $this->getInvitedUserRecord($userId, $organizationId, $organizationOwnerId, $generalTableSettings, $module);
         }else{
             // get invited user record if already exist
             $userTableSetting = UserTableSetting::where('slug', $module)
                 ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
         }

         if(isset($userTableSetting) && $userTableSetting != null){
             $userTablePreference = json_decode($userTableSetting->preferences,true);
             $updatedFound = false;
             foreach ($userTablePreference as $pref){
                 if(isset($pref['user_updated']) && $pref['user_updated'] == true){
                     $updatedFound = true;
                     break;
                 }
             }
             $freezeTableWidthPercentage  = ($updatedFound == true) ? $userTableSetting->freez_table_width : "50%";
         }else{
             $userTableSetting = $generalTableSettings;
             $freezeTableWidthPercentage = '50%';
             $userTablePreference = json_decode($userTableSetting->preferences,true);
         }
         // checking freeze nd unfreeze table width according to screen resolution
         $freezeTable = $freezeTableWidthPercentage;
         $unfreezeTable = $userTableSetting->unfreez_table_width;
         $freezeTablePixels = ((float)$freezeTable * (float)$screenResolution) / 100 ."px";
         $freezeTableDefaultPixels = ((float)$userTableSetting->freez_table_width * (float)$screenResolution) / 100 ."px";
         $unfreezeTablePixels = ((float)$unfreezeTable * (float)$screenResolution) / 100 ."px";
         //get Locked and unLocked table columns Custom width
         $customUserTable = $this->lockAndUnLockColumnWidthAdjustment($userTablePreference, $unfreezeTablePixels, $screenResolution, $freezeTablePixels);
         $tableSetting = $userTableSetting;
         $tableSetting->preferences = $customUserTable['preferences'];
         // if unlocked columns count is 0, then lock columns table width is 100%
         // currently this is in testing phase and only implement on items module
         if($module){
             $tableSetting->freez_table_width = (!empty($customUserTable['unLockedPref'])) ? $tableSetting->freez_table_width : 100;
         }
         $tableSetting->max_locked_columns =(int)$tableSetting->max_locked_columns;
         $userTable =  UserTableSetting::where('slug', $module)
             ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
         if(!$userTable) {
             $tableSetting->column_reset_button = true;
         }else{
             $tableSetting->column_reset_button = false;
         }
         $tableSetting->change_auto = ($tableSetting->change_auto == 'manual') ? false : true;
         $tableSetting->activation_popup = ($tableSetting->activation_popup == 1) ? true : false;
         $tableSetting->freez_table_width_px = (count($customUserTable['unLockedPref']) == 0) ? (float)$screenResolution : (float)$freezeTableDefaultPixels;
         $tableSetting->unfreez_table_width_px = (count($customUserTable['unLockedPref']) != 0) ? (float)$unfreezeTablePixels : 0;
         // return default columns array.
         $tableSetting->default_columns =$this->getDefaultColumnsArray($module);
         return $tableSetting;
     }*/
    public function list($module,$screenResolution)
    {
        $slug = [];
        $slug['slug'] = $module;
        $updatedFound = false;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id', $organizationId)->first();
        $organizationOwnerId = $organization->owner_id;
        if($screenResolution == null || $screenResolution == 0 ){
            return response()->json(['message' => 'Invalid Screen Resolution.', 'status'=> 'invalid'],403);
        }
        $generalTableSettings = GeneralTableSettings::where('slug', $module)->first();
        if($userId != $organizationOwnerId){
            // get user record if owner of organization or invited user record if org owner record exist then get lockable of his record
            $userTableSetting = $this->getInvitedUserRecord($userId, $organizationId, $organizationOwnerId, $generalTableSettings, $module);
        }else{
            // get invited user record if already exist
            $userTableSetting = UserTableSetting::where('slug', $module)
                ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        }

        if(isset($userTableSetting) && $userTableSetting != null){
            $userTablePreference = json_decode($userTableSetting->preferences,true);
            $updatedFound = false;
            foreach ($userTablePreference as $pref){
                if(isset($pref['user_updated']) && $pref['user_updated'] == true){
                    $updatedFound = true;
                    break;
                }
            }
            $freezeTableWidthPercentage  = $userTableSetting->freez_table_width ;
        }else{
            $userTableSetting = $generalTableSettings;
            $freezeTableWidthPercentage = $generalTableSettings->freez_table_width ;
            $userTablePreference = json_decode($userTableSetting->preferences,true);
        }
        // checking freeze nd unfreeze table width according to screen resolution
        $freezeTable = $screenResolution;
        $unfreezeTable = $screenResolution;
        $freezeTablePixels = $screenResolution."px";
        $freezeTableDefaultPixels =$screenResolution."px";
        $unfreezeTablePixels = $screenResolution."px";
        //get Locked and unLocked table columns Custom width
        $customUserTable = $this->lockAndUnLockColumnWidthAdjustment($userTablePreference, $unfreezeTablePixels, $screenResolution, $freezeTablePixels);
        $tableSetting = $userTableSetting;
        $tableSetting->preferences = $customUserTable['preferences'];
        // if unlocked columns count is 0, then lock columns table width is 100%
        // currently this is in testing phase and only implement on items module
        if($module){
            $tableSetting->freez_table_width = (!empty($customUserTable['unLockedPref'])) ? $tableSetting->freez_table_width : 100;
        }
        $tableSetting->max_locked_columns =(int)$tableSetting->max_locked_columns;
        $userTable =  UserTableSetting::where('slug', $module)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userTable) {
            $tableSetting->column_reset_button = true;
        }else{
            $tableSetting->column_reset_button = false;
        }
        $tableSetting->change_auto = ($tableSetting->change_auto == 'manual') ? false : true;
        $tableSetting->activation_popup = ($tableSetting->activation_popup == 1) ? true : false;
        $tableSetting->freez_table_width_px = (count($customUserTable['unLockedPref']) == 0) ? (float)$screenResolution : (float)$screenResolution;
        $tableSetting->unfreez_table_width_px = (count($customUserTable['unLockedPref']) != 0) ? (float)$screenResolution : 0;
        // return default columns array.
        $tableSetting->default_columns =$this->getDefaultColumnsArray($module);
        $actionPref = $tableSetting->preferences;
        switch ($tableSetting->action_preference){
            case '1':
                $actionPref[1]['show_action'] = true;
                break;
            case 'last':
                $last = end($actionPref);
                $actionPref[$last['sort_order']]['show_action'] = true;
                break;
            default:
                $n = (int)$tableSetting->action_preference + 1;
                $actionPref[$n]['show_action'] = true;
                break;
        }
        $tableSetting->preferences = $actionPref;

        return $tableSetting;
    }

    /**
     * store
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id', $organizationId)->first();
        //check if organization exist
        if (!$organization) {
            return response()->json(['message' => 'Organization not found.', 'status'=> 'not_fount'], 404);
        }
        if($data['screen_resolution'] == null || $data['screen_resolution'] == 0 ){
            return response()->json(['message' => 'Invalid Screen Resolution.', 'status'=> 'invalid'],403);
        }
        if($data['freez_table_width_px'] == null || $data['freez_table_width_px'] == 0 ){
            return response()->json(['message' => 'Invalid Freez Table Resolution.', 'status'=> 'invalid'],403);
        }
        if($data['freez_table_width_px'] != $data['screen_resolution'] && $data['unfreez_table_width_px'] == null ){
            return response()->json(['message' => 'Invalid unFreez Table Resolution.', 'status'=> 'invalid'],403);
        }
        $generalSetting = GeneralTableSettings::where('slug', $data['slug'])->first();
        // check if record exist in general table  setting Table
        if (!$generalSetting) {
            return response()->json(['message' => 'Unknown Table', 'status'=> 'not_fount'], 404);
        }
        //for getting default vaule of preference according to slug from payload
        $generalTableSettingPreference = json_decode($generalSetting->preferences);
        $generalDefault = null;
        foreach ($generalTableSettingPreference as $generalPreference) {
            if ($generalPreference->slug === $data['preferences']['slug']) {
                $generalDefault = $generalPreference;
                break;
            }
        }
        $organizationOwnerId = $organization->owner_id;
        $userTableSetting = UserTableSetting::where('slug', $data['slug'])
            ->where('organization_id', $organizationId)
            ->where('created_by', $userId)->first();
        //check if requested column exist in user table setting Table
        if($data['preferences']['slug'] == 'selection' || $data['preferences']['slug'] == 'action'){
            return response()->json(['message' => 'You cannot update this column width', 'status'=> 'not_fount'], 403);
        }
        //check if record exist in user table setting Table
        if (!$userTableSetting) {
            $userTableSetting = $this->createNewRecord($generalSetting, $data, $organizationId, $organizationOwnerId, $userId);
        }
        $unfreeze_table_width_percent = $userTableSetting->unfreez_table_width;
        $unfreeze_table_width = $data['screen_resolution'] * (float)$userTableSetting->unfreez_table_width / 100 ;
        //update preference object
        $userTableSettingPreference = json_decode($userTableSetting->preferences);
        $status = $this->preferenceUpdated($userTableSettingPreference, $data, $generalDefault, $organizationId,
            $userId, $generalSetting, $unfreeze_table_width, $unfreeze_table_width_percent);
        if($status['status']){
            $userTableSetting->preferences = json_decode($status['userTableSetting']->preferences);
            return response()->json(['message' => 'Column Width Updated Successfully','table_setting' => json_decode($userTableSetting)], 200);
        }else{
            if(isset($status['suitable_width'])){
                $status['suitable_width'] = round((float)$status['suitable_width'], 2)."%";
                return response()->json(['message' => 'You cannot update this column width because it exceed 100% of freeze table width ', 'show_popup' => $status['show_popup']], 403);
//                return response()->json(['message' => 'You cannot update this column width greater than ' .$status['suitable_width'].' Or '.$status['suitable_width_px'],'data' => ['suitable_width' => $status['suitable_width'], 'suitable_width_px' => $status['suitable_width_px'] ] , 'show_popup' => $status['show_popup']], 403);
            }else{
                return response()->json(['message' => $status['message'] ,'show_popup' => $status['show_popup'] ], 403);
            }
        }
    }

    /**
     * sorting
     *
     * @param array $data
     * @return mixed
     */
    public function reorder($data)
    {
        $result = [];
        $userTableSettingPreference1= null;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
        }
        $generalSetting = GeneralTableSettings::where('slug',$data['slug'])->first();
        if (!$generalSetting) {
            return response()->json(['message' => "Unknown Table", 'status'=> 'not_fount'], 404);
        }
        $organizationOwnerId = $organization->owner_id;
        $userTableSetting = UserTableSetting::where('slug',$data['slug'])
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if (!$userTableSetting) {
            $userTableSetting = $this->createNewRecord($generalSetting, $data, $organizationId, $organizationOwnerId, $userId);
        }
        $maxLockableColumns = (int)$userTableSetting->max_locked_columns;
        $userTableSettingPreference = json_decode($userTableSetting->preferences);
        //reordering,hideColumn,LockColumn Preference of users table setting's table
        return $this->reordering($userTableSettingPreference, $data, $organizationId, $userId, $result,
            $maxLockableColumns, $organizationOwnerId);
    }

    /**
     * Update
     *
     * @param array $data
     * @param string $slug
     * @return mixed
     */
    public function update($data,$slug)
    {
        $invitedUserTableSettingPreference = [];
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
        }
        $organizationOwnerId = $organization->owner_id;
        if($userId != $organizationOwnerId){
            return response()->json(['message' => "Only Admin can update lockable Columns.", 'status'=> 'access_denied'], 403);
        }
        $generalSetting = GeneralTableSettings::where('slug',$data['slug'])->first();
        if (!$generalSetting) {
            return response()->json(['message' => "Unknown Table.", 'status'=> 'access_denied'], 403);
        }
        $userTableSettings = UserTableSetting::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userTableSettings){
            $userTableSettings = $generalSetting;
        }
        $userTableSetting = json_decode($userTableSettings['preferences']);
        foreach ($userTableSetting as $preKey=>$preference){
            foreach ($data['preferences'] as $rowKey=>$row){
                if( $preference->slug != 'selection' && $preference->slug != 'action' ){
                    if($preference->slug == $row['slug']) {
                        if ($row['slug'] != 'selection' && $row['slug'] != 'action' ) {
                            if($row['default'] == true){
                                $userTableSetting[$preKey]->default = true;
                            }else{
                                $userTableSetting[$preKey]->default = false;
                            }
                            if($row['is_lockable'] == true){
                                $userTableSetting[$preKey]->is_lockable = true;
                            }else{
                                if($userTableSetting[$preKey]->default != true && $userTableSetting[$preKey]->locked != true){
                                    $userTableSetting[$preKey]->is_lockable = false;
                                }else{
                                    $userTableSetting[$preKey]->locked = false;
                                    $userTableSetting[$preKey]->is_lockable = false;
                                }
                                if (count($row['used_by']) > 0 && count($row['used_by_user_name']) > 0){
                                    $userTableSetting[$preKey]->used_by = [];
                                    $userTableSetting[$preKey]->used_by_user_name = [];
                                }
                            }
                        }
                    }
                }
            }
        }
        $invitedUserTableSettings = UserTableSetting::where('slug',$slug)
            ->where('created_by','!=',$userId)->where('organization_id',$organizationId)->get();
        foreach ($invitedUserTableSettings as $invitedUserTableSetting){
            $invitedUser = User::where('id',$invitedUserTableSetting->created_by)->first();
            $invitedUserTableSettingPreference = json_decode($invitedUserTableSetting['preferences']);
            foreach ($invitedUserTableSettingPreference as $preKey=>$preference){
                foreach ($data['preferences'] as $rowKey=>$row){
                    if( $preference->slug != 'selection' && $preference->slug != 'action' ){
                        if($preference->slug == $row['slug']) {
                            if ($row['slug'] != 'selection' && $row['slug'] != 'action' ) {
                                if($row['default'] == true){
                                    $invitedUserTableSettingPreference[$preKey]->default = true;
                                }else{
                                    $invitedUserTableSettingPreference[$preKey]->default = false;
                                }
                                if($row['is_lockable'] == true){
                                    $invitedUserTableSettingPreference[$preKey]->is_lockable = true;
                                }else{
                                    if($invitedUserTableSettingPreference[$preKey]->default != true && $invitedUserTableSettingPreference[$preKey]->locked != true){
                                        $invitedUserTableSettingPreference[$preKey]->is_lockable = false;
                                    }else{
                                        $invitedUserTableSettingPreference[$preKey]->locked = false;
                                        $invitedUserTableSettingPreference[$preKey]->is_lockable = false;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        $makeData = [
            'module_name' => $generalSetting['module_name'],
            'slug' => $slug,
            'preferences' => json_encode($userTableSetting,true),
            'freez_table_width' => $generalSetting['freez_table_width'],
            'unfreez_table_width' => $generalSetting['unfreez_table_width'],
            'action_preference' => $generalSetting['action_preference'],
            'max_locked_columns' => $generalSetting['max_locked_columns'],
            'organization_id' => $organizationId,
            'organization_owner_id' => $organizationOwnerId,
            'platform_type' => config('app.platform_type'),
            'created_by' => $userId
        ];
        $userSetting = UserTableSetting::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        DB::beginTransaction();
        if (!$userSetting) {

            $invitedUserSettingIds = UserTableSetting::where('slug',$slug)
                ->where('created_by','!=' ,$userId)->where('organization_id',$organizationId)->pluck('id')->toArray();
            foreach ($invitedUserSettingIds as $id){
                UserTableSetting::find($id)->update(['preferences' =>json_encode($invitedUserTableSettingPreference,true),]);
            }
            $userSetting =UserTableSetting::create($makeData);
        }else{
            $invitedUserSettingIds = UserTableSetting::where('slug',$slug)
                ->where('created_by','!=' ,$userId)->where('organization_id',$organizationId)->pluck('id')->toArray();
            foreach ($invitedUserSettingIds as $id){
                UserTableSetting::find($id)->update(['preferences' =>json_encode($invitedUserTableSettingPreference,true),]);
            }
            $userSetting =$userSetting->update($makeData);
        }
        $reorder =['slug'=>$slug,'lock_column'=>$data['lock_column'],'lock_status'=>$data['lock_status']];
        $reorderStatus = $this->reorder($reorder);
        // Check if the response contains a `false` status
        if ($reorderStatus instanceof JsonResponse) {
            $responseContent = $reorderStatus->getData();
            if (isset($responseContent->status) && $responseContent->status === 'false') {
                // Rollback transaction and return error response
                DB::rollBack();
                return response()->json([
                    'message' => $responseContent->message,
                ], 403);
            }
        }

        DB::commit();
        return response()->json(['message' => 'Lockable Columns Updated Successfully'], 200);
    }

    /**
     * PUT
     *
     * @param string $slug
     * @return mixed
     */
    //commenting this code for backup previous work and to implement new changes
    /* public function reset($slug)
     {
         $userId = request()->get('_current_user')->id;
         $organizationId = request()->_current_user->current_organization_id;
         $organization = Organization::where('id',$organizationId)->first();
         if (!$organization) {
             return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
         }
         $organizationOwnerId = $organization->owner_id;
         $generalTableSetting = GeneralTableSettings::where('slug',$slug)->first();
         if(!$generalTableSetting){
             return  response()->json( ["message"=>"Record Not Found."], 404);
         }
         $generalTableSettingPreference = json_decode($generalTableSetting->preferences,true);
         $userTableSetting = UserTableSetting::where('slug',$slug)
             ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
         if(!$userTableSetting){
             return  response()->json( ["message"=>"No User Record Found."], 404);
         }

         if($userId == $organizationOwnerId){
         $update = [
             'module_name' => $generalTableSetting->module_name,
             'slug' => $slug,
             'status' => $generalTableSetting->status,
             'preferences' => $generalTableSettingPreference,
             'max_locked_columns' => $generalTableSetting->max_locked_columns,
             'change_auto' => $generalTableSetting->change_auto,
             'activation_popup' => $generalTableSetting->activation_popup,
             'freez_table_width' => $generalTableSetting->freez_table_width,
             'unfreez_table_width' => $generalTableSetting->unfreez_table_width,
             'action_preference' => $generalTableSetting->action_preference,
             'platform_type' => $generalTableSetting->platform_type
         ];
          UserTableSetting::where('slug', $slug)
             ->where('organization_id', $organizationId)
             ->where('created_by', $userId)->update($update);
             $invitedUsers = UserTableSetting::where('slug',$slug)
                 ->where('created_by','!=',$organizationOwnerId)->where('organization_id',$organizationId)->get();
             if($invitedUsers) {
                 foreach ($invitedUsers as $invitedUser) {
                     $invitedUsersPreference = json_decode($invitedUser->preferences);
                     foreach ($invitedUsersPreference as $preKey => $preference) {
                         foreach ($generalTableSettingPreference as $rowKey => $row) {
                             if ($preference->slug != 'selection' && $preference->slug != 'action') {
                                 if ($preference->slug == $row['slug']) {
                                     if ($row['slug'] != 'selection' && $row['slug'] != 'action') {
                                         if ($row['default'] == true) {
                                             $invitedUsersPreference[$preKey]->default = true;
                                         } else {
                                             $invitedUsersPreference[$preKey]->default = false;
                                         }
                                         if ($row['is_lockable'] == true) {
                                             $invitedUsersPreference[$preKey]->is_lockable = true;
                                         } else {
                                             if ($invitedUsersPreference[$preKey]->default != true && $invitedUsersPreference[$preKey]->locked != true) {
                                                 $invitedUsersPreference[$preKey]->is_lockable = false;
                                                 $invitedUsersPreference[$preKey]->locked = false;
                                             } else {
                                                 $invitedUsersPreference[$preKey]->locked = false;
                                                 $invitedUsersPreference[$preKey]->is_lockable = false;
                                             }
                                         }
                                     }
                                 }
                             }
                         }
                     }
                     UserTableSetting::where('created_by',$invitedUser->created_by)
                         ->update(['preferences' =>json_encode($invitedUsersPreference,true),]);;
                 }
             }
         }else{
             $userTableSetting->forceDelete();
         }
         return  response()->json( ["message"=>"Table Setting set to Default successfully."], 200);
     }*/
    public function reset($slug)
    {
        $ownerResult =null;
        $lockedColumns['lock_column'] = [];
        $lockedColumns['slug'] = $slug;
        $userName = request()->get('_current_user')->name;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
        }
        $organizationOwnerId = $organization->owner_id;

        $generalSetting = GeneralTableSettings::where('slug',$slug)->first();
        if (!$generalSetting) {
            return response()->json(['message' => "Unknown Table.", 'status'=> 'access_denied'], 403);
        }
        $userTableSettings = UserTableSetting::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if($userTableSettings){
            $userTableSetting = json_decode($userTableSettings['preferences']);
            $generalTableSetting = json_decode($generalSetting['preferences']);
            foreach ($generalTableSetting as $preKey=>$preference){
                foreach ($userTableSetting as $rowKey=>$row){
                    if( $preference->slug != 'selection' && $preference->slug != 'action' ){
                        if($preference->slug == $row->slug) {
                            if ($row->slug != 'selection' && $row->slug != 'action' ) {
                                if($row->default == true){
                                    $generalTableSetting[$preKey]->default = true;
                                }else{
                                    $generalTableSetting[$preKey]->default = false;
                                }
                                if($row->is_lockable == true){
                                    $generalTableSetting[$preKey]->is_lockable = true;
                                }else{
                                    if($generalTableSetting[$preKey]->default != true && $generalTableSetting[$preKey]->locked != true){
                                        $generalTableSetting[$preKey]->is_lockable = false;
                                    }else{
                                        $generalTableSetting[$preKey]->locked = false;
                                        $generalTableSetting[$preKey]->is_lockable = false;
                                    }
                                }
                                if(empty($row->used_by) && empty($row->used_by_user_name)){
                                    $generalTableSetting[$preKey]->used_by = [];
                                    $generalTableSetting[$preKey]->used_by_user_name = [];
                                }else{
                                    $generalTableSetting[$preKey]->used_by = $row->used_by;
                                    $generalTableSetting[$preKey]->used_by_user_name = $row->used_by_user_name;
                                }
                            }
                        }
                    }
                }
            }

            $makeData = [
                'module_name' => $generalSetting['module_name'],
                'slug' => $slug,
                'preferences' => json_encode($generalTableSetting,true),
                'freez_table_width' => $generalSetting['freez_table_width'],
                'unfreez_table_width' => $generalSetting['unfreez_table_width'],
                'action_preference' => $generalSetting['action_preference'],
                'max_locked_columns' => $generalSetting['max_locked_columns'],
                'organization_id' => $organizationId,
                'organization_owner_id' => $organizationOwnerId,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId
            ];
            $userSetting = UserTableSetting::where('slug',$slug)
                ->where('created_by',$userId)->where('organization_id',$organizationId)->first();

            $userSetting->update($makeData);
            $userTablePreference = json_decode($userSetting->preferences);
            foreach ($userTablePreference as $userPref){
                if(isset($userPref->locked) && $userPref->locked == true){
                    $lockedColumns['lock_column'][] = $userPref->slug;
                }
            }
            if($userId != $organizationOwnerId) {
                $ownerResult = $this->updateInvitedUserIdAndNameInOwnerPreference($userName,$organizationOwnerId,
                    $lockedColumns,$organizationId,$userId);
            }
            if($ownerResult){
                UserTableSetting::where('slug', $slug)
                    ->where('organization_id', $organizationId)
                    ->where('created_by', $organizationOwnerId)->update(['preferences' => $ownerResult]);
            }
        }
        $moduleName = $generalSetting->module_name;
        if($moduleName == 'Item'){
            $moduleName = 'Products';
        }else if($moduleName == 'Payment Received'){
            $moduleName = 'Payment receipts';
        }
        return response()->json(['message' => $moduleName.' table setting reset to default successfully'], 200);
    }

    /**
     * PUT
     *
     * @param string $slug
     * @param integer $freezeWidthPx
     * @return mixed
     */
    public function resetFreeze($slug,$freezeWidthPx)
    {
        $lockedColumns = [];
        $defaultWidth= [];
        $totalLockedWidth = 0;
        $width_array=[];
        $countLockColumns = 0;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
        }
        $generalTableSetting = GeneralTableSettings::where('slug',$slug)->first();
        if(!$generalTableSetting){
            return  response()->json( ["message"=>"Record Not Found."], 404);
        }
        $generalTableSettingPreference = json_decode($generalTableSetting->preferences,true);
        $userTableSetting = UserTableSetting::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userTableSetting){
            return  response()->json( ["message"=>"No User Record Found."], 404);
        }
        $userTableSettingPreference = json_decode($userTableSetting->preferences,true);
        foreach ($userTableSettingPreference as $key=>$userPreference){
            if(isset($userPreference['locked']) && $userPreference['locked'] == true){
                $lockedColumns[]= $userPreference;
            }
        }
        foreach ($lockedColumns as $index=>$locked){
            foreach ($generalTableSettingPreference as $generalPreference){
                if($generalPreference['slug'] == $locked['slug']){
                    $defaultWidth[] = $generalPreference['width'];
                }
            }
            $lockedColumns[$index]['width'] = $defaultWidth[$index];
            $totalLockedWidth += (float)$lockedColumns[$index]['width'];
        }
        $totalLockedColumns = count($lockedColumns);
        if($totalLockedWidth > 100){
            $customColWidth = customColumnsWidth($totalLockedColumns, $width_array, $lockedColumns, $freezeWidthPx);
            foreach ($userTableSettingPreference as $key => $pref) {
                foreach ($lockedColumns as $lock ){
                    if($pref['slug'] != 'selection' && $pref['slug'] != 'action' && $pref['slug'] === $lock){
                        $preference['locked'] = true;
                    }
                }
                if (isset($pref['locked']) && $pref['locked'] == true) {
                    $userTableSettingPreference[$key]['width'] = $customColWidth[$countLockColumns];
                    $userTableSettingPreference[$key]['locked'] = true;
                    $userTableSettingPreference[$key]['user_updated'] = true;
                    $countLockColumns++;
                    if($countLockColumns == $totalLockedColumns){
                        break;
                    }
                }
            }
        }else{
            foreach ($userTableSettingPreference as $preKey=>$preference){
                foreach ($lockedColumns as $rowKey=>$row){
                    if( $preference['slug'] != 'selection' && $preference['slug'] != 'action' ){
                        if($preference['slug'] == $row['slug']) {
                            if ($row['slug'] != 'selection' && $row['slug'] != 'action' ) {
                                if($row['locked'] == true){
                                    $userTableSettingPreference[$preKey]['width'] = $row['width'];
                                }
                            }
                        }
                    }
                }
            }
        }
        UserTableSetting::where('slug', $slug)
            ->where('organization_id', $organizationId)
            ->where('created_by', $userId)->update(['preferences' => $userTableSettingPreference]);

        return  response()->json( ["message"=>"Freeze Table Columns Width set to Default successfully."], 200);
    }

    /**
     * PUT
     *
     * @param string $slug
     * @return mixed
     */
    public function resetUnFreeze($slug)
    {
        $unLockedColumns = [];
        $defaultWidth= [];
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
        }
        $generalTableSetting = GeneralTableSettings::where('slug',$slug)->first();
        if(!$generalTableSetting){
            return  response()->json( ["message"=>"Record Not Found."], 404);
        }
        $generalTableSettingPreference = json_decode($generalTableSetting->preferences,true);
        $userTableSetting = UserTableSetting::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userTableSetting){
            return  response()->json( ["message"=>"No User Record Found."], 404);
        }
        $userTableSettingPreference = json_decode($userTableSetting->preferences,true);
        foreach ($userTableSettingPreference as $key=>$userPreference){
            if(isset($userPreference['locked']) && $userPreference['locked'] == false){
                $unLockedColumns[]= $userPreference;
            }
        }
        foreach ($unLockedColumns as $index=>$unLocked){
            foreach ($generalTableSettingPreference as $generalPreference){
                if($generalPreference['slug'] == $unLocked['slug']){
                    $defaultWidth[] = $generalPreference['width'];
                }
            }
            $unLockedColumns[$index]['width'] = $defaultWidth[$index];
        }

        foreach ($userTableSettingPreference as $preKey=>$preference){
            foreach ($unLockedColumns as $rowKey=>$row){
                if( $preference['slug'] != 'selection' && $preference['slug'] != 'action' ){
                    if($preference['slug'] == $row['slug']) {
                        if ($row['slug'] != 'selection' && $row['slug'] != 'action' ) {
                            if($row['locked'] == false){
                                $userTableSettingPreference[$preKey]['width'] = $row['width'];
                            }
                        }
                    }
                }
            }
        }
        UserTableSetting::where('slug', $slug)
            ->where('organization_id', $organizationId)
            ->where('created_by', $userId)->update(['preferences' => $userTableSettingPreference]);

        return  response()->json( ["message"=>"UnFreeze Table Columns Width set to Default successfully."], 200);
    }

    /**
     * PUT
     *
     * @param string $slug
     * @param integer $freezeWidthPx
     * @return mixed
     */
    public function resetAll($slug,$freezeWidthPx)
    {
        $defaultWidth= [];
        $lockedCols = [];
        $width_array = [];
        $totalLockedWidth = 0;
        $countLockColumns = 0;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            return response()->json(['message' => "Organization not found.", 'status'=> 'not_fount'], 404);
        }
        $generalTableSetting = GeneralTableSettings::where('slug',$slug)->first();
        if(!$generalTableSetting){
            return  response()->json( ["message"=>"Record Not Found."], 404);
        }
        $generalTableSettingPreference = json_decode($generalTableSetting->preferences,true);
        $userTableSetting = UserTableSetting::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userTableSetting){
            return  response()->json( ["message"=>"No User Record Found."], 404);
        }
        $userTableSettingPreference = json_decode($userTableSetting->preferences,true);
        foreach ($generalTableSettingPreference as $generalPreference){
            $defaultWidth[] = $generalPreference['width'];
        }


        foreach ($userTableSettingPreference as $preKey=>$preference){
            foreach ($generalTableSettingPreference as $rowKey=>$row){
                if( $preference['slug'] != 'selection' && $preference['slug'] != 'action' ){
                    if($preference['slug'] == $row['slug']) {
                        if ($row['slug'] != 'selection' && $row['slug'] != 'action' ) {
                            if($row['locked'] == false || $row['locked'] == true){
                                $userTableSettingPreference[$preKey]['width'] = $row['width'];
                            }
                        }
                    }
                }
            }
        }
        foreach ($userTableSettingPreference as $userPreference){
            if(isset($userPreference['locked']) && $userPreference['locked'] ==  true){
                $lockedCols[] = $userPreference;
                $totalLockedWidth += (float)$userPreference['width'];
            }
        }
        $totalLockedColumns = count($lockedCols);
        if($totalLockedWidth > 100){
            $customColWidth = customColumnsWidth($totalLockedColumns, $width_array, $lockedCols, $freezeWidthPx);
            foreach ($userTableSettingPreference as $key => $pref) {
                if (isset($pref['locked']) && $pref['locked'] == true) {
                    $userTableSettingPreference[$key]['width'] = $customColWidth[$countLockColumns];
                    $userTableSettingPreference[$key]['locked'] = true;
                    $userTableSettingPreference[$key]['user_updated'] = true;
                    $countLockColumns++;
                    if($countLockColumns == $totalLockedColumns){
                        break;
                    }
                }
            }
        }
        UserTableSetting::where('slug', $slug)
            ->where('organization_id', $organizationId)
            ->where('created_by', $userId)->update(['preferences' => $userTableSettingPreference]);

        return  response()->json( ["message"=>"Columns Width set to Default successfully."], 200);
    }

    /**
     * updating preference in user Table Setting's Table
     *
     * @param array $userTableSettingPreference
     * @param array $data
     * @param array $generalDefault
     * @param array $generalSetting
     * @param integer $organizationId
     * @param integer $userId
     * @param integer $unfreeze_table_width
     * @param string $unfreeze_table_width_percent
     *
     * @return mixed
     */
    public function preferenceUpdated($userTableSettingPreference,$data,$generalDefault,$organizationId, $userId,
                                      $generalSetting, $unfreeze_table_width, $unfreeze_table_width_percent){

        $unfreeze_table_width_px = ($unfreeze_table_width >=  $data['screen_resolution']) ?$unfreeze_table_width : $data['screen_resolution'];
        $result = null;
        $totalDefaultWidth = 0;
        $lockedColtWidth = 0;
        $lockedColumns = [];
        $tableWidth = 0;
        $minimumDefaultColumnWidth = config('app.minimum_default_column_width');
        $minimumOtherColumnWidth = config('app.minimum_other_column_width');
        $percentage = PxToPercentage($data['screen_resolution']);
        $actionSelectionPercentage = $percentage['selection'] + $percentage['action'];
        foreach ($userTableSettingPreference as $key => $preference) {
            // get lockedColumns except selection and action
            if ($preference->slug != 'selection' && $preference->slug != 'action' && $preference->locked == true) {
                $lockedColumns[] = $preference;
                $lockedColtWidth += (float)$preference->width;
            }
            // get lockedColumns width except requested column
            if(isset($preference->locked) && $preference->locked == true && $preference->slug != $data['preferences']['slug'] ){
                $totalDefaultWidth += (float)$preference->width;
            }
            // get column record from preferences according to requested column
            if ($preference->slug === $data['preferences']['slug']) {
                $result = $preference;
            }
            // for checking column is locked or not to decide table width to use in pixels to percentage conversion
            if($preference->slug == $data['preferences']['slug']){
                if($preference->locked == true){
                    $tableWidth = $data['screen_resolution'];
                }else{
                    $tableWidth = $unfreeze_table_width_px;
                }
            }
        }
        if (!$result) {
            return ['status' => false,  'message' => 'Invalid Request'];
        }
        $totalDefaultWidth += $actionSelectionPercentage;
        $totalLockedColtWidth = round($lockedColtWidth + $actionSelectionPercentage,2);
        $userColumnWidthPercentage = $data['preferences']['width'] / $data['screen_resolution'] * 100;
        $currentFreezeColWidth = $totalDefaultWidth +$userColumnWidthPercentage;
        // check if requested column is Default column or not
        $defaultColumns = config('constants.DEFAULT_COLUMNS_ARRAY');
        if (in_array($data['preferences']['slug'], $defaultColumns)) {
            // check if requested column is Default column and width is greater then 170
            $defaultColumnWidthPercentage = round(((float)$minimumDefaultColumnWidth * 100) / (float)$tableWidth ,2)."%";
            if ($data['preferences']['width'] < (float)$minimumDefaultColumnWidth) {
                return ['status' => false,  'message' => 'You cannot update width of this column due to minimum column width is '.(float)$minimumDefaultColumnWidth.'px. Or '.$defaultColumnWidthPercentage, 'show_popup' => false];
            }
        } else {
            // check if requested column is not Default column and width is greater then 150
            $otherColumnWidthPercentage = round(((float)$minimumOtherColumnWidth * 100) / (float)$tableWidth ,2)."%";
            if ($data['preferences']['width'] < (float)$minimumOtherColumnWidth) {
                return ['status' => false,  'message' => 'You cannot update width of this column due to minimum column width is '.(float)$minimumOtherColumnWidth.'px. Or '.$otherColumnWidthPercentage , 'show_popup' => false];
            }
        }
        // check that requested column is locked or unlocked.
        $columnExist =  in_array($data['preferences']['slug'], array_column($lockedColumns, 'slug'));
        // check if total stored locked columns width is equal to 100
        if ( $totalLockedColtWidth == 100  && $columnExist) {
            if( $currentFreezeColWidth > 100 ){
            return ['status' => false,  'message' => 'You cannot update ' .$data['preferences']['name'] .' column width because 100% width is occupied.', 'show_popup' => false];
            }
        }
        // check if total locked columns width is greater than 100 and requested column is locked column.
        if ($totalDefaultWidth > 100&& $columnExist) {
            return ['status' => false,  'message' => 'You cannot update ' .$data['preferences']['name'] .' column width because 100% width is occupied.'];
        }
        if ($columnExist) {
            // convert requested column width into percentage
            $columnWidthPercentage = $data['preferences']['width'] / $data['screen_resolution'] * 100;
            // calculate total width of lockedColumns in percentage
            $totalWidthPercentage = $totalDefaultWidth + $columnWidthPercentage;
            // get suitable width in percentage of lockedColumn if totalWidth of lockedColumns is greater than 100.
            $suitableColumnWidthPercentage = 100 - $totalDefaultWidth;
            // Convert all locked column width from percentage to pixels
            $pixelValue = ($totalDefaultWidth / 100) * $data['screen_resolution'];
            // calculate total width of lockedColumns in pixel
            $totalWidthPixel = $pixelValue + $data['preferences']['width'];
            // get suitable width in pixel of lockedColumn if totalWidth of lockedColumns is greater than 100.
            $suitableColumnWidthPixel = round($data['screen_resolution'] - $pixelValue,1);
            if ($totalWidthPercentage >  config('constants.LOCK_TABLE_WIDTH_FOR_COLUMNS_LOCK')) {
                // return error message with suitable width if total width is greater than 100.
                return ['status' => false, 'suitable_width' => $suitableColumnWidthPercentage.'%', 'suitable_width_px' => $suitableColumnWidthPixel.'px', 'show_popup' => true];
            } else {
                return  $this->updateColumnWidth($result, $data, $generalDefault, $organizationId, $userId,$generalSetting, $userTableSettingPreference, $tableWidth, $unfreeze_table_width, $unfreeze_table_width_percent);
            }
        } else {
            return  $this->updateColumnWidth($result, $data, $generalDefault, $organizationId, $userId,$generalSetting, $userTableSettingPreference, $tableWidth,$unfreeze_table_width, $unfreeze_table_width_percent);
        }
    }

    /**
     * createNewRecord in user Table Setting's Table
     *
     * @param array $generalSetting
     * @param array $data
     * @param integer $organizationId
     * @param integer $organizationOwnerId
     * @param integer $userId
     *
     * @return mixed
     */
    //commenting this code for backup previous work and to implement new changes
    /*public function createNewRecord($generalSetting, $data, $organizationId, $organizationOwnerId, $userId){
        $userPref = null;
        if($userId != $organizationOwnerId){
            $ownerTableSetting = UserTableSetting::where('slug', $data['slug'])
                ->where('created_by',$organizationOwnerId)->where('organization_id',$organizationId)->first();
            $userTableSettingPreference = null;
            if($ownerTableSetting){
                $ownerTableSettingPreference = json_decode($ownerTableSetting->preferences,true);
                $userTableSettingPreference = json_decode($generalSetting['preferences'] , true);
                foreach ($ownerTableSettingPreference as $ownerKey=>$ownerPreference){
                    foreach ($userTableSettingPreference as $userKey=>$userTablePreference){
                        if(isset($ownerPreference['is_lockable'])){
                            $userTableSettingPreference[$ownerKey]['is_lockable'] = $ownerTableSettingPreference[$ownerKey]['is_lockable'];
                        }
                    }
                }
            }
            $userPref = json_encode($userTableSettingPreference);
        }else{
            $userPref = $generalSetting['preferences'];
        }
        $makeData = [
            'module_name' => $generalSetting['module_name'],
            'slug' => $data['slug'],
            'preferences' => $userPref,
            'organization_id' => $organizationId,
            'organization_owner_id' => $organizationOwnerId,
            'platform_type' => config('app.platform_type'),
            'created_by' => $userId,
            'freez_table_width' => $generalSetting->freez_table_width,
            'unfreez_table_width' => $generalSetting->unfreez_table_width,
            'action_preference' => $generalSetting->action_preference,
            'max_locked_columns' => $generalSetting->max_locked_columns
        ];
        $userTableSetting = UserTableSetting::create($makeData);
        return $userTableSetting;
    }*/
    public function createNewRecord($generalSetting, $data, $organizationId, $organizationOwnerId, $userId){
        $userPref = null;
        $ownerPref = null;
        $userName = request()->get('_current_user')->name;
        if($userId != $organizationOwnerId){
            $ownerTableSetting = UserTableSetting::where('slug', $data['slug'])
                ->where('created_by',$organizationOwnerId)->where('organization_id',$organizationId)->first();
                $userTableSettingPreference = null;
            if($ownerTableSetting == null){
                $makeData = [
                    'module_name' => $generalSetting['module_name'],
                    'slug' => $data['slug'],
                    'preferences' =>  $generalSetting['preferences'],
                    'organization_id' => $organizationId,
                    'organization_owner_id' => $organizationOwnerId,
                    'platform_type' => config('app.platform_type'),
                    'created_by' => $organizationOwnerId,
                    'freez_table_width' => $generalSetting->freez_table_width,
                    'unfreez_table_width' => $generalSetting->unfreez_table_width,
                    'action_preference' => $generalSetting->action_preference,
                    'max_locked_columns' => $generalSetting->max_locked_columns
                ];
                $ownerTableSetting = UserTableSetting::create($makeData);
            }
                    $ownerTableSettingPreference = json_decode($ownerTableSetting->preferences,true);
                    $userTableSettingPreference = json_decode($generalSetting['preferences'] , true);
                    foreach ($ownerTableSettingPreference as $ownerKey=>$ownerPreference){
                        foreach ($userTableSettingPreference as $userKey=>$userTablePreference){
                            if(isset($ownerPreference['is_lockable'])){
                                $userTableSettingPreference[$ownerKey]['is_lockable'] = $ownerTableSettingPreference[$ownerKey]['is_lockable'];
                            }
                        }
                    }
                    foreach ($ownerTableSettingPreference as $ownerKey=>$ownerPreference){
                        if (isset($ownerPreference['locked']) && $ownerPreference['locked'] == true ) {
                            if ( $ownerPreference['default'] == false ) {
                                if(!in_array($userId, $ownerTableSettingPreference[$ownerKey]['used_by'])) {
                                    $ownerTableSettingPreference[$ownerKey]['used_by'][] = $userId;
                                    $ownerTableSettingPreference[$ownerKey]['used_by_user_name'][] = $userName;

                                }
                            }
                        }
                    }
                    $userPref = json_encode($userTableSettingPreference);
                    $ownerPref = json_encode($ownerTableSettingPreference);
                    UserTableSetting::where('slug', $data['slug'])
                        ->where('organization_id', $organizationId)
                        ->where('created_by', $organizationOwnerId)->update(['preferences' => $ownerPref]);
        }else{
            $userPref = $generalSetting['preferences'];
        }
        $makeData = [
            'module_name' => $generalSetting['module_name'],
            'slug' => $data['slug'],
            'preferences' => $userPref,
            'organization_id' => $organizationId,
            'organization_owner_id' => $organizationOwnerId,
            'platform_type' => config('app.platform_type'),
            'created_by' => $userId,
            'freez_table_width' => $generalSetting->freez_table_width,
            'unfreez_table_width' => $generalSetting->unfreez_table_width,
            'action_preference' => $generalSetting->action_preference,
            'max_locked_columns' => $generalSetting->max_locked_columns
        ];
        $userTableSetting = UserTableSetting::create($makeData);
        return $userTableSetting;
    }

    /**
     * Store Locked Columns
     *
     * @param array $generalSetting
     * @param array $data
     * @param integer $organizationId
     * @param integer $organizationOwnerId
     * @param integer $userId
     *
     * @return mixed
     */
    public function storeLockedColumns($data){

        $lockedCols = [];
        $width_array = [];
        $countLockColumns = 0;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id', $organizationId)->first();
        //check if organization exist
        if (!$organization) {
            return response()->json(['message' => 'Organization not found.', 'status'=> 'not_fount'], 404);
        }
        if($data['freez_table_width_px'] == null || $data['freez_table_width_px'] == 0 ){
            return response()->json(['message' => 'Invalid Freez Table Resolution.', 'status'=> 'invalid'],403);
        }
        $userTableSetting = UserTableSetting::where('slug', $data['slug'])
            ->where('organization_id', $organizationId)
            ->where('created_by', $userId)->first();
        if(!$userTableSetting){
            return response()->json(['message' => 'Record not found.', 'status'=> 'not_fount'], 404);
        }
        $userTablePreference = json_decode($userTableSetting->preferences, true);
        foreach ($data['preferences'] as $payload){
            $lockedCols[] = $payload['slug'];

        }
        $totalLockedColumns = count($data['preferences']);
        $customColWidth = customColumnsWidth($totalLockedColumns, $width_array, $data['preferences'], $data['freez_table_width_px']);
        foreach ($userTablePreference as $key => $preference) {
            foreach ($lockedCols as $slug ){
                if($preference['slug'] != 'selection' && $preference['slug'] != 'action' && $preference['slug'] === $slug){
                    $preference['locked'] = true;
                }
            }
            if ($preference['slug'] != 'selection' && $preference['slug'] != 'action' && $preference['locked'] == true) {
                $userTablePreference[$key]['width'] = $customColWidth[$countLockColumns];
                $userTablePreference[$key]['locked'] = true;
                $userTablePreference[$key]['user_updated'] = true;
                $countLockColumns++;
                if($countLockColumns == $totalLockedColumns){
                    break;
                }
            }
        }
        $messages = "column locked status updated successfully";
        $result = json_encode($userTablePreference);
        if($result){
            UserTableSetting::where('slug', $data['slug'])
                ->where('organization_id', $organizationId)
                ->where('created_by', $userId)->update(['preferences' => $result]);
            return response()->json(['message' => $messages], 200);
        }
    }

    /**
     * reordering,hideColumn,LockColumn preference in user Table Setting's Table
     *
     * @param array $userTableSettingPreference
     * @param array $data
     * @param integer $organizationId
     * @param integer $userId
     * @param integer $maxLockableColumns
     * @param integer $organizationOwnerId
     * @param array $result
     *
     * @return mixed
     */
    public function reordering($userTableSettingPreference, $data, $organizationId, $userId, $result,
                               $maxLockableColumns, $organizationOwnerId){
        $default=[];
        $payload=[];
        $message = null;
        $messages = null;
        $isLockable = null;
        $totalDefaultWidth = 0;
        $ownerResult = null;
        $userName = request()->get('_current_user')->name;
        if(isset($data['reorder_status']) && $data['reorder_status'] == true) {
            foreach ($userTableSettingPreference as $key => $preference) {
                if (!in_array($preference->slug, $data['reorder_column'])) {
                    $default[] = $preference->slug;
                } else {
                    $payload =  $data['reorder_column'];
                }
            }
            $finalArray =  array_merge($default,$payload);
            foreach ($finalArray as $key => $slug) {
                foreach ($userTableSettingPreference as $preference) {
                    if ($preference->slug === $slug) {
                        $preference->sort_order = $key;
                        $result[] = $preference;
                    }
                }
            }
            $userTableSettingPreference = $result;
        }
        if(isset($data['hide_status']) && $data['hide_status'] == true) {
            foreach ($userTableSettingPreference as $key => $preference) {
                // for not updating selection and action objects status
                if($preference->slug !== 'selection' && $preference->slug !== 'action') {
                    if (in_array($preference->slug, $data['hide_column'])) {
                        $preference->show_status = false;
                    } else {
                        $preference->show_status = true;
                    }
                }
                $result = json_encode($userTableSettingPreference);
            }
            $userTableSettingPreference = json_decode($result);
        }
        if(isset($data['lock_status']) && $data['lock_status'] == true) {
            foreach ($userTableSettingPreference as $key => $prefe) {
                if(isset($prefe->default) && $prefe->default === true){
                    $defaultSlug = $prefe->slug;
                    if (!in_array($defaultSlug, $data['lock_column'])) {
                        return response()->json(['message' => 'You cannot unlock default column', 'status'=> 'false'], 422);
                    }
                }
            }
            $countLocked = count(array_filter($userTableSettingPreference, function($preference) {
                return isset($preference->default) && $preference->default === true;
            }));
            $reqLockableColumns = count($data['lock_column']);
            $totalMaxLockableColumns = $countLocked + $maxLockableColumns;
            if($totalMaxLockableColumns < $reqLockableColumns){
                $message = null;
                if($maxLockableColumns == 0){
                    $message = 'You can not Lock any Column.';
                }else{
                    $message = 'You cannot lock more than '.$maxLockableColumns.' Columns manually.';
                }
                return response()->json(['message' => $message,'status' => 'false'], 403);
            }
            $slugs = $data['lock_column'];
            $lastIndex = count($slugs) - 1;
            $lastElement[] = $slugs[$lastIndex];
            $filteredPreferences = array_filter($userTableSettingPreference, function($preference) use ($slugs) {
                return in_array($preference->slug, $slugs);
            });
            foreach ($filteredPreferences as $isLockable){
                $totalDefaultWidth += (float)$isLockable->width;
                if($isLockable->is_lockable !== true){
                    return response()->json(['message' => 'You cannot lock ' .$isLockable->name. ' column', 'status'=> 'false'], 403);
                }
            }
            // if total locked columns width is greater than maximum 100
            if ($totalDefaultWidth > config('constants.LOCK_TABLE_WIDTH_FOR_COLUMNS_LOCK')) {
                $lastLockName = null;
                $currentLocked = array_filter($userTableSettingPreference, function ($item) use ($lastElement) {
                    return in_array($item->slug, $lastElement);
                });
                foreach($currentLocked as $currentLock){
                    $lastLockName = $currentLock->name;
                }

                return response()->json(['message' => 'You cannot lock ' .$lastLockName. ' column because total width is going to be greater than 100%', 'status'=> 'false'], 403);
            }
            foreach ($userTableSettingPreference as $key => $preference) {
                // for not updating selection and action objects status
                if($preference->slug !== 'selection' && $preference->slug !== 'action') {
                    if (in_array($preference->slug, $data['lock_column'])) {
                        $preference->locked = true;
                    } else {
                        $preference->locked = false;
                    }
                }
                if($userId != $organizationOwnerId) {
                    $ownerResult = $this->updateInvitedUserIdAndNameInOwnerPreference($userName,$organizationOwnerId,
                        $data,$organizationId,$userId);
                }
                $result = json_encode($userTableSettingPreference);
            }
        }

        if(isset($data['reorder_status']) && $data['reorder_status'] == true && isset($data['hide_status']) && $data['hide_status'] == true){
            $messages = "Columns reordered and hide successfully";
        }
        if(isset($data['hide_status']) &&  $data['hide_status'] == true && isset($data['reorder_status']) && $data['reorder_status'] == false){
            $messages = "Columns Status Updated successfully.";
        }
        if(isset($data['reorder_status']) && $data['reorder_status'] == true && isset($data['hide_status']) && $data['hide_status'] == false){
            $messages = "Columns Reordered Updated Successfully";
        }
        if(isset($data['lock_status']) && $data['lock_status'] == true){
            $messages = "Column Locked Updated Successfully";
        }

        if($ownerResult){
            UserTableSetting::where('slug', $data['slug'])
                ->where('organization_id', $organizationId)
                ->where('created_by', $organizationOwnerId)->update(['preferences' => $ownerResult]);
        }
        if($result){
            UserTableSetting::where('slug', $data['slug'])
                ->where('organization_id', $organizationId)
                ->where('created_by', $userId)->update(['preferences' => $result]);
            return response()->json(['message' => $messages], 200);
        }
    }

    /**
     * sorting
     *
     * @param array $module
     * @return mixed
     */
//commenting this code for backup previous work and to implement new changes
    /* public function getColumnLockable($module)
     {
         $result = [];
         $isLocked = [];
         $userId = request()->get('_current_user')->id;
         $organizationId = request()->_current_user->current_organization_id;
         $organization = Organization::where('id', $organizationId)->first();
         $organizationOwnerId = $organization->owner_id;

         $generalTableSettings = GeneralTableSettings::where('slug', $module)->first();
         $userTableSetting = UserTableSetting::where('slug', $module)
             ->where('created_by',$userId)->where('organization_id',$organizationId)->first();

         if(!$userTableSetting){
             $userTableSetting = $generalTableSettings;
         }
         $userTablePreference = json_decode($userTableSetting->preferences,true);

         $tableSettingPreference =$userTablePreference;
         foreach ($tableSettingPreference as $preference){
             if($preference['slug'] != 'selection' && $preference['slug'] != 'action'){
                 $result[] = $preference;
             }
         }
         $userTableSetting->preferences = $result;
         $ownerTableSetting = UserTableSetting::where('slug', $module)
             ->where('created_by',$organizationOwnerId)->where('organization_id',$organizationId)->first();
         if(!$ownerTableSetting){
             $ownerTableSetting = GeneralTableSettings::where('slug', $module)->first();;
         }
         $ownerTableSettingPreferences = json_decode($ownerTableSetting->preferences);
         $invitedUserSettings =  UserTableSetting::where('slug', $module)
             ->where('created_by','!=',$organizationOwnerId)->where('organization_id',$organizationId)->get();
         if($invitedUserSettings && $userId == $organizationOwnerId){
             $invitedUsers = count($invitedUserSettings);
             if($invitedUsers == 0){
                 $userTableSetting->remove_invited = false;
             }else{
                 foreach ($invitedUserSettings as $key=>$invitedUserSetting){
                     $invitedUserSettingPreferences =  json_decode($invitedUserSetting->preferences);
                     foreach ($invitedUserSettingPreferences as $index => $invitedPreference){
                         if($invitedPreference->slug != 'action' && $invitedPreference->slug != 'selection'){

                             if($ownerTableSettingPreferences[$index]->locked == $invitedPreference->locked){
                                 $isLocked[] = false;
                             }else{
                                 $isLocked[] = true;
                             }
                         }
                     }
                 }
                 $userTableSetting->remove_invited =(in_array(true,$isLocked))? true : false;
             }
         }else{
             $userTableSetting->remove_invited = false;
         }
         return $userTableSetting;
     }*/
    public function getColumnLockable($module)
    {
        $result = [];
        $isLocked = [];
        $showInvitedPopup = [];
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id', $organizationId)->first();
        $organizationOwnerId = $organization->owner_id;

        $generalTableSettings = GeneralTableSettings::where('slug', $module)->first();
        //in futute this should be permission base
        $userTableSetting = UserTableSetting::where('slug', $module)
            ->where('created_by',$organizationOwnerId)->where('organization_id',$organizationId)->first();

        if(!$userTableSetting){
            $userTableSetting = $generalTableSettings;
        }
        $userTablePreference = json_decode($userTableSetting->preferences,true);

        $tableSettingPreference =$userTablePreference;
        foreach ($tableSettingPreference as $preference){
            if($preference['slug'] != 'selection' && $preference['slug'] != 'action'){
                if(count($preference['used_by']) == 0){
                    $showInvitedPopup[] = false;
                }else{
                    $showInvitedPopup[] = true;
                }
                $result[] = $preference;
            }
        }
        $userTableSetting->preferences = $result;
        $userTableSetting->show_invited_popup =(in_array(true,$showInvitedPopup))? true : false;
        return $userTableSetting;
    }

    /**
     * update column width
     *
     * @param array $result
     * @param array $data
     * @param array $generalDefault
     * @param integer $organizationId
     * @param integer $userId
     * @param integer $tableWidth
     * @param array $generalSetting
     * @param array $userTableSettingPreference
     * @param integer $unfreeze_table_width
     * @param string $unfreeze_table_width_percent
     *
     * @return mixed
     */
    public function updateColumnWidth($result, $data, $generalDefault, $organizationId, $userId, $generalSetting, $userTableSettingPreference, $tableWidth, $unfreeze_table_width, $unfreeze_table_width_percent)
    {
        $tableWidth= 0;
        $isLockedColumn = null;
        $unfreeze_table_width_px = $data['screen_resolution'];
        $userOldPreference =  unserialize(serialize($userTableSettingPreference));
        $userOldUnfreezTableWith = $unfreeze_table_width;
        foreach ($userOldPreference as $oldPref){
            if(isset($oldPref->locked) && $oldPref->locked == true){
                $oldPref->width_px = ((float)$oldPref->width * (float)$data['screen_resolution']) / 100 ."px";
            }
            if(isset($oldPref->locked) && $oldPref->locked == false){
                $oldPref->width_px = ((float)$oldPref->width * (float)$userOldUnfreezTableWith) / 100 ."px";
            }
        }
        foreach ($userTableSettingPreference as $pref){
            if($pref->slug == $data['preferences']['slug']){
                if($pref->locked == true){
                    $tableWidth = $data['screen_resolution'];
                }else{
                    $tableWidth = $unfreeze_table_width_px;
                }
            }
            if ($pref->slug == $data['preferences']['slug']) {
                $isLockedColumn = ($pref->locked== true) ? true : false;
            }
        }
        if($isLockedColumn == false){
            $unfreeze_table_width_px = $data['screen_resolution'];
        }
        $unfreeze_table_width_percentagee = $unfreeze_table_width_px * 100 / $data['screen_resolution'];
        // for converting pixels to percentage
        $widthInPercentage = ((float)$data['preferences']['width'] * 100) / $tableWidth."%";

        if ($result) {
            $result->name = $generalDefault->name;
            $result->width = $widthInPercentage;
            $result->slug = $data['preferences']['slug'];
//            $result->show_status = $generalDefault->show_status;
            $result->default = $generalDefault->default;
            $result->user_updated = true;
                foreach ($userOldPreference as $oldKey => $userOldPref){
                    if(isset($userOldPref->locked) && $userOldPref->slug != $data['preferences']['slug']){
                       if($userOldPref->locked == true){
                           $userTableSettingPreference[$oldKey]->width = ((float)$userOldPref->width_px * 100 )/ (float)$data['screen_resolution']."%";
                       }
                       if($userOldPref->locked == false && $userOldPref->show_status == true){
                           $userTableSettingPreference[$oldKey]->width = ((float)$userOldPref->width_px * 100 )/ (float)$data['screen_resolution']."%";
                       }
                    }
                }
            $updatedObjects = json_encode($userTableSettingPreference);
            $update = [
                'preferences' => $updatedObjects,
                'freez_table_width' => $generalSetting->screen_resolution,
                'unfreez_table_width' => $unfreeze_table_width_percentagee,
                'action_preference' => $generalSetting->screen_resolution
            ];
            $userTableSetting = UserTableSetting::where('slug', $data['slug'])->where('organization_id', $organizationId)->where('created_by', $userId)->first();
            $userTableSetting->update($update);
            return ['status' => true, 'userTableSetting' => $userTableSetting];
        }
    }

    /**
     * getInvitedUserRecord
     *
     * @param integer $userId
     * @param integer $organizationId
     * @param integer $organizationOwnerId
     * @param array $generalTableSettings
     * @param string $module
     *
     * @return array
     */
    public function getInvitedUserRecord($userId, $organizationId, $organizationOwnerId, $generalTableSettings, $module){
        $userTableSetting = UserTableSetting::where('slug', $module)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if(!$userTableSetting){
            $userTableSetting = UserTableSetting::where('slug', $module)
                ->where('created_by',$organizationOwnerId)->where('organization_id',$organizationId)->first();
            if(!$userTableSetting){
                $userTableSetting = $generalTableSettings;
            }else{
                $userTableSettings = json_decode($userTableSetting->preferences , true);
                $generalTableSetting = json_decode($generalTableSettings->preferences , true);
                foreach ($generalTableSetting as $preKey=>$preference){
                    foreach ($userTableSettings as $rowKey=>$row){
                        if( $preference['slug'] != 'selection' && $preference['slug'] != 'action' ){
                            if($preference['slug'] == $row['slug']) {
                                if ($row['slug'] != 'selection' && $row['slug'] != 'action' ) {
                                    if($row['default'] == true){
                                        $generalTableSetting[$preKey]['default'] = true;
                                    }else{
                                        $generalTableSetting[$preKey]['default'] = false;
                                    }
                                    if($row['is_lockable'] == true){
                                        $generalTableSetting[$preKey]['is_lockable'] = true;
                                    }else{
                                        if($generalTableSetting[$preKey]['default'] != true && $generalTableSetting[$preKey]['locked'] != true){
                                            $generalTableSetting[$preKey]['is_lockable'] = false;
                                        }else{
                                            $generalTableSetting[$preKey]['is_lockable'] = true;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                $userTableSetting->preferences = json_encode($generalTableSetting);
            }
        }
        return $userTableSetting;
    }

    /**
     * lockAndUnLockColumnWidthAdjustment
     *
     * @param array $userTablePreference
     * @param integer $unfreezeTablePixels
     * @param integer $screenResolution
     * @param integer $freezeTablePixels
     *
     * @return mixed
     */
//commenting this code for backup previous work and to implement new changes
    /*public function lockAndUnLockColumnWidthAdjustment($userTablePreference, $unfreezeTablePixels, $screenResolution, $freezeTablePixels){

        $totalWidth = 0;
        $lastKey = null;
        $lockedPref = [];
        $lastIndex = null;
        $unLockedPref = [];
        $lockedColumns = [];
        $preferenceWidth = 0;
        $eachColumnWidth = 0;
        $widthUpdateObj = null;
        $totalDefaultWidth = 0;
        $lastLockedIndex = null;
        $totalLockedColumns = 0;
        $totalUnLockedColumns = 0;
        $lockedPreferenceWidth = 0;
        $userNonUpdatedColumns = [];
        $defaultPreferenceWidth = 0;
        $totalLockedDefaultWidth = 0;
        $actionSelectionPreferenceWidth = 0;
        foreach ($userTablePreference as $key => $preference) {
            //for un locked columns table
            if($preference['slug'] !== 'selection' && $preference['slug'] !== 'action'  && $preference['locked'] !== true){
                $unLockedPref[] = $preference;
                $totalUnLockedColumns++;
            }
            //for locked columns table
            if ($preference['slug'] != 'selection' && $preference['slug'] != 'action' && $preference['locked'] == true) {
                $lockedColumns[] = $preference;
                $totalLockedColumns = count($lockedColumns);
            }
            if(isset($preference['locked']) && $preference['locked'] == true ){
                $defaultPreferenceWidth += (float)$preference['width'];
                $totalDefaultWidth = $defaultPreferenceWidth;
                $lockedPref[] = $preference;
            }
        }
        $unLockedPref = array_filter($unLockedPref, function ($item) {
            return $item['show_status'] == 'true';
        });
        //for lock column
        $userTablePreference = $this->getLockedColumnsCustomWidth($lockedColumns, $lockedPref, $userTablePreference,
            $screenResolution, $unfreezeTablePixels, $freezeTablePixels,
            $lastLockedIndex, $lastIndex, $unLockedPref,
            $totalDefaultWidth, $totalLockedColumns);

        // for unlock column
        if (!empty($unLockedPref)) {
            foreach ($unLockedPref as $index => $pref) {
                if ($pref['show_status'] === true) {
                    $lastIndex = $index;
                    $preferenceWidth += (float)$pref['width'];
                    $totalWidth = $preferenceWidth;
                }
                if ($pref['show_status'] === true && $pref['user_updated'] == false) {
                    $userNonUpdatedColumns[] = $pref;
                }
            }
            $lastobjectOfUnlock = $unLockedPref[$lastIndex]['slug'];

            $totaluserNonUpdatedColumns = count($userNonUpdatedColumns);
            if ($totalWidth < 100) {
                $width = 100 - $totalWidth;
                if ($totaluserNonUpdatedColumns > 0) {
                    $eachColumnWidth = $width / $totaluserNonUpdatedColumns;
                }
                foreach ($userTablePreference['preferences'] as $key=> $userPerf){
                    foreach ($unLockedPref as $index => $unLockePreference) {
                        if ($totaluserNonUpdatedColumns > 0 && $unLockePreference['show_status'] == true && $unLockePreference['user_updated'] == false) {
                            if($unLockePreference['slug'] == $userPerf['slug']){
                                $unLockedPref[$index]['width'] = (float)$userPerf['width'] + $eachColumnWidth."%";
                            }
                        }
                        if ($totaluserNonUpdatedColumns == 0 && $unLockePreference['show_status'] == true && $unLockePreference['user_updated'] == true) {
                            if($lastobjectOfUnlock == $userPerf['slug']){
                                $unLockedPref[$lastIndex]['width'] = (float)$userPerf['width'] + $width . "%";;
                                break;
                            }
                        }
                    }
                }
            }
            foreach ($unLockedPref as $un_lock) {
                $un_lock['width_px'] = ((float)$un_lock['width'] * (float)$userTablePreference['unfreez_table_width_px']) / 100 ."px";
                foreach ($userTablePreference['preferences'] as $key => $pref) {
                    if ($un_lock['slug'] == $pref['slug']) {
                        $userTablePreference['preferences'][$key] = $un_lock;
                    }
                }
            }
        }
        return [
            'preferences'=>$userTablePreference['preferences'],
            'unLockedPref' => $unLockedPref,
            'lockedPref' => $lockedPref,
            'lockedColumns' => $lockedColumns,
            'unfreez_table_width_px'=>$userTablePreference['unfreez_table_width_px'],

        ];
    }*/
    public function lockAndUnLockColumnWidthAdjustment($userTablePreference, $unfreezeTablePixels, $screenResolution, $freezeTablePixels){

        $totalWidth = 0;
        $lastKey = null;
        $lockedPref = [];
        $lastIndex = null;
        $unLockedPref = [];
        $lockedColumns = [];
        $preferenceWidth = 0;
        $eachColumnWidth = 0;
        $widthUpdateObj = null;
        $totalDefaultWidth = 0;
        $lastLockedIndex = null;
        $totalLockedColumns = 0;
        $totalUnLockedColumns = 0;
        $lockedPreferenceWidth = 0;
        $userNonUpdatedColumns = [];
        $defaultPreferenceWidth = 0;
        $totalLockedDefaultWidth = 0;
        $actionSelectionPreferenceWidth = 0;
        foreach ($userTablePreference as $key => $preference) {
            //for un locked columns table
            if($preference['slug'] !== 'selection' && $preference['slug'] !== 'action'  && $preference['locked'] !== true){
                $unLockedPref[] = $preference;
                $totalUnLockedColumns++;
            }
            //for locked columns table
            if ($preference['slug'] != 'selection' && $preference['slug'] != 'action' && $preference['locked'] == true) {
                $lockedColumns[] = $preference;
                $totalLockedColumns = count($lockedColumns);
            }
            if(isset($preference['locked']) && $preference['locked'] == true ){
                $defaultPreferenceWidth += (float)$preference['width'];
                $totalDefaultWidth = $defaultPreferenceWidth;
                $lockedPref[] = $preference;
            }
        }
        // this check get all unfreez columns whose show status is true and this check is commented because we need to get all columns of unfreez tabe to get their width in pixels
       /* $unLockedPref = array_filter($unLockedPref, function ($item) {
            return $item['show_status'] == 'true';
        });*/
        //for lock column
        $userTablePreference = $this->getLockedColumnsCustomWidth($lockedColumns, $lockedPref, $userTablePreference,
            $screenResolution, $unfreezeTablePixels, $freezeTablePixels,
            $lastLockedIndex, $lastIndex, $unLockedPref,
            $totalDefaultWidth, $totalLockedColumns);

        // for unlock column
        if (!empty($unLockedPref)) {
            foreach ($unLockedPref as $index => $pref) {
                if ($pref['show_status'] === true) {
                    $lastIndex = $index;
                    $preferenceWidth += (float)$pref['width'];
                    $totalWidth = $preferenceWidth;
                }
                if ($pref['show_status'] === true && $pref['user_updated'] == false) {
                    $userNonUpdatedColumns[] = $pref;
                }
            }
//            $lastobjectOfUnlock = $unLockedPref[$lastIndex]['slug'];

            $totaluserNonUpdatedColumns = count($userNonUpdatedColumns);
            if ($totalWidth < 100) {
                $width = 100 - $totalWidth;
                if ($totaluserNonUpdatedColumns > 0) {
                    $eachColumnWidth = $width / $totaluserNonUpdatedColumns;
                }
            }
            foreach ($unLockedPref as $un_lock) {
                $un_lock['width_px'] = ((float)$un_lock['width'] * (float)$userTablePreference['unfreez_table_width_px']) / 100 ."px";
                foreach ($userTablePreference['preferences'] as $key => $pref) {
                    if ($un_lock['slug'] == $pref['slug']) {
                        $userTablePreference['preferences'][$key] = $un_lock;
                    }
                }
            }
        }
        return [
            'preferences'=>$userTablePreference['preferences'],
            'unLockedPref' => $unLockedPref,
            'lockedPref' => $lockedPref,
            'lockedColumns' => $lockedColumns,
            'unfreez_table_width_px'=>$userTablePreference['unfreez_table_width_px'],

        ];
    }

    /**
     * getLockedColumnsCustomWidth
     *
     * @param array $lockedColumns
     * @param array $lockedPref
     * @param array $userTablePreference
     * @param integer $unfreezeTablePixels
     * @param integer $screenResolution
     * @param integer $lastLockedIndex
     * @param integer $lastIndex
     * @param array $unLockedPref
     * @param integer $totalDefaultWidth
     * @param integer $totalLockedColumns
     *
     * @return array
     */
    //commenting this code for backup previous work and to implement new changes
    /*public function getLockedColumnsCustomWidth($lockedColumns, $lockedPref, $userTablePreference,
                                                $screenResolution, $unfreezeTablePixels, $freezeTablePixels,
                                                $lastLockedIndex, $lastIndex, $unLockedPref,
                                                $totalDefaultWidth,$totalLockedColumns){
        $lock_cols = [];
        $width_array = [];
        $countLockColumns = 0;
        $actionSelectionPreferenceWidth = 0;
        $userNonUpdatedColumns = [];
        $preferenceLockedWidth = 0;
        $totalPx = (count($unLockedPref) == 0) ? (float)$screenResolution : (float)$freezeTablePixels;
        //for updating action and selection value
        $percentage = PxToPercentage($totalPx);
        $actionWidth = $selectionWidth = false;
        foreach ($userTablePreference as  $key=>$preference){
            if($preference['slug'] == 'selection' ){
                $userTablePreference[$key]['width'] = $percentage['selection']."%";
                $userTablePreference[$key]['width_px'] = $percentage['selection_px'];
                $totalDefaultWidth += $percentage['selection'];
                $selectionWidth = true;
            }
            if($preference['slug'] == 'action' ){
                $userTablePreference[$key]['width'] = $percentage['action']."%";
                $userTablePreference[$key]['width_px'] = $percentage['action_px'];
                $totalDefaultWidth += $percentage['action'];
                $actionWidth = true;
            }
            $actionSelectionPreferenceWidth += (float)$preference['width'];
            if($actionWidth && $selectionWidth){
                break;
            }
        }
        if (!empty($lockedPref)) {
            foreach ($lockedColumns as $lockedIndex => $locked) {
                $lastLockedIndex = $lockedIndex;
                $preferenceLockedWidth += (float)$locked['width'];
            }
            //if locked column width is less than 100 and unlocked columns are 0
            if ($totalDefaultWidth < 100 && empty($unLockedPref) ) {
                $widthLocked = 100 - $totalDefaultWidth;
                $lockedWidthUpdateObj = $lockedColumns[$lastLockedIndex];
                $lockedWidthUpdateObj['width'] = (float)$lockedWidthUpdateObj['width'] + $widthLocked . "%";
                $lockedColumns[$lastLockedIndex] = $lockedWidthUpdateObj;
            }
            //if locked column width is less than 100 and unlocked columns are greater than 0
            if ($totalDefaultWidth < 100 && !empty($unLockedPref) ) {
                foreach ($unLockedPref as $index => $pref) {
                    if ($pref['show_status'] === true) {
                        $lastIndex = $index;
                    }
                    if ($pref['show_status'] === true && $pref['user_updated'] == false) {
                        $userNonUpdatedColumns[] = $pref;
                    }
                }
                $totaluserNonUpdatedColumns = count($userNonUpdatedColumns);
                $widthLocked = 100 - $totalDefaultWidth;
                if ($totaluserNonUpdatedColumns > 0) {
                    $eachColumnWidth = $widthLocked / $totaluserNonUpdatedColumns;
                }
                foreach ($unLockedPref as $index => $unLockePreference) {
                    if ($totaluserNonUpdatedColumns > 0 && $unLockePreference['show_status'] == true && $unLockePreference['user_updated'] == false) {
                        $unLockedPref[$index]['width'] = (float)$unLockePreference['width'] + $eachColumnWidth."%";
                    }
                    if ($totaluserNonUpdatedColumns == 0 && $unLockePreference['show_status'] == true && $unLockePreference['user_updated'] == true) {
                        $unlockedWidthUpdateObj = $unLockedPref[$lastIndex];
                        $unlockedWidthUpdateObj['width'] = (float)$unlockedWidthUpdateObj['width'] + $widthLocked . "%";
                        $unLockedPref[$lastIndex] = $unlockedWidthUpdateObj;
                        break;
                    }
                }
                foreach ($unLockedPref as $un_lock) {
                    $un_lock['width_px'] = ((float)$un_lock['width'] * (float)$unfreezeTablePixels) / 100 ."px";
                    foreach ($userTablePreference as $key => $pref) {
                        if ($un_lock['slug'] == $pref['slug']) {
                            $userTablePreference[$key] = $un_lock;
                        }
                    }
                }
            }
            foreach ($lockedColumns as $lock) {
                if($totalDefaultWidth <= 100){
                    $totalPx = (count($unLockedPref) == 0) ? (float)$screenResolution : (float)$freezeTablePixels;
                    $lock['width_px'] = round(((float)$lock['width'] * (float)$totalPx) / 100  , 2)."px";
                }
                foreach ($userTablePreference as $key => $pref) {
                    if ($lock['slug'] == $pref['slug']) {
                        $userTablePreference[$key] = $lock;
                    }
                }
            }
            // for assigning width in pixels to action and selection
            foreach ($lockedPref as $lockk) {
                if ($lockk['slug'] == 'selection' || $lockk['slug'] == 'action') {
                    if($lockk['slug'] == 'selection'){
                        $lockk['width'] = $percentage['selection']."%";
                        $lockk['width_px'] = "30px";
                    }
                    if($lockk['slug'] == 'action'){
                        $lockk['width'] = $percentage['action']."%";
                        $lockk['width_px'] = "50px";
                    }
                    foreach ($userTablePreference as $key => $pref) {
                        if ($lockk['slug'] == $pref['slug']) {
                            $userTablePreference[$key] = $lockk;
                        }
                    }
                }
            }
        }
        //if locked column width is grater than 100
        if($totalDefaultWidth > 100){
            // assigning custom width according to locked columns and default columns
            $width_array = customColumnsWidth($totalLockedColumns, $width_array, $lockedColumns, $totalPx);
            foreach ($userTablePreference as $key => $preference) {
                if ($preference['slug'] != 'selection' && $preference['slug'] != 'action' && $preference['locked'] == true) {
                    $userTablePreference[$key]['width'] = $width_array[$countLockColumns];
                    $countLockColumns++;
                    if($countLockColumns == $totalLockedColumns){
                        break;
                    }
                }
            }
            // Converting percentage width into Pixels
            foreach ($userTablePreference as $key => $lock_col) {
                if ($lock_col['slug'] != 'selection' && $lock_col['slug'] != 'action' && $lock_col['locked'] == true) {
                    $totalPx = (count($unLockedPref) == 0) ? (float)$screenResolution : (float)$freezeTablePixels;
                    $lock_col['width_px'] = round(((float)$lock_col['width'] * (float)$totalPx) / 100 ,2)."px";
                }
                if($lock_col['slug'] == 'selection'){
                    $lock_col['width_px'] = config('constants.SELECTION_COLUMN_WIDTH');
                }
                if($lock_col['slug'] == 'action'){
                    $lock_col['width_px'] = config('constants.ACTION_COLUMN_WIDTH');
                }

                $lock_cols[] = $lock_col;
                $userTablePreference = $lock_cols;
            }
        }
        return [
            'preferences' => $userTablePreference,
            'unfreez_table_width_px' => $unfreezeTablePixels
        ];
    }*/
    public function getLockedColumnsCustomWidth($lockedColumns, $lockedPref, $userTablePreference,
                                                $screenResolution, $unfreezeTablePixels, $freezeTablePixels,
                                                $lastLockedIndex, $lastIndex, $unLockedPref,
                                                $totalDefaultWidth,$totalLockedColumns){
        $lock_cols = [];
        $width_array = [];
        $countLockColumns = 0;
        $actionSelectionPreferenceWidth = 0;
        $userNonUpdatedColumns = [];
        $preferenceLockedWidth = 0;
        $totalPx = (count($unLockedPref) == 0) ? (float)$screenResolution : (float)$freezeTablePixels;
        //for updating action and selection value
        $percentage = PxToPercentage($totalPx);
        $actionWidth = $selectionWidth = false;
        foreach ($userTablePreference as  $key=>$preference){
            if($preference['slug'] == 'selection' ){
                $userTablePreference[$key]['width'] = $percentage['selection']."%";
                $userTablePreference[$key]['width_px'] = $percentage['selection_px'];
                $totalDefaultWidth += $percentage['selection'];
                $selectionWidth = true;
            }
            if($preference['slug'] == 'action' ){
                $userTablePreference[$key]['width'] = $percentage['action']."%";
                $userTablePreference[$key]['width_px'] = $percentage['action_px'];
                $totalDefaultWidth += $percentage['action'];
                $actionWidth = true;
            }
            $actionSelectionPreferenceWidth += (float)$preference['width'];
            if($actionWidth && $selectionWidth){
                break;
            }
        }
        if (!empty($lockedPref)) {
            foreach ($lockedColumns as $lockedIndex => $locked) {
                $lastLockedIndex = $lockedIndex;
                $preferenceLockedWidth += (float)$locked['width'];
            }

            if ($totalDefaultWidth < 100 && !empty($unLockedPref) ) {
                $totaluserNonUpdatedColumns = count($userNonUpdatedColumns);
                $widthLocked = 100 - $totalDefaultWidth;
                if ($totaluserNonUpdatedColumns > 0) {
                    $eachColumnWidth = $widthLocked / $totaluserNonUpdatedColumns;
                }
                foreach ($unLockedPref as $un_lock) {
                    $un_lock['width_px'] = ((float)$un_lock['width'] * (float)$unfreezeTablePixels) / 100 ."px";
                    foreach ($userTablePreference as $key => $pref) {
                        if ($un_lock['slug'] == $pref['slug']) {
                            $userTablePreference[$key] = $un_lock;
                        }
                    }
                }
            }
            foreach ($lockedColumns as $lock) {
                if($totalDefaultWidth <= 100){
                    $totalPx = (count($unLockedPref) == 0) ? (float)$screenResolution : (float)$freezeTablePixels;
                    $lock['width_px'] = round(((float)$lock['width'] * (float)$totalPx) / 100  , 2)."px";
                }
                foreach ($userTablePreference as $key => $pref) {
                    if ($lock['slug'] == $pref['slug']) {
                        $userTablePreference[$key] = $lock;
                    }
                }
            }
            // for assigning width in pixels to action and selection
            foreach ($lockedPref as $lockk) {
                if ($lockk['slug'] == 'selection' || $lockk['slug'] == 'action') {
                    if($lockk['slug'] == 'selection'){
                        $lockk['width'] = $percentage['selection']."%";
                        $lockk['width_px'] = "30px";
                    }
                    if($lockk['slug'] == 'action'){
                        $lockk['width'] = $percentage['action']."%";
                        $lockk['width_px'] = "50px";
                    }
                    foreach ($userTablePreference as $key => $pref) {
                        if ($lockk['slug'] == $pref['slug']) {
                            $userTablePreference[$key] = $lockk;
                        }
                    }
                }
            }
        }
        //if locked column width is grater than 100
        if($totalDefaultWidth > 100){
            // Converting percentage width into Pixels
            foreach ($userTablePreference as $key => $lock_col) {
                if ($lock_col['slug'] != 'selection' && $lock_col['slug'] != 'action' && $lock_col['locked'] == true) {
                    $totalPx = (count($unLockedPref) == 0) ? (float)$screenResolution : (float)$freezeTablePixels;
                    $lock_col['width_px'] = round(((float)$lock_col['width'] * (float)$totalPx) / 100 ,2)."px";
                }
                if($lock_col['slug'] == 'selection'){
                    $lock_col['width_px'] = config('constants.SELECTION_COLUMN_WIDTH');
                }
                if($lock_col['slug'] == 'action'){
                    $lock_col['width_px'] = config('constants.ACTION_COLUMN_WIDTH');
                }

                $lock_cols[] = $lock_col;
                $userTablePreference = $lock_cols;
            }
        }
        return [
            'preferences' => $userTablePreference,
            'unfreez_table_width_px' => $unfreezeTablePixels
        ];
    }
    public function getDefaultColumnsArray($module)
    {
        switch($module){
            case 'item':
                $staticColumn =  'name';
                break;
            case 'customer':
            case 'supplier':
                $staticColumn =  'display_name';
                break;
            case 'estimates':
                $staticColumn =  'estimate_date';
                break;
            case 'invoices':
                $staticColumn =  'invoice_date';
                break;
            case 'sales-order':
            case 'purchase-order':
                $staticColumn =  'order_date';
                break;
            case 'bills':
                $staticColumn =  'bill_date';
                break;
            case 'credit-notes':
                $staticColumn =  'credit_note_date';
                break;
                case 'payment-received':
                case 'bill-payment-received':
                $staticColumn =  'payment_date';
                break;
            case 'accounts':
                $staticColumn =  'title';
                break;
        }
        return ['selection',$staticColumn,'action'];
    }

    public function tableWidthAdjustment($userTablePreference, $defaultUnfreezeTable, $screenResolution, $module, $userId, $organizationId){

        $totalUnLockedCol = 0;
        $minimunColumnWidthPx = config('app.minimum_other_column_width');
        $unLockedColTotalWidth = 0 ;
        foreach ($userTablePreference as $totalUnlockColumns){
            if($totalUnlockColumns['slug'] !== 'selection' && $totalUnlockColumns['slug'] !== 'action'  && $totalUnlockColumns['locked'] !== true){
                $unLockedCol[] = $totalUnlockColumns;
                $unLockedColTotalWidth += (float)$totalUnlockColumns['width'];
                $totalUnLockedCol ++;
            }
        }
        $minimumUnfreezeTableWidthPx = $minimunColumnWidthPx * $totalUnLockedCol;
        $minimumUnfreezeTableWidthPercentage = ($minimumUnfreezeTableWidthPx * 100) / $screenResolution;
        if($unLockedColTotalWidth >  (float)$defaultUnfreezeTable ){
            if($unLockedColTotalWidth < $minimumUnfreezeTableWidthPercentage){
                $unfreezeTable = $minimumUnfreezeTableWidthPercentage;
            }else{
                $unfreezeTable = $unLockedColTotalWidth."%";
            }
        }elseif($unLockedColTotalWidth < $minimumUnfreezeTableWidthPercentage){
            $unfreezeTable = $minimumUnfreezeTableWidthPercentage."%";
        }
        else{
            $unfreezeTable = $unLockedColTotalWidth."%";
        }
        $userSetting = UserTableSetting::where('slug', $module)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if($userSetting){
            $update = [
                'unfreez_table_width' => $unfreezeTable
            ];
            $userSetting->update($update);
        }
        return $unfreezeTable;
    }

    public function updateInvitedUserIdAndNameInOwnerPreference($userName,$organizationOwnerId,
                                                                $data,$organizationId,$userId){
        $ownerResult =null;
        $ownerTableSetting = UserTableSetting::where('slug', $data['slug'])
            ->where('created_by', $organizationOwnerId)->where('organization_id', $organizationId)->first();
        if($ownerTableSetting){
            $ownerTableSettingPreference = json_decode($ownerTableSetting->preferences);
            foreach ($ownerTableSettingPreference as $key => $ownerTablePreference) {
                // for not updating selection and action objects status
                if ($ownerTablePreference->slug !== 'selection' && $ownerTablePreference->slug !== 'action') {
                    if (in_array($ownerTablePreference->slug, $data['lock_column'])) {
                        if($ownerTablePreference->default == false){
                            if(!in_array($userId, $ownerTablePreference->used_by)){
                                $ownerTablePreference->used_by[] =  $userId;
                                $ownerTablePreference->used_by_user_name[] =  $userName;
                            }
                        }
                    }
                    if (!in_array($ownerTablePreference->slug, $data['lock_column'])) {
                        if($ownerTablePreference->used_by){
                            if (($userIdIndex = array_search($userId, $ownerTablePreference->used_by)) !== false) {
                                unset($ownerTablePreference->used_by[$userIdIndex]);
                                $ownerTablePreference->used_by = array_values($ownerTablePreference->used_by);
                            }
                            if (($userNameIndex = array_search($userName, $ownerTablePreference->used_by_user_name)) !== false) {
                                unset($ownerTablePreference->used_by_user_name[$userNameIndex]);
                                $ownerTablePreference->used_by_user_name = array_values($ownerTablePreference->used_by_user_name);
                            }
                        }
                    }
                }
            }
            $ownerResult = json_encode($ownerTableSettingPreference);
        }
        return $ownerResult;
    }
}
