<?php

namespace App\Services\FilterPreferences;

use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\FilterPreferences\GeneralFilterPreferences;
use App\Models\FilterPreferences\UserFilterPreferences;
use App\Models\Category\Category;
use App\Models\Contact\Contact;
use App\Models\Item\ItemUnit;
use App\Models\Organization\Organization;
use App\Models\TableSettings\GeneralTableSettings;
use App\Models\TableSettings\UserTableSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;


class FilterPreferenceService
{
    /**
     * List of Filter Preference
     *
     * @param array $module
     * @return mixed
     */
    public function list($module)
    {
        $clearFilter = false;
        $result =[];
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $generalFilterSetting = GeneralFilterPreferences::where('slug', $module);
        $userFilterSetting = UserFilterPreferences::where('slug', $module)
            ->where('created_by',$userId)->where('organization_id',$organizationId);
        $userFilter = $userFilterSetting->first();
        $generalFilter = false;
        if(!$userFilter){
            $userFilter =$generalFilterSetting->first();
            $generalFilter = true;
            $clearFilter = false;
        }
        $userFilterPreference = json_decode($userFilter->preferences,true);
        if($generalFilter == false){
            foreach ($userFilterPreference as $key=>$preference) {
                switch ($preference['slug']) {
                    case 'category_id':
                        $category = Category::where('id', $preference['id'])
                            ->where('organization_id', $organizationId)->first();
                        if($category){
                            $userFilterPreference[$key]['field_name'] = $category->name;
                        }
                        else{
                            if($preference['id'] == 0){
                                $userFilterPreference[$key]['id'] = 0;
                                $userFilterPreference[$key]['field_name'] = 'Uncategorized';
                            }else{
                                $userFilterPreference[$key]['id'] = '';
                            }
                            $userFilterSetting->update([
                                'preferences' => json_encode($userFilterPreference)
                            ]);
                        }
                        break;
                    // for future use
                    case 'customer_id':
                    case 'supplier_id':
                        $contact = Contact::where('id', $preference['id'])
                        ->where('organization_id', $organizationId)->first();
                            if($contact){
                                $userFilterPreference[$key]['field_name'] = $contact->first_name;
                            }
                            else{
                                $userFilterPreference[$key]['id'] = "";
                                $userFilterSetting->update([
                                    'preferences' => json_encode($userFilterPreference)
                                ]);
                            }
                            break;
                    case 'account_category_id':
                        $category = AccountCategory::where('id',$preference['id'])->first();
                        if($category){
                            $userFilterPreference[$key]['field_name'] = $category->name;
                        }
                        else{
                            $userFilterPreference[$key]['id'] = "";
                            $userFilterSetting->update([
                                'preferences' => json_encode($userFilterPreference)
                            ]);
                        }
                        break;
                    case 'account_type_id':
                        $type = AccountType::where('id',$preference['id'])->first();
                        if($type){
                            $userFilterPreference[$key]['field_name'] = $type->name;
                            $accountTypes = AccountType::where('account_category_id',$type->account_category_id)->get();
                            $userFilterPreference[$key]['options'] = $accountTypes;
                        }
                        else{
                            $userFilterPreference[$key]['id'] = "";
                            $userFilterSetting->update([
                                'preferences' => json_encode($userFilterPreference)
                            ]);
                        }
                        break;
                    case 'account_subtype_id':
                        $subType = AccountSubType::where('id',$preference['id'])->first();
                        if($subType){
                            $userFilterPreference[$key]['field_name'] = $subType->name;
                            $accountSubTypes = AccountSubType::where('account_type_id',$subType->account_type_id)->get();
                            $userFilterPreference[$key]['options'] = $accountSubTypes;
                        }
                        else{
                            $userFilterPreference[$key]['id'] = "";
                            $userFilterSetting->update([
                                'preferences' => json_encode($userFilterPreference)
                            ]);
                        }
                        break;
                }
            }
            foreach ($userFilterPreference as $key=>$preference){
                if (isset($userFilterPreference[$key])) {
                    $preferences = collect($userFilterPreference);
                    $oldKey = $key;
                    $newKey = $preferences->get($oldKey)['slug'];
                    $preferences->put($newKey, $preferences->pull($oldKey));
                    $userFilterPreference = $preferences->toArray();
                }
            }
            //decide clear_filter value either it is true of false
            $generalPref = $generalFilterSetting->first();
            $generalFilterPref= json_decode($generalPref->preferences,true);
            foreach ($generalFilterPref as $key=>$pref){
                if (isset($generalFilterPref[$key])) {
                    $pref = collect($generalFilterPref);
                    $oldKey = $key;
                    $newKey = $pref->get($oldKey)['slug'];
                    $pref->put($newKey, $pref->pull($oldKey));
                    $generalFilterPref = $pref->toArray();
                }
            }
            // Compare arrays
            $areEqual = $userFilterPreference == $generalFilterPref;
            $clearFilter = $areEqual ? false :true;
        }
        if($generalFilter == true){
            foreach ($userFilterPreference as $key=>$preference) {
            $userFilterPreference[$preference['slug']] = $preference;
            unset($userFilterPreference[$key]);
        }
    }
        $userFilter->preferences = $userFilterPreference;
        $userFilter->clear_filter = $clearFilter;
        return $userFilter;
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
            abort(404, "Organization not found.");
        }
        $generalFilter = GeneralFilterPreferences::where('slug', $data['slug'])->first();
        // check if record exist in general table  setting Table
        if (!$generalFilter) {
            abort(404, "Unknown Module.");
        }
        //for geting default vaule of preference according to slug from payload
        $generalFilterPreference = json_decode($generalFilter->preferences);
        $generalDefault = null;
        foreach ($generalFilterPreference as $key=>$generalPreference) {
            if ($generalPreference->slug === $data['preferences'][$key]['slug']) {
                $generalDefault = $generalPreference;
                break;
            }
        }
        $organizationOwnerId = $organization->owner_id;
        $userFilter = UserFilterPreferences::where('slug', $data['slug'])
            ->where('organization_id', $organizationId)
            ->where('created_by', $userId)->first();
        if (!$userFilter) {
            $userFilter = $this->createNewRecord($generalFilter, $data, $organizationId, $organizationOwnerId, $userId);
        }
        //update preference object
        $this->preferenceUpdated($userFilter, $data);
        $module = $userFilter->module_name != 'Item' ? $userFilter->module_name : 'Products & Services';
        $userFilter->preferences = json_decode($userFilter->preferences);
        return response()->json( ['filter_preference' => json_decode($userFilter),
            "message"=> $module." filter preference updated successfully"], 200);

//        return [
//            'filter_preference' => json_decode($userFilter)
//        ];
    }

    /**
     * Delete
     *
     * @param string $slug
     * @return mixed
     */
    public function reset($slug)
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if (!$organization) {
            abort(404, "Organization not found.");
        }
        $userFilter = UserFilterPreferences::where('slug',$slug)
            ->where('created_by',$userId)->where('organization_id',$organizationId)->first();
        if (!$userFilter) {
            abort(404, "Your " .$slug. " filter preference already reset");
        }
        return $userFilter->forceDelete();
    }

    /**
     * createNewRecord in userFilterPreferences Table
     *
     * @param array $generalFilter
     * @param array $data
     * @param integer $organizationId
     * @param integer $organizationOwnerId
     * @param integer $userId
     *
     * @return mixed
     */
    public function createNewRecord($generalFilter, $data, $organizationId, $organizationOwnerId, $userId){

        $makeData = [
            'module_name' => $generalFilter['module_name'],
            'slug' => $data['slug'],
            'preferences' => $generalFilter['preferences'],
            'organization_id' => $organizationId,
            'organization_owner_id' => $organizationOwnerId,
            'platform_type' => config('app.platform_type'),
            'created_by' => $userId,
        ];
        $userFilter = UserFilterPreferences::create($makeData);
        return $userFilter;
    }

    /**
     * updating preference in userFilterPreferences Table
     *
     * @param array $userFilter
     * @param array $data
     *
     * @return mixed
     */
    public function preferenceUpdated($userFilter,$data){
        $result = null;
        $updatedObjects= [];
        $userFilterPreference = json_decode($userFilter->preferences);
        foreach ($userFilterPreference as $key=>$preference) {
//            dump($data['preferences'][$key]['slug'],$preference->slug);
            if($data['preferences'][$key]['slug'] == 'current_balance'){
                $userFilterPreference[$key]->start_range = $data['preferences'][$key]['start_range'];
                $userFilterPreference[$key]->end_range = $data['preferences'][$key]['end_range'];
            }
            if($data['preferences'][$key]['slug'] == 'date_range'){
                $userFilterPreference[$key]->start = $data['preferences'][$key]['start'];
                $userFilterPreference[$key]->end = $data['preferences'][$key]['end'];
            }
            if ($preference->slug === $data['preferences'][$key]['slug']) {
                $result = $preference;
            }
            if ($result) {
                // if(isset($preference->options)){
                //     $options = $preference->options;
                //     $fieldValue = $data['preferences'][$key]['value'];
                //     foreach($options as $option){
                //         if($option->value == $fieldValue){
                //             $result->field_name = $option->name;
                //         }
                //     }
                // }
                $result->slug = $data['preferences'][$key]['slug'];
                $result->id = (isset($data['preferences'][$key]['id']) && $data['preferences'][$key]['id'] != null) ? $data['preferences'][$key]['id'] : "";
                if($data['preferences'][$key]['slug'] == 'category_id' && $data['preferences'][$key]['id'] == 0){
                    $result->id = "0";
                }
                $updatedObjects[] = $result;
            }
        }
        //dd(json_encode($updatedObjects));
//        dd($updatedObjects);
        $userFilter->update([
            'preferences' => json_encode($updatedObjects)
        ]);
        return $userFilterPreference;
    }
}
