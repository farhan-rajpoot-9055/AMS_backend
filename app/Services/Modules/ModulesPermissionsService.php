<?php

namespace App\Services\Modules;

use App\Models\Account\Account;
use App\Models\Account\AccountGroup;
use App\Models\Account\ImsBmsAccountsPivot;
use App\Models\Currency\Currency;
use App\Models\Invoice\InvoiceTerm;
use App\Models\Item\ItemUnit;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;
use App\Models\Organization\DefaultUserOrganization;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\PaymentMode;
use App\Models\Preference;
use App\Models\Tax;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrganizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ModulesPermissionsService
{
    /**
     * Get all taxes
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @return mixed
     */
    public function list($page = null, $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $userId = Auth::user()->id;
        $organizationModules = [];
        $modules = ModulesPermissions::where('created_by',$userId)
            ->groupBy('organization_id');
        if(config('constants.SHOW_OLD_ACCOUNTS')){
            $modules->where('slug', '!=', 'accounts');
        }
        $modules = $modules->get();
        //above where clause is only used in bugfix branch when we switch in accounts branch we will remove this clause
       foreach($modules as $module){
           $organizationModules[$module->organization_id] = ModulesPermissions::where('organization_id',$module->organization_id)
               ->get();
       }
        return $organizationModules;
    }

    /**
     * Create a tax
     *
     * @param array $modules
     * @return mixed
     */
    public function store($modules)
    {
        $userId = Auth::user()->id;
        $organization_id = $modules['organization_id'];
        $organization = DB::table('organizations')
//            ->where('owner_id',$userId)
            ->where('id', $organization_id)
            ->whereJsonDoesntContain('platform_type','expense')
            ->first();

        if (!$organization) {
            abort(404, 'Organization not exist.');
        }

        if ($organization->created_by_platform == '["ims"]') {
            if (Auth::user()->user_active != 'enabled') {
                abort(401, 'User not active in ims.');
            }
        }

        $this->storeModulesPermissions($userId, $organization_id, $modules['modules']);
        $updateData = ["platform_type" => config('app.sharedImsBooks')]; //["ims","books"]

        $organizations = Organization::where('id', $organization_id)
            ->first();
        if (!$organizations) {
            abort(404, "Organization not found.");
        }

        if($organizations['platform_type'] == config('app.ims')){
            DB::beginTransaction();
            $organizations->update($updateData);
//      Start  Shared Data to Related to Organization
            // $this->sharedUser($userId, $organization_id, $updateData);
            // $this->sharedWarehouse($userId, $organization_id, $updateData);
            // $this->sharedCurrency($userId, $organization_id, $updateData);
            // $this->sharedInvoiceTerms($userId, $organization_id, $updateData);
            // $this->sharedAccountGroup($userId, $organization_id, $updateData);
            // $this->sharedAccount($userId, $organization_id, $updateData);
            // $this->sharedPreference($userId, $organization_id, $updateData);
            // $this->sharedItemUnits($userId, $organization_id, $updateData);
            // $this->sharedPaymentMethods($userId, $organization_id, $updateData);
            $this->sharedOrganizationUser($userId, $organization_id, $updateData);


            if(!config('constants.SHOW_OLD_ACCOUNTS')){
                //$this->getImsAccounts( $modules['organization_id']);
//                with(new OrganizationService())->assignAccountsToOrganization($userId, $organizations, $organization->base_currency_id);
                $this->sharedAccount($userId, $organization_id, $updateData, $organizations, $organization->base_currency_id);
                ItemsInventoryAssetsAccountUpdate($organization);
                $this->updateJournalEntries($organization_id);
            }
//      End  Shared Data to Related to Organization
            DB::commit();
        }
        // $this->sharedModules($userId, $organization_id, $updateData);

        $decode_arr = json_decode_platform_type($organization->platform_type);
        $organization->platform_type = "ims,books";

        return ["Modules Permissions created successfully.",
            'Organization' => $organization
        ];
    }

    /**
     * Get a tax
     *]
     * @return mixed
     */
    public function show()
    {
        $userId = Auth::user()->id;
        $organizationId = request()->_current_user->current_organization_id;
        $result = ModulesPermissions::where('created_by',$userId)
        ->whereJsonContains('platform_type', config('app.platformtype_name'))
        ->where('organization_id',$organizationId)->get();
        return $result;
    }

    /**
     * Get a tax for edit
     *
     * @param integer $taxId
     * @return mixed
     */
    public function getEditData($taxId)
    {
        return $this->show($taxId);
    }

    /**
     * Update a tax
     *
     * @param array $data
     * @param integer $taxId
     * @return mixed
     */
    public function update($data, $taxId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tax::exists($taxId, $organizationId)) {
            abort(404, 'Tax ID not found.');
        }

        if (Tax::hasTransactions($taxId, $organizationId)) {
            abort(422, 'Can not update this tax as it has ongoing transactions.');
        }

        $tax = Tax::where('id', $taxId)->where('organization_id', $organizationId)->first();
        $data = [
            'name' => $data['name'],
            'rate' => $data['rate'],
            'is_compound' => $data['is_compound'],
            'authority' => isset($data['authority']) ? $data['authority'] : null
        ];
        $tax->update($data);
        return $tax;
    }

    /**
     * Delete a tax
     *
     * @param integer $taxId
     * @return mixed
     */
    public function destroy($taxId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tax::exists($taxId, $organizationId)) {
            abort(404, 'Tax ID not found.');
        }

        if (Tax::hasTransactions($taxId, $organizationId)) {
            abort(422, 'Can not delete this tax as it has ongoing transactions.');
        }
        $tax = Tax::where('id', $taxId)
            ->where('organization_id', $organizationId)->first();
        return $tax->delete();
    }

    /**
     * Shared User data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedUser($userId, $organization_id, $updateData)
    {
        $user = User::where('id', $userId)
            ->first();
        if (!$user) {
            abort(404, "User not found.");
        }
        return $user->update($updateData);
    }

    /**
     * shared Warehouse data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedWarehouse($userId, $organization_id, $updateData)
    {
        $wareHouse = Warehouse::where('organization_id', $organization_id)
            ->first();
        if (!$wareHouse) {
            abort(404, "Warehouse not found.");
        }
        return $wareHouse->update($updateData);
    }

    /**
     * shared Currency data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedCurrency($userId, $organization_id, $updateData)
    {
        $currencyInfo = Currency::where('organization_id', $organization_id)
            ->first();
        if (!$currencyInfo) {
            abort(404, "Currency not found.");
        }
        return $currencyInfo->update($updateData);
    }

    /**
     * shared Invoice Terms data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedInvoiceTerms($userId, $organization_id, $updateData)
    {
        $invoiceTerm = InvoiceTerm::where('organization_id', $organization_id)
            ->first();
        if (!$invoiceTerm) {
            abort(404, "Payment term not found.");
        }
        return $invoiceTerm->update($updateData);
    }

    /**
     * shared Account Group data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedAccountGroup($userId, $organization_id, $updateData)
    {
        $accountGroup = AccountGroup::where('organization_id', $organization_id)
            ->first();
        if (!$accountGroup) {
            abort(404, "There are no account group registered by this id.");
        }
        return $accountGroup->update($updateData);
    }

    /**
     * shared Account data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @param array $organizations
     * @param array $organizationBaseCurrencyId
     * @return object
     */
    private function sharedAccount($userId, $organization_id, $updateData, $organizations, $organizationBaseCurrencyId)
    {
        $accounts = Account::where('organization_id', $organization_id)
            ->get();

        if (count($accounts) > 0) {
            foreach ($accounts as $account){
                $account->update($updateData);
            }
        }else{
            with(new OrganizationService())->assignAccountsToOrganization($userId, $organizations, $organizationBaseCurrencyId);
        }

    }

    /**
     * shared Preference data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedPreference($userId, $organization_id, $updateData)
    {
        $preference = Preference::where('organization_id', $organization_id)
            ->first();
        if (!$preference) {
            abort(404, "Preference not found.");
        }
        return $preference->update($updateData);
    }

    /**
     * shared Item Units data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedItemUnits($userId, $organization_id, $updateData)
    {
        $itemUnit = ItemUnit::where('organization_id', $organization_id)
            ->first();
        if (!$itemUnit) {
            abort(404, "item Unit not found.");
        }
        return $itemUnit->update($updateData);
    }

    /**
     * shared Payment Methods data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedPaymentMethods($userId, $organization_id, $updateData)
    {
        $paymentMode = PaymentMode::where('organization_id', $organization_id)
            ->first();
        if (!$paymentMode) {
            abort(404, "PaymentMode not found.");
        }
        return $paymentMode->update($updateData);
    }

    /**
     * shared Organization User data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    private function sharedOrganizationUser($userId, $organization_id, $updateData)
    {
        $organizationUsers = OrganizationUser::where('organization_id', $organization_id)
            ->first();
        if (!$organizationUsers) {
            abort(404, "Organization Users not found.");
        }
        return $organizationUsers->update($updateData);
    }
    /**
     * store Modules Permissions to database
     *
     * @param array $modulePermissions
     * @param int $organization_id
     * @param int $userId
     * @return mixed
     */
    public function storeModulesPermissions($userId, $organization_id, $modulePermissions, $defaultPermission = false)
    {
        $modules = [];
        $modulesId = [];
        $modulesStatus = [];
        if(isset($modulePermissions) && $modulePermissions != null){
            foreach($modulePermissions as $modulePermission){
                $modulesId[] = $modulePermission['id'];
                $modulesStatus[$modulePermission['id']]['status'] = $modulePermission['status'];
            }
        }
        $generalModules = GeneralModules::where('active',1)
            ->whereIn('id',$modulesId)
            ->get();
        foreach($generalModules as $gModule){
            if(config('constants.MODULE_PERMISSION') == true){
                $status = $modulesStatus[$gModule['id']]['status'];
            }else{
                $status = true;
            }
            if($gModule['slug'] =='item'){
                $status = true;
            }elseif($gModule['slug'] =='contact'){
                $status = true;
            }elseif($gModule['slug'] =='accounts'){
                $status = true;
            }


            $checkModule = ModulesPermissions::where(['general_modules_id' => $gModule['id'], 'organization_id' => $organization_id])
                ->whereJsonContains('platform_type','books')->first();
            if($checkModule){
                $modules[] = $checkModule->update([
                    "general_modules_id" => $gModule['id'],
                    "name" => $gModule['name'],
                    "slug" => $gModule['slug'],
                    "set_status" => $status,
                    "organization_id" => $organization_id,
                    "platform_type" => config('app.platform_type'),
                    "created_by" => $userId,
                    "updated_by" => 'user'
                ]);
            }else{
                $modules[] = ModulesPermissions::create([
                    "general_modules_id" => $gModule['id'],
                    "name" => $gModule['name'],
                    "slug" => $gModule['slug'],
                    "set_status" => ($defaultPermission === true || $gModule['status'] === 1) ? true : $status,
                    "organization_id" => $organization_id,
                    "platform_type" => config('app.platform_type'),
                    "created_by" => $userId,
                    "updated_by" => 'system'
                ]);
            }
        }
        if(config('constants.SHOW_OLD_ACCOUNTS')) {
            $generalAccountModules = GeneralModules::where('slug','accounts')->first();
            $checkModule = ModulesPermissions::where(['general_modules_id' => $generalAccountModules->id, 'organization_id' => $organization_id])->first();
            if($checkModule){
                $modules[] = $checkModule->update([
                    "general_modules_id" => $generalAccountModules->id,
                    "name" => $generalAccountModules->name,
                    "slug" => $generalAccountModules->slug,
                    "set_status" => true,
                    "organization_id" => $organization_id,
                    "platform_type" => config('app.platform_type'),
                    "created_by" => $userId,
                    "updated_by" => 'user'
                ]);
            }else{
                $modules[] = ModulesPermissions::create([
                    "general_modules_id" => $generalAccountModules->id,
                    "name" => $generalAccountModules->name,
                    "slug" => $generalAccountModules->slug,
                    "set_status" => true,
                    "organization_id" => $organization_id,
                    "platform_type" => config('app.platform_type'),
                    "created_by" => $userId,
                    "updated_by" => 'system'
                ]);
            }
        }
        return $modules;
    }

    /**
     * shared Modules Permissions to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @return object
     */
    private function sharedModules($userId, $organization_id, $updateData)
    {
        $arr_modules = config('constantModules');

        $modulesPermissions = ModulesPermissions::where('created_by', $userId)
            ->where('organization_id', $organization_id)
            ->get();
        foreach($modulesPermissions as $index => $module){
            if(array_key_exists($module->general_modules_name, $arr_modules)){
                $tableMain = $arr_modules[$module->general_modules_name][$module->general_modules_name];
                if($module->set_status == 1) {
                    DB::table($tableMain)
                        ->where('organization_id', $organization_id)
                        ->update($updateData);
                    if (is_array($arr_modules[$module->general_modules_name][$module->general_modules_name . '_ass'])) {
                        foreach ($arr_modules[$module->general_modules_name][$module->general_modules_name . '_ass'] as $index2 => $module) {
                            if (!is_array($module)) {
                                $tableAssociative = $module;
                                DB::table($tableAssociative)
                                    ->where('organization_id', $organization_id)
                                    ->update($updateData);
                            }
                        }
                    }
                }else{
                    $updateDataIms = ["platform_type" => config('app.jsonIms')]; //["ims"]
                    DB::table($tableMain)
                        ->where('organization_id', $organization_id)
                        ->update($updateDataIms);
                    if (is_array($arr_modules[$module->general_modules_name][$module->general_modules_name . '_ass'])) {
                        foreach ($arr_modules[$module->general_modules_name][$module->general_modules_name . '_ass'] as $index2 => $module) {
                            if (!is_array($module)) {
                                $tableAssociative = $module;
                                DB::table($tableAssociative)
                                    ->where('organization_id', $organization_id)
                                    ->update($updateDataIms);
                            }
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * get General Modules Preference
     *
     * @return object
     */
    public function getGeneralModulesPreference()
    {
        $userId = Auth::user()->id;
        $organization_id = request()->get('_current_user')->current_organization_id;
        $modules = ModulesPermissions::where('organization_id',$organization_id);
        if(config('constants.SHOW_OLD_ACCOUNTS')) {
            $modules = $modules->where('slug','!=','accounts');
        }
        $modules = $modules->get();
        return $modules;
    }

    /**
     * get General Modules
     *
     * @return object
     */
    public function generalModules()
    {
        $modules = GeneralModules::select(DB::raw('(name) AS label'),'id','name','slug', 'status','active','module_type','platform_type')
            ->wherejsoncontains('platform_type',config('app.platformtype_name'))
            ->where(['active'=>1]);
        if(config('constants.SHOW_OLD_ACCOUNTS')) {
            $modules = $modules->where('slug','!=','accounts');
        }
        $modules = $modules->get();
        return $modules;
    }

    /**
     * shared Payment Methods data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    public function updateGeneralModulesPreference($modules)
    {
        $userId = Auth::user()->id;
        $organization_id = request()->get('_current_user')->current_organization_id;

        $modules = $this->storeModulesPermissions($userId, $organization_id, $modules['modules']);

        // $updateData = ["platform_type" => config('app.sharedImsBooks')]; //["ims","books"]
        // $this->sharedModules($userId, $organization_id, $updateData);

        return $modules;
    }

     /**
     * Unshare Modules Permissions to database
     *
     * @param array $Permissions
     * @return mixed
     */
    public function unshareModulesPermissions($organization_id)
    {
        $modules = [];
        $organization = Organization::where('id', $organization_id)
        ->first();

    if (!$organization) {
        abort(404, 'Organization not exist.');
    }

    //$updateData = ;

    $organization->platform_type = config('app.unsharedImsBooks'); //["ims","books_deleted"]
        $organization->save();

        $organizationUsers = OrganizationUser::where('organization_id', $organization_id)
            ->first();
        $organizationUsers->platform_type = config('app.unsharedImsBooks'); //["ims","books_deleted"]
        $organizationUsers->save();

        $defaultUserOrganization = DefaultUserOrganization::where('default_organization_id', $organization_id)
            ->whereJsonContains('platform_type',config('app.platformtype_name')) //books
            ->delete();

    $permissions = ModulesPermissions::where('organization_id', $organization_id)
        ->update(['set_status'=>0]);

        return ['message' => 'Organization Successfully Deleted'];
    }


    /**
     * shared Payment Methods data to books
     *
     * @param integer $userId
     * @param integer $organization_id
     * @param array $updateData
     * @return object
     */
    public function unshareGeneralModulesPreference($modules)
    {
        $userId = Auth::user()->id;
        $organization_id = request()->get('_current_user')->current_organization_id;
        $modules = $this->unshareModulesPermissions($userId, $organization_id, $modules['modules']);
        return $modules;
    }

    public function getImsAccounts($organizationId){
        $oldAccounts = Account::where('organization_id',$organizationId)
            ->whereJsonContains('platform_type',config('app.ims'));
        //to check org old accounts
        $orgOldAccount = $oldAccounts->whereNotNull('account_group_id')->get();
        $oldAccounts  = $oldAccounts->get();
        if(count($orgOldAccount) > 0){
            foreach ($oldAccounts as $oldAccount){
                $data = [
                    'ims_account_id' =>$oldAccount->id,
                    'ims_account_title' =>$oldAccount->title,
                    'organization_id' =>$oldAccount->organization_id,
                ];
                $imsBmsAccount = ImsBmsAccountsPivot::store($data);
            }
        }
    }
    public function updateJournalEntries($organization_id){
        $journal = Journal::where('organization_id',$organization_id);
        if(count($journal->get()) > 0){
            $journal->update(['display_entry' => true]);
            JournalEntries::where('organization_id',$organization_id)->update(['display_entry' => true]);
            JournalDetails::where('organization_id',$organization_id)->update(['display_entry' => true]);
        }
    }
}
