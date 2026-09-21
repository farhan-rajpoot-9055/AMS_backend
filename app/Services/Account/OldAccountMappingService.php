<?php

namespace App\Services\Account;


use App\Models\Account\Account;
use App\Models\Account\AdminAccount;
use App\Models\Account\AdminAccountsMappingPivot;
use App\Models\Account\IndustryBusinessStructurePivot;
use App\Models\Account\OldAccountsMappingPivot;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\ImsBmsAccountsPivot;
use App\Models\Account\TypeForAccountMapping;
use App\Models\Bill\BillItemDetail;
use App\Models\Item\Item;
use App\Models\Item\ItemAdjustment;
use App\Models\Organization\Organization;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OldAccountMappingService
{

    /**
     * Accounts Mapping list
     *
     * @return array
     */
    public function list($page = null, $view = null, $sortBy, $orderBy,$account_category_id,$account_type_id,$account_subtype_id,$added_by, $resolution,$isApplied){
        //
    }


    /**
     * Fetches account categories list needed for account create
     *
     * @return mixed
     */
    public function getCreateData(){
        $orgId = request()->get('_current_user')->current_organization_id;
        $userOldAccount = Account::select('*', DB::raw('(title) AS label'), DB::raw('(id) AS value'))
            ->where('organization_id', $orgId)->whereNotNull('account_group_id')
            ->whereJsonContains('platform_type', 'books');
        $userOldAccounts = $userOldAccount->get();
        $organization = Organization::where('id',$orgId)->first();

        if (count($userOldAccounts) == 0 ) {
            return [
                'message' => 'old accounts are already mapped.',
                'data' => [
                    'status' => false,
                    'total_old_accounts' => 0,
                    'accounts' => null,
                    'account_options' => null,
                ]
            ];
        }
        if ( $organization->mapped_account_status == true) {
            return [
                'message' => 'old accounts are already mapped.',
                'data' => [
                    'status' => false,
                    'total_old_accounts' => 0,
                    'accounts' => null,
                    'account_options' => null,
                ]
            ];
        }
        foreach ($userOldAccounts as $key=>$old_account){
            $accountName = $this->getAccountName($old_account->title);
            $adminPivot = OldAccountsMappingPivot::whereIn('old_account_title',$accountName)->first();
            if($adminPivot){
                $account = Account::where(['admin_account_id' => $adminPivot->admin_account_id, 'organization_id' => $orgId])
                    ->whereNull('account_group_id')->first();
              if($account){
                    $userOldAccounts[$key]['selected_id'] = $account->id;
                }else{
                    $userOldAccounts[$key]['selected_id'] = null;
                }
            }else{
                $userOldAccounts[$key]['selected_id'] = null;
            }
        }
        $userCreatedOldAccountsIds = $userOldAccounts->pluck('id')->toArray();
        $accountOptions = Account::select('*',DB::raw('(title) AS label'),DB::raw('(id) AS value'))
            ->whereNotNull('admin_account_id')
            ->where('organization_id',$orgId);
//            if($organization->platform_type != 'books'){
        $accountOptions =  $accountOptions->whereNotIn('id', $userCreatedOldAccountsIds)
            ->whereNotIn(DB::raw('LOWER(TRIM(title))'), array_map('strtolower', array_map('trim', config('constants.AccountsNotForOldAccountMapping'))));
//            }
        $accountOptions = $accountOptions->get();
        return[
            'message' => 'old accounts are find for mapping',
            'data' => [
                'status' => true,
                'total_old_accounts' => count($userOldAccounts),
                'accounts' => $userOldAccounts,
                'account_options' => $accountOptions,
            ]
        ];
    }

    private function getAccountName($AccountName){
        if (str_contains($AccountName, 'General')) {
            $title = Str::after($AccountName, ' ');
            return [$AccountName, $title];
        }else{
            return ['General '.$AccountName, $AccountName];
        }
    }


    /**
     * Creates a new inventory account
     * API: POST/ accounts
     *
     * @param array $data
     * @return mixed
     */
    public function store($data){
        //
    }

    /**
     * Returns data required for inventory account edit
     *
     * @param integer $id
     * @return array
     */
    public function getEditData($id){
        //
    }

    /**
     * Account update
     *
     * @param $data
     * @return mixed
     */
    public function update($data){
        DB::beginTransaction();
        $organizationId = request()->get('_current_user')->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $currentUserId = request()->get('_current_user')->id;
        $ownerId = $organization->owner_id;
        if($currentUserId != $ownerId){
            abort(422,'You are not authorized to perform this action. Please contact your business Owner');
        }
        if($organization->mapped_account_status == 1) {
            abort(422,'Old Accounts Already Mapped');
        }
        $oldAccount = ImsBmsAccountsPivot::where('organization_id',$organizationId)->get();
        $totalOldAccounts = count($oldAccount);
        $totalPayload = count($data);
        $valueCounts = array_count_values($data);
        $duplicateValues = [];
        foreach ($valueCounts as $value => $count) {
            if ($count > 1) {
                $duplicateValues[] = $value;
            }
        }

        if (!empty($duplicateValues)) {
            abort(422,'No duplicate accounts are allowed to be mapped');
        }
        if($totalOldAccounts !== $totalPayload){
            abort(422,'All old accounts are required to be mapped');
        }

        $i=0;
        foreach ($data as $key=>$account){
            $newAccount = Account::where('id',$account)->where('organization_id', $organizationId)->first();
            if(!$newAccount){
                continue;
            }
            if($organization->created_by_platform == 'books'){
                $oldAccount = ImsBmsAccountsPivot::where('bms_account_id',$key)->where('organization_id', $organizationId)->first();
                $newAccountData = [
                    'ims_account_id' => $newAccount->id,
                    'ims_account_title' => $newAccount->title,
                ];
            }else{
                $oldAccount = ImsBmsAccountsPivot::where('ims_account_id',$key)->where('organization_id', $organizationId)->first();
                $newAccountData = [
                    'bms_account_id' => $newAccount->id,
                    'bms_account_title' => $newAccount->title,
                ];
            }

            if(!$oldAccount){
                continue;
            }
            $oldAccount->update($newAccountData);
            //updating item table account if old account is used
            /*Item Purchase Accounts Update*/
            $itemPurchaseAccount = Item::where('organization_id', $organizationId)
                ->where('purchase_account_id', $key);
            $countItemPurchaseAccount = (clone $itemPurchaseAccount)->count();
            if($countItemPurchaseAccount > 0){
                $itemPurchaseAccount->update(['purchase_account_id' => $newAccount->id]);
            }

            /*Item sales Accounts Update*/
            $itemSaleAccount = Item::where('organization_id', $organizationId)
                ->where('sales_account_id', $key);
            $countItemSaleAccount = (clone $itemSaleAccount)->count();
            if($countItemSaleAccount > 0){
                $itemSaleAccount->update(['sales_account_id' => $newAccount->id]);
            }
            /*Item Inventory Accounts Update*/
            $itemInventoryAccount = Item::where('organization_id', $organizationId)
                ->where('inventory_account_id', $key);
            $countItemInventoryAccount= (clone $itemInventoryAccount)->count();
            if($countItemInventoryAccount > 0){
                $itemInventoryAccount->update(['inventory_account_id' => $newAccount->id]);
            }

            /*Item Adjustment Accounts Update*/
            $itemAdjustmentAccount = ItemAdjustment::where('organization_id', $organizationId)
                ->where('account_id', $key);
            $countItemAdjustmentAccount = (clone $itemAdjustmentAccount)->count();
            if($countItemAdjustmentAccount > 0){
                $itemAdjustmentAccount->update(['account_id' => $newAccount->id]);
            }
            /*PurchaseOrder Item Accounts Update*/
            $purchaseOrderItemAccount =  PurchaseOrderItemDetail::where('organization_id', $organizationId)
                ->where('account_id', $key);
            $countPurchaseOrderItemAccount = (clone $purchaseOrderItemAccount)->count();
            if($countPurchaseOrderItemAccount > 0){
                $purchaseOrderItemAccount->update(['account_id' => $newAccount->id]);
            }
            /*Bill Item Accounts Update*/
            $billItemAccount =  BillItemDetail::where('organization_id', $organizationId)
                ->where('account_id', $key);
            $countBillItemAccount = (clone $billItemAccount)->count();
            if($countBillItemAccount > 0){
                $billItemAccount->update(['account_id' => $newAccount->id]);
            }

            Account::where(['id'=>$key,'organization_id'=> $organizationId])->whereNotNull('account_group_id')->delete();
            Organization:: where('id',$organizationId)->update(['mapped_account_status' => true]);
            $i++;
        }
        DB::commit();
        if(count($data) == $i){
            return ['message' => 'All accounts has been updated'];
        }else{
            abort(422,'Invalid account ids');
        }
    }

    /**
     * Deletes account
     *
     * @param integer $id
     * @param string $type
     */
    public function  destroy($id, $type=null){
        //
    }

    public function accountUsedInModules($accountId, $organizationId,$newAccountId){
        $itemPurchaseIds = [];
        $itemSaleIds = [];
        $itemAdjustmentIds = [];
        $POItemDetailIds = [];
        $billItemDetailIds = [];
        $itemPurchaseAccounts = Item::where('organization_id', $organizationId)
            ->where('purchase_account_id', $accountId)->get();
        if(count($itemPurchaseAccounts) > 0){
            foreach ($itemPurchaseAccounts as $itemPurchaseAccount ){
                $itemPurchaseIds[] = $itemPurchaseAccount->id;
                foreach ($itemPurchaseIds as $itemPurchaseId){
                    Item::where('id',$itemPurchaseId)->where('organization_id',$organizationId)->update([
                        'purchase_account_id'=>$newAccountId
                    ]);
                }
            }
        }

        $itemSaleAccounts =  Item::where('organization_id', $organizationId)
            ->where('sales_account_id', $accountId)->get();
        if(count($itemSaleAccounts) > 0){
            foreach ($itemSaleAccounts as $itemSaleAccount ){
                $itemSaleIds[] = $itemSaleAccount->id;
                foreach ($itemSaleIds as $itemSaleId){
                    Item::where('id',$itemSaleId)->where('organization_id',$organizationId)->update([
                        'sales_account_id'=>$newAccountId
                    ]);
                }
            }
        }

        $POItemDetailAccounts =  PurchaseOrderItemDetail::where('organization_id', $organizationId)
            ->where('account_id', $accountId)->get();
        if(count($POItemDetailAccounts) > 0){
            foreach ($POItemDetailAccounts as $POItemDetailAccount ){
                $POItemDetailIds[] = $POItemDetailAccount->id;
                foreach ($POItemDetailIds as $POItemDetailId){
                    PurchaseOrderItemDetail::where('id',$POItemDetailId)->where('organization_id',$organizationId)->update([
                        'account_id'=>$newAccountId
                    ]);
                }
            }
        }
        $billItemDetailAccounts = BillItemDetail::where('organization_id', $organizationId)
            ->where('account_id', $accountId)->get();
        if(count($billItemDetailAccounts) > 0){
            foreach ($billItemDetailAccounts as $billItemDetailAccount ){
                $billItemDetailIds[] = $billItemDetailAccount->id;
                foreach ($billItemDetailIds as $billItemDetailId){
                    BillItemDetail::where('id',$billItemDetailId)->where('organization_id',$organizationId)->update([
                        'account_id'=>$newAccountId
                    ]);
                }
            }
        }
        $ItemAdjustmentAccounts = ItemAdjustment::where('organization_id', $organizationId)
            ->where('account_id', $accountId)->get();
        if(count($ItemAdjustmentAccounts) > 0){
            foreach ($ItemAdjustmentAccounts as $ItemAdjustmentAccount ){
                $itemAdjustmentIds[] = $ItemAdjustmentAccount->id;
                foreach ($itemAdjustmentIds as $itemAdjustmentId){
                    ItemAdjustment::where('id',$itemAdjustmentId)->where('organization_id',$organizationId)->update([
                        'account_id'=>$newAccountId
                    ]);
                }
            }
        }
        return ['message'=>'oldAccount a0re updated successfully','status'=>200];
    }

    public function MapOldAccounts($org, $cron = false)
    {
        // get admin suggest mapped accounts here
        $old_accounts = OldAccountsMappingPivot::all();
        // update existing records
        $this->mapAccounts($org, $old_accounts, $cron);
        // create all admin accounts here
        $this->assignAccountsToOrganization($org, $cron);
        // update account parent id
        $this->checkParentAccount($org, $cron = false);
        if ($cron){
            echo "------------------------------------------------------------------------------\r\n\r\n";
        }
    }

    public function mapAccounts($org, $old_accounts, $cron){
        foreach ($old_accounts as $old) {
            $oldAccountNameLowercase = strtolower($old->old_account_title);
            $oldAccountNotGeneral = strtolower(Str::after($oldAccountNameLowercase, ' '));
            $account_array = array($oldAccountNameLowercase, $oldAccountNotGeneral);
            $orgAccount = Account::whereIn('title', $account_array)->where(['organization_id' => $org->id, 'account_category_id' => null,
                'account_type_id' => null, 'account_subtype_id' => null])->first();
            if($orgAccount){
                if ($cron) {
                    echo "record found against " . $orgAccount->title . ' --> ' . $old->old_account_title . "\r\n";
                }
                $adminAccount = AdminAccount::where('id', $old->admin_account_id)->first();
                if($adminAccount){
                    if ($cron){
                        echo "Admin Account Title = " . $adminAccount->account_title . ' ----> '.$adminAccount->id ."\r\n";
                    }
                    // if organization is books, then update otherwise entries will be saved in pivot
                    $updateGeneralAccount = [
                        'title' => $adminAccount->account_title,
                        'opening_balance' => isset($adminAccount->opening_balance) ? $adminAccount->opening_balance : 0,
                        'current_balance' => isset($adminAccount->current_balance) ? $adminAccount->current_balance : 0,
                        'currency' => $org->base_currency_id,
                        'is_active' => $adminAccount->is_active,
                        'admin_account_id' => $adminAccount->id,
                        'account_category_id' => isset($adminAccount->account_category_id) ? $adminAccount->account_category_id : null,
                        'account_type_id' => isset($adminAccount->account_type_id) ? $adminAccount->account_type_id : null,
                        'account_subtype_id' => isset($adminAccount->account_subtype_id) ? $adminAccount->account_subtype_id : null,
                        'account_no' => isset($adminAccount->account_no) ? $adminAccount->account_no : null,
                        'description' => isset($adminAccount->description) ? $adminAccount->description : null,
                        'bank_account_no' => isset($adminAccount->bank_account_no) ? $adminAccount->bank_account_no : null,
                        'is_sub_account' => $adminAccount->is_sub_account,
                        //'parent_account_id' => $parendAccountIdForAccounts,
                        'tax_id' => null, // add organization_taxes if there any or it will be nullable
                        'original_cost' => isset($adminAccount->original_cost) ? $adminAccount->original_cost : 0,
                        'original_cost_date' => date('Y-m-d H:i:s'),
                        'account_opening_date' => date('Y-m-d H:i:s'),
                        'is_default' => isset($adminAccount->is_default) ? $adminAccount->is_default : 0,
                        'can_rename' => isset($adminAccount->can_rename) ? $adminAccount->can_rename : 0,
                        'can_change_type_subtype' => isset($adminAccount->can_change_type_subtype) ? $adminAccount->can_change_type_subtype : 0,
                        'can_create_another_account' => isset($adminAccount->can_create_another_account) ? $adminAccount->can_create_another_account : 0,
                        'can_be_deactivated' =>  isset($adminAccount->can_be_deactivated) ? $adminAccount->can_be_deactivated : 0,
                        'is_depreciation_asset' => isset($adminAccount->is_depreciation_asset) ? $adminAccount->is_depreciation_asset : 0,
                        'depreciation_amount' => isset($adminAccount->depreciation_amount) ? $adminAccount->depreciation_amount : 0,
                        'depreciation_date' => date('Y-m-d H:i:s'),
                        'balance' =>  isset($adminAccount->balance) ? $adminAccount->balance : 0,
                        'balance_date' =>  date('Y-m-d H:i:s'),
                        'account_date' => date('Y-m-d H:i:s'),
                        'account_level' => $adminAccount->account_level,
                        'organization_id' => $org->id,
                        'created_by' => $org->owner_id,
                        'deletable' => (isset($adminAccount->is_default) && $adminAccount->is_default == 1) ? 0 : 1,
                        'platform_type' => config('app.platform_type'),
                    ];
                    $orgAccount->update($updateGeneralAccount);
                    if ($cron){
                        echo "Update Record" . "\r\n";
                    }
                }else{
                    if ($cron){
                        echo "Record not found" . "\r\n";
                    }
                }
            }else{
                if ($cron){
                    echo "no record found against ". $oldAccountNameLowercase . ' or ' . $oldAccountNotGeneral . "\r\n";
                }
            }
        }
    }

    public function assignAccountsToOrganization($org, $cron){
        // get all business structure and organization type base accounts
        $accountIds = IndustryBusinessStructurePivot::where('organization_type_id', $org->organization_type_id);
        if($org->llc_type){
            $accountIds = $accountIds->where('business_type_id', $org->llc_type);
        }
        if ($cron) {
            echo "$org->organization_type_id ---> $org->llc_type \r\n";
        }
        $accountIds = $accountIds->pluck('account_id')->toArray();
        // get all common accounts
        $adminAccounts = AdminAccount::whereIn('id', $accountIds)->get()->toArray();
        $commonAccounts = AdminAccount::where('common_account', 1)->get()->toArray();
        $allAccounts = array_merge($commonAccounts,$adminAccounts);
        // carbon copy from admin_accounts to accounts table with organization_id
        foreach ($allAccounts as $adminAccount){
            $accountFind = Account::where(['organization_id' => $org->id, 'account_category_id' => $adminAccount['account_category_id'],
                'account_type_id' => $adminAccount['account_type_id'], 'account_subtype_id' => $adminAccount['account_subtype_id'],
                'admin_account_id' => $adminAccount['id']])->first();
            if($accountFind){
                if ($cron) {
                    echo $adminAccount['id'] . ' -> ' . $adminAccount['account_title'] . ' ----> ' . $accountFind['id'] . ' -> ' . $accountFind['title'] . ' found' . "\r\n";
                }
                $accountFind->update([
                    'title' => $adminAccount['account_title'],
                    'admin_account_id' => $adminAccount['id'],
                    'platform_type' => config('app.platform_type'),
                ]);
                $this->checkAccountMapping($accountFind, $org->id, $adminAccount,$org->owner_id, $cron);
            }else{
                if ($cron) {
                    echo $adminAccount['id'] . ' --> ' . $adminAccount['account_title'] . ' not found.';
                }
                $account = [
                    'title' => $adminAccount['account_title'],
                    'opening_balance' => isset($adminAccount['opening_balance']) ? $adminAccount['opening_balance'] : 0,
                    'current_balance' => isset($adminAccount['current_balance']) ? $adminAccount['current_balance'] : 0,
                    'currency' => $org->base_currency_id,
                    'is_active' => $adminAccount['is_active'],
                    'admin_account_id' => $adminAccount['id'],
                    'account_category_id' => isset($adminAccount['account_category_id']) ? $adminAccount['account_category_id'] : null,
                    'account_type_id' => isset($adminAccount['account_type_id']) ? $adminAccount['account_type_id'] : null,
                    'account_subtype_id' => isset($adminAccount['account_subtype_id']) ? $adminAccount['account_subtype_id'] : null,
                    'account_no' => isset($adminAccount['account_no']) ? $adminAccount['account_no'] : null,
                    'description' => isset($adminAccount['description']) ? $adminAccount['description'] : null,
                    'bank_account_no' => isset($adminAccount['bank_account_no']) ? $adminAccount['bank_account_no'] : null,
                    'is_sub_account' => $adminAccount['is_sub_account'],
                    'parent_account_id' => null,
                    'tax_id' => null, // add organization_taxes if there any or it will be nullable
                    'original_cost' => isset($adminAccount['original_cost']) ? $adminAccount['original_cost'] : 0,
                    'original_cost_date' => date('Y-m-d H:i:s'),
                    'account_opening_date' => date('Y-m-d H:i:s'),
                    'is_default' => isset($adminAccount['is_default']) ? $adminAccount['is_default'] : 0,
                    'can_rename' => isset($adminAccount['can_rename']) ? $adminAccount['can_rename'] : 0,
                    'can_change_type_subtype' => isset($adminAccount['can_change_type_subtype']) ? $adminAccount['can_change_type_subtype'] : 0,
                    'can_create_another_account' => isset($adminAccount['can_create_another_account']) ? $adminAccount['can_create_another_account'] : 0,
                    'can_be_deactivated' =>  isset($adminAccount['can_be_deactivated']) ? $adminAccount['can_be_deactivated'] : 0,
                    'is_depreciation_asset' => isset($adminAccount['is_depreciation_asset']) ? $adminAccount['is_depreciation_asset'] : 0,
                    'depreciation_amount' => isset($adminAccount['depreciation_amount']) ? $adminAccount['depreciation_amount'] : 0,
                    'depreciation_date' => date('Y-m-d H:i:s'),
                    'balance' =>  isset($adminAccount['balance']) ? $adminAccount['balance'] : 0,
                    'balance_date' =>  date('Y-m-d H:i:s'),
                    'account_date' => date('Y-m-d H:i:s'),
                    'account_level' => $adminAccount['account_level'],
                    'organization_id' => $org->id,
                    'created_by' => $org->owner_id,
                    'deletable' => (isset($adminAccount['is_default']) && $adminAccount['is_default'] == 1) ? 0 : 1,
                    'platform_type' => config('app.platform_type'),
                    'account_group_id' => 0,
                ];
                $imsAccount = Account::create($account);
                $this->checkAccountMapping($imsAccount, $org->id, $adminAccount, $org->owner_id, $cron);
                if ($cron) {
                    echo " --> account created \r\n";
                }
            }
        }
    }

    public function checkParentAccount($org, $cron){
        if ($cron) {
            echo "found parent accounts here \r\n";
        }
        $childAccounts = Account::where(['organization_id' => $org->id])->where('account_level' , '!=', 1)->whereNull('parent_account_id')->get();
        if(count($childAccounts) > 0){
            foreach ($childAccounts as $account){
                echo $account->id. ' -> '. $account->title;
                // find admin account here
                $adminAccount = AdminAccount::where(['id' => $account->admin_account_id])->first();
                if($adminAccount) {
                    // find parent account of an account in organization
                    $childParentAccount = Account::where(['organization_id' => $org->id, 'admin_account_id' => $adminAccount->parent_account_id])->first();
                    // update parent account
                    if ($childParentAccount) {
                        $account->update(['parent_account_id' => $childParentAccount->id]);
                        if ($cron) {
                            echo " parent updated \r\n";
                        }
                    }
                }
            }
        }else{
            if ($cron) {
                echo "no child account find \r\n";
            }
        }
    }

    public function checkAccountMapping($imsAccount, $orgId, $adminAccount, $ownerId, $cron){
        // check adminAccount->id in admin_accounts_mapping_pivot,
        $pivotEntryFinds = AdminAccountsMappingPivot::where(['category_id' => $adminAccount['account_category_id'], 'type_id' => $adminAccount['account_type_id'],
            'subtype_id' => $adminAccount['account_subtype_id'], 'admin_account_id' => $adminAccount['id']])->get();
        // if exist then add this in organization_accounts_mapping_pivot also
        if(count($pivotEntryFinds) > 0){
            if ($cron) {
                echo " \r\n  pivot entry found against admin account " . $adminAccount['account_title'] . "\r\n";
            }
            foreach ($pivotEntryFinds as $pivotEntryFind){
                // find $imsAccount->id in organization_accounts_mapping_pivot
                $orgPivotEntry = OrganizationAccountsMappingPivot::where(['category_id' => $adminAccount['account_category_id'],
                    'type_id' => $adminAccount['account_type_id'], 'subtype_id' => $adminAccount['account_subtype_id'],
                    'admin_account_id' => $adminAccount['id'], 'account_id' => $imsAccount->id,
                    'mapping_account_id' => $pivotEntryFind->mapping_account_id])->first();
                if(!$orgPivotEntry){
                    OrganizationAccountsMappingPivot::create([
                        'category_id' => $adminAccount['account_category_id'],
                        'type_id' => $adminAccount['account_type_id'] ,
                        'subtype_id' => $adminAccount['account_subtype_id'],
                        'admin_account_id' => $adminAccount['id'],
                        'mapping_account_id' => $pivotEntryFind->mapping_account_id,
                        'account_id' => $imsAccount->id,
                        'organization_id' => $orgId,
                        'created_by' => $ownerId
                    ]);
                    if ($cron) {
                        echo " \r\n  pivot entry against org account " . $imsAccount->title . " created. \r\n";
                    }
                }else{
                    if ($cron) {
                        echo " \r\n  pivot entry found against org account " . $imsAccount->title . " \r\n";
                    }
                }
            }
        }
    }
}
