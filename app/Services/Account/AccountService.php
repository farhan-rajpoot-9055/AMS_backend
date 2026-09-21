<?php

namespace App\Services\Account;

use App\Http\Controllers\Account\AccountController;
use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountGroup;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Currency\Currency;
use App\Models\Organization\Organization;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\Journal;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Services\CurrencyService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Services\TableSetting\TableSettingService;
use App\Traits\AccountsTreeTrait;
use App\Traits\BalanceAndBalanceDateHideShowTrait;
use App\Traits\JournalTrait\AccountJournalTrait;
use App\Traits\AccountCurrentBalanceTrait;
use Illuminate\Support\Facades\DB;

use App\Models\Tax;
use App\Models\DeliveryMethod;

class AccountService
{
    use BalanceAndBalanceDateHideShowTrait;
    use AccountJournalTrait;
    use AccountCurrentBalanceTrait;
    use AccountsTreeTrait;
    /**
     * @var AccountGroupService
     */
    private $accountGroupService;

    /**
     * AccountService constructor.
     */
    public function __construct(){
        $this->accountGroupService = new AccountGroupService;
    }

    /**
     * Accounts list
     * @param null $view
     * @param null $page
     * @param  $sortBy
     * @param  $orderBy
     * @param  $isApplied
     * @param  $account_category_id
     * @param  $account_type_id
     * @param  $account_subtype_id
     * @param  $added_by
     * @param integer $resolution
     *
     * @return array
     */
    public function list($page = null, $view = null, $sortBy, $orderBy,$search,$account_category_id,$account_type_id,$account_subtype_id,$added_by, $resolution,$isApplied){
        $data = [];
        //$organization = Organization::with('baseCurrency')->where('id',request()->get('_current_user')->current_organization_id)->first();
        $result = Account::with(['account_currency', 'account_category','account_type', 'account_sub_type', 'account_tax'])
            ->where(['organization_id' => request()->get('_current_user')->current_organization_id]);
        $tableSetting = with(new TableSettingService())->list('accounts',$resolution);
        $filterPreference = with(new FilterPreferenceService())->list('accounts');
        $userFilterPreference = $filterPreference->preferences;
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference('accounts');
            $account_category_id = $userFilterPref['account_category_id'];
            $account_type_id = $userFilterPref['account_type_id'];
            $account_subtype_id = $userFilterPref['account_subtype_id'];
            $added_by = $userFilterPref['added_by'];
        }
        //$currency = $organization->baseCurrency;
        if($account_category_id){
            $result = $result->where('account_category_id' , $account_category_id);
        }
        if($account_type_id){
            $result = $result->where('account_type_id' , $account_type_id);
            if($account_category_id){
                $accountTypes = AccountType::where('account_category_id',$account_category_id)->get()->toArray();
                foreach ($userFilterPreference as $key=>$preference) {
                    if ($preference['slug'] === 'account_type_id') {
                        if (count($accountTypes) > 0) {
                            $userFilterPreference[$key]['options'] = $accountTypes;
                        } else {
                            $userFilterPreference[$key]['options'] = [];
                        }
                        $filterPreference->preferences = $userFilterPreference;
                    }
                }
            }
        }
        if($account_subtype_id){
            $result = $result->where('account_subtype_id' , $account_subtype_id);
            if($account_type_id){
                $accountSubTypes = AccountSubType::where('account_type_id',$account_type_id)->get()->toArray();
                foreach ($userFilterPreference as $key=>$preference) {
                    if ($preference['slug'] === 'account_subtype_id') {
                        if (count($accountSubTypes) > 0) {
                            $userFilterPreference[$key]['options'] = $accountSubTypes;
                        } else {
                            $userFilterPreference[$key]['options'] = [];
                        }
                        $filterPreference->preferences = $userFilterPreference;
                    }
                }
            }
        }
        if($added_by){
            if($added_by == 'system'){
                $result = $result->where('added_by','system');
            }elseif($added_by == 'user'){
                $result = $result->where('added_by','user');
            }
        }
        if ($search) {
            $result->where(function ($query) use ($search) {
                $searchStart = $search . '%';
                $searchContains = '%' . $search . '%';
                $query->where('title', 'like', $searchStart)
                    ->orWhere('title', 'like', $searchContains)
                    ->orWhereHas('account_category', function ($q) use ($searchStart, $searchContains) {
                        $q->where('name', 'like', $searchStart)
                            ->orWhere('name', 'like', $searchContains);
                    })
                    ->orWhereHas('account_type', function ($q) use ($searchStart, $searchContains) {
                        $q->where('name', 'like', $searchStart)
                            ->orWhere('name', 'like', $searchContains);
                    })
                    ->orWhereHas('account_sub_type', function ($q) use ($searchStart, $searchContains) {
                        $q->where('name', 'like', $searchStart)
                            ->orWhere('name', 'like', $searchContains);
                    });
            });
        }
        if ($view){
            if($sortBy == 'account_category_name' || $sortBy == 'parent_account_name'
                || $sortBy == 'account_subtype_name'|| $sortBy == 'account_type_name'|| $sortBy == 'tax_name'|| $sortBy == 'account_current_balance'){
                $result = $result->get()->toArray();
                $keys = array_column($result, $sortBy);
                ($orderBy == 'desc') ?
                    array_multisort($keys, SORT_DESC, $result) :
                    array_multisort($keys, SORT_ASC, $result);
                $data = GetCustomPagination($result, $page, $view);
                $this->getAccountsWithSameNumber($data,request()->get('_current_user')->current_organization_id,"array");
            }else{
                $data = $result->orderBy($sortBy, $orderBy)->paginate($view);
                $this->getAccountsWithSameNumber($data,request()->get('_current_user')->current_organization_id,null);
            }
            return [
                "accounts" => $data,
                //"base_currency" => $currency,
                'table_setting' => $tableSetting,
                'filter_preference' => $filterPreference,
                'show_old_account_mapping_button' => $this->ShowOldAccountMappingButton(request()->get('_current_user')->current_organization_id)
            ];
        }

        $data = $result->orderBy($sortBy, $orderBy)->get()->toArray();
        return [
            "accounts" => $data,
            //"base_currency" => $currency,
            'table_setting' => $tableSetting,
            'filter_preference' => $filterPreference,
            'show_old_account_mapping_button' => $this->ShowOldAccountMappingButton(request()->get('_current_user')->current_organization_id)
        ];
    }

    public function systemSettings(){
        $data = array("taxes" => 0, "deliveryMethods" => 0);
        $resultTaxes = Tax::where('organization_id', request()->get('_current_user')->current_organization_id)->get();
        if(count($resultTaxes) > 0){
            $data["taxes"] = count($resultTaxes);
        }
        $resultDelivery = DeliveryMethod::where('organization_id', request()->get('_current_user')->current_organization_id)->get();
        if(count($resultDelivery) > 0){
            $data["deliveryMethods"] = count($resultDelivery);
        }
        return $data;
    }

    /**
     * Fetches account categories list needed for account create
     *
     * @return mixed
     */
    public function getCreateData($type){
        $orgId = request()->get('_current_user')->current_organization_id;
        //$organization = Organization::where('id',$orgId)->first();
        $currency = with(new CurrencyService())->getOrganizationBaseCurrency();
        $accountCategories = AccountCategory::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->where('is_active',1)
            ->whereHas('account_types', function($query) {
                $query->whereHas('account_sub_types');
            });
        $accountTypes = AccountType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->with('basic_type')->where('is_active',1)
            ->whereHas('account_sub_types');
        $accountSubTypes = AccountSubType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->with('basic_sub_type')
            ->where(['is_active' => 1,'reserved' => 0]);
        $parentAccount =[];
        if(isset($type) && $type != null){
            switch($type){
                case 'income':
                    $incomeCategories = (clone $accountCategories)->where('name','Income')->first();
                    $selected_category_id = $incomeCategories->id;
                    $accountTypes = $accountTypes->where('account_category_id' ,$selected_category_id)->where('name', 'Income')->get();
                    $accountSubTypes = $accountSubTypes->where('account_type_id', $accountTypes[0]->id)->where('name','Sales of Product Income')->get();
                    break;
                case 'expense' :
                    $expenseCategories = (clone $accountCategories)->where('name','Expenses')->first();
                    $selected_category_id = $expenseCategories->id;
                    $accountTypes = $accountTypes->where('account_category_id' ,$selected_category_id)->where('name', 'Cost of Goods Sold')->get();
                    $accountSubTypes = $accountSubTypes->where('account_type_id', $accountTypes[0]->id)->where('name','Supplies & Materials - COGS')->get();
                    break;
                case 'inventory' :
                    $inventoryCategories = (clone $accountCategories)->where('name','Assets')->first();
                    $selected_category_id = $inventoryCategories->id;
                    $accountTypes = $accountTypes->where('account_category_id' ,$selected_category_id)->where('name', 'Other Current Assets')->get();
                    $accountSubTypes = $accountSubTypes->where('account_type_id', $accountTypes[0]->id)->where('name','Inventory')->get();
                    break;
            }
            $accountCategories = $accountCategories->get();;
            $parent_account = $this->getParentAccounts(null,$accountCategories[0]->id,$accountTypes[0]->id,$accountSubTypes[0]->id);
            $parentAccount = $parent_account['parent_accounts'];
        }else{
            $accountCategories = $accountCategories->get();
            $selected_category_id = $accountCategories[0]->id;
            $accountTypes = $accountTypes->where('account_category_id', $accountCategories[0]->id)->get();
            $accountSubTypes = $accountSubTypes->where('account_type_id', $accountTypes[0]->id)->get();
        }

        $taxes = Tax::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->where(['organization_id'=>$orgId])->get();
        return [
            //'account_no' => Account::getNextAccountNo(request()->get('_current_organization')->id),
            'account_no' => null,
            'account_categories' => $accountCategories,
            'account_types' => $accountTypes,
            'account_subtypes' => $accountSubTypes,
            'taxes' => $taxes,
            'currency' => $currency,
            'parent_account' => $parentAccount,
            'selected_category_id' => $selected_category_id
        ];
    }

    /**
     * Fetches account types list needed for account create
     *
     * @param int $categoryId
     * @return mixed
     */
    public function getAccountTypes($categoryId){
        $accountTypes = AccountType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))->whereHas('account_sub_types')
            ->with('basic_type')->where(['account_category_id' => $categoryId, 'is_active' => 1])->get();
        $accountSubTypes = AccountSubType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))
            ->with('basic_sub_type')->where(['account_type_id' => $accountTypes[0]->id, 'is_active' => 1, 'reserved' => 0])->get();
        if(count($accountTypes) > 0){
            return ['message' => 'types found', 'account_types' => $accountTypes, 'account_subtypes' => $accountSubTypes ];
        }else{
            return ['message' => 'types not found against this category.', 'account_types' => null,'account_subtypes' => null];
        }
    }

    /**
     * Fetches account sub types list needed for account create
     *
     * @param int $typeId
     * @return mixed
     */
    public function getAccountSubTypes($typeId){
        $accountSubTypes = AccountSubType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))
            ->with('basic_sub_type')->where(['account_type_id' => $typeId, 'is_active' => 1, 'reserved' => 0])->get();
        if(count($accountSubTypes) > 0){
            return ['message' => 'subtypes found', 'account_subtypes' => $accountSubTypes];
        }else{
            return ['message' => 'subtypes not found against this type.', 'account_subtypes' => null];
        }
    }

    /**
     * Fetches account sub types list needed for account create
     *
     * @param int $account_id
     * @param int $cat_id
     * @param int $type_id
     * @param int $subType_id
     * @param $type
     * @return mixed
     */
    public function getParentAccounts($account_id,$cat_id, $type_id, $subType_id,$type=null){
        $pAccount = [];
        $orgId = request()->get('_current_user')->current_organization_id;
        $parentAccounts = Account::select('*',DB::raw('(title) AS label'),DB::raw('(id) AS value'))
            ->where(['account_category_id' => $cat_id, 'account_type_id' => $type_id,
                'account_subtype_id' => $subType_id, 'is_active' => 1, 'organization_id' => $orgId])->where('account_level', '!=' , 5);
        if($account_id){
            if($type == 'edit'){
                $accountParent =Account::with(['account_category','account_type','account_sub_type'])
                    ->where(['id' => $account_id, 'organization_id' => request()->get('_current_user')->current_organization_id])
                    ->first();
                $accountParentId =  $accountParent->parent_account_id;
                if($accountParentId){
                    $inactiveParentOfSpecificAccount = Account::select('*',DB::raw('(title) AS label'),DB::raw('(id) AS value'))
                        ->where(['is_active'=>0,'id'=>$accountParentId])->first();
                    if($inactiveParentOfSpecificAccount){
                        $pAccount[]=$inactiveParentOfSpecificAccount->toArray();
                    }
                }
            }
            $parentAccounts = $parentAccounts->whereNotIn('id',[$account_id]);
        }
        $parentAccounts = $parentAccounts->get();
        if(count($pAccount) > 0){
            $parentAccounts =  array_merge($pAccount, $parentAccounts->toArray());
        }
        return ['message' => 'parent accounts found', 'parent_accounts' => $parentAccounts];
    }

    /**
     * Creates a new inventory account
     * API: POST/ accounts
     *
     * @param array $data
     * @return mixed
     */
    public function store($data){
        $accountLevel = 1;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $userId = request()->get('_current_user')->id;
        if($data['account_no'] != null || $data['account_no'] != '' ){
            if(Account::doesAccountNumberExist($data['account_no'], $organizationId)) {
                abort(422, "An account with the same number already exists.");
            }
        }
        $accountCategory = AccountCategory::where('id',$data['account_category_id'])->first();
        if($accountCategory) {
            if ($accountCategory->balance_sheet == 0) {
                $data['balance'] = null;
            }
        }
        $fieldsValidation = $this->balanceAndBalanceDateFiledHideShow($data);
        if(isset($fieldsValidation) && $fieldsValidation['status'] == false){
            abort($fieldsValidation['code'],$fieldsValidation['message']);
        }
        if(isset($data['parent_account_id']) && $data['parent_account_id'] != null){
            $parentAccount = Account::where('id', $data['parent_account_id'])->first();
            if($parentAccount){
                if($parentAccount->account_category_id == $data['account_category_id']
                    && $parentAccount->account_type_id == $data['account_type_id']
                    && $parentAccount->account_subtype_id == $data['account_subtype_id'] ){
                    $accountLevel = $parentAccount->account_level + 1;
                    if($accountLevel > config('constants.LIMIT_ACCOUNT_LEVEL')){
                        abort(422,'Account cannot be Created after level '.config('constants.LIMIT_ACCOUNT_LEVEL').'.');
                    }
                }else{
                    abort(422,'The chosen parent account does not match the selected category, type, or subtype.');
                }

            }
        }
        DB::beginTransaction();
        $account = Account::create([
            'title' => isset($data['title'])?$data['title'] : "",
            'opening_balance' => isset($data['opening_balance']) ? $data['opening_balance'] : 0,
            'current_balance' => isset($data['current_balance']) ? $data['current_balance'] : 0,
            'currency' => isset($data['currency']) ? $data['currency'] : null,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'account_category_id' => isset($data['account_category_id']) ? $data['account_category_id'] : null,
            'account_type_id' => isset($data['account_type_id']) ? $data['account_type_id'] : null,
            'account_subtype_id' => isset($data['account_subtype_id']) ? $data['account_subtype_id'] : null,
            'account_no' => isset($data['account_no']) ? $data['account_no'] : '',
            'description' => isset($data['description']) ? $data['description'] : '',
            'bank_account_no' => isset($data['bank_account_no']) ? $data['bank_account_no'] : '',
            'is_sub_account' => isset($data['is_sub_account']) ? $data['is_sub_account'] : false,
            'parent_account_id' => isset($data['parent_account_id']) ? $data['parent_account_id'] : null,
            'tax_id' => isset($data['tax_id']) ? $data['tax_id'] : null,
            'original_cost' =>isset($data['original_cost']) ?  $data['original_cost'] : 0,
            'account_opening_date' => isset($data['account_opening_date']) ? $data['account_opening_date'] : null,
            'is_default' => isset($data['is_default']) ? $data['is_default'] : false,
            'can_rename' => isset($data['can_rename']) ? $data['can_rename'] : true,
            'can_change_type_subtype' => isset($data['can_change_type_subtype']) ? $data['can_change_type_subtype'] : false,
            'can_create_another_account' => isset($data['can_create_another_account']) ? $data['can_create_another_account'] : false,
            'can_be_deactivated' =>  isset($data['can_be_deactivated']) ? $data['can_be_deactivated'] : false,
            'is_depreciation_asset' => isset($data['is_depreciation_asset']) ? $data['is_depreciation_asset'] : false,
            'depreciation_amount' => isset($data['depreciation_amount']) ? $data['depreciation_amount'] : '',
            'depreciation_date' => isset($data['depreciation_date']) ? $data['depreciation_date'] : null,
            'balance' =>  isset($data['balance']) ? $data['balance'] : 0,
            'balance_date' =>  isset($data['balance_date']) ? $data['balance_date'] : null,
            'account_date' => isset($data['account_date']) ? $data['account_date'] : null,
            'account_level' => $accountLevel,
            'organization_id' => $organizationId,
            'created_by' => $userId,
            'added_by' => 'user',
            'platform_type' => config('app.platform_type'),
        ]);
        if(isset($data['balance']) || isset($data['original_cost'])){
            if(isset($data['balance'])){
                $balance = $data['balance'];
            }else{
                $balance = $data['original_cost'];
            }
            $this->handleJournalEntry(request()->_current_user->current_organization_id, formatNumber($balance, 'price'),'store',$account,$account->id);
        }
        DB::commit();
        return $account;
    }

    /**
     * Creates a new inventory account for Books Only
     * API: POST/ accounts
     *
     * @param array $data
     * @return mixed
     */
    public function storeAccounts($data){
//        $organizationId = request()->get('_current_user')->current_organization_id;
        $organizationId = $data['organization_id'];
        if(Account::doesAccountNameExist($data['account_group_id'], $data['account_title'], $organizationId)) {
            abort('400', "Account name already exists for the selected account group.");
        }
        return Account::create([
            'title' => $data['account_title'],
            'opening_balance' => $data['opening_balance'],
            'current_balance' => $data['current_balance'],
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            // 'is_active' => 1,
            'account_group_id' => $data['account_group_id'],
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId
        ]);
    }

    /**
     * Returns data required for inventory account edit
     *
     * @param integer $id
     * @return array
     */
    public function getEditData($id){
        $data = [];
        $orgId = request()->get('_current_user')->current_organization_id;
        $organization = Organization::where('id',$orgId)->first();
        $data['account'] = Account::with(['account_category','account_type','account_sub_type'])
            ->where(['id' => $id, 'organization_id' => request()->get('_current_user')->current_organization_id])
            ->first();
        /*if( $data['account']->is_default == 1){
            abort(404, 'Default account cannot be edited');
        }*/
        if(!$data['account']){
            abort(404,'Account not found');
        }
        $sub_account = Account::where('parent_account_id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        $subAccount = ($sub_account) ? true : false;

        $accountCategories = AccountCategory::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))
            ->where('is_active',1)->get();
        $accountTypes = AccountType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))
            ->with('basic_type')->where(['account_category_id' => $data['account']->account_category_id,'is_active' => 1])->get();
        $accountSubTypes = AccountSubType::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))
            ->with('basic_sub_type')->where(['account_type_id' =>  $data['account']->account_type_id,'is_active' => 1,'reserved' => 0])->get();
        $data['currency'] = with(new CurrencyService())->getOrganizationBaseCurrency();
        $data['account_categories'] =$accountCategories;
        $data['account_types'] = $accountTypes;
        $data['account_subtypes'] = $accountSubTypes;
        $data['taxes'] = Tax::select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'))
            ->where(['organization_id'=>$orgId])->get();
        $data['parent_accounts'] = $this->getParentAccounts($id,$data['account']->account_category_id,
            $data['account']->account_type_id, $data['account']->account_subtype_id,'edit')['parent_accounts'];
        $data['have_sub_accounts'] = $subAccount;
        return $data;
    }

    /**
     * Account update
     *
     * @param $data
     * @param integer $id
     */
    public function update($data, $id){
        /*$journalEntries = JournalEntries::where('account_id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if($journalEntries){
            abort(404,'Account cannot be Update');
        }else {*/
        $organizationId = request()->get('_current_user')->current_organization_id;
        $userId = request()->get('_current_user')->id;
        $accountLevel = 1;
        $parentAccountId = null;
        $account = Account::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$account) {
            abort(404, "There are no account registered by this id.");
        }
        if ($account->title != $data['title']) {
            if($account->can_rename == 1){
                if (Account::doesAccountNameExist($data['title'], $organizationId)) {
                    abort('400', "Account name already exists.");
                }
            }else{
                abort('400', "Account name cannot rename.");
            }
        }
        if($data['account_no'] != null || $data['account_no'] != '' ){
            $accountNo = Account::where('account_no', $data['account_no'])
                ->where('organization_id', $organizationId)
                ->wherenotIn('id',[$id])
                ->where('is_active',1)
                ->exists();
            if($accountNo) {
                abort(422, "An account with the same number already exists.");
            }
        }
        $journalEntry = JournalEntries::where('account_id',$id) ->where('display_entry', true)->first();
        if($journalEntry){
            if($account->account_category_id !== $data['account_category_id']){
                abort(422, 'You cannot change the category of an account which has associated journal entries as a result of transactions recorded by you');
            }
            if($account->account_type_id !== $data['account_type_id']){
                abort(422, 'You cannot change the type of an account which has associated journal entries as a result of transactions recorded by you');
            }
            if($account->account_subtype_id !== $data['account_subtype_id']){
                abort(422, 'You cannot change the subtype of an account which has associated journal entries as a result of transactions recorded by you');
            }
        }
        $this->balanceAndBalanceDateFiledHideShow($data);
        $subAccount = Account::where('parent_account_id', $id)
            ->where('organization_id', $organizationId)->exists();
        if (isset($subAccount) && $subAccount == true || isset($account->is_default) && $account->is_default == 1) {
            $accountCategoryId = $account->account_category_id;
            $accountTypeId = $account->account_type_id;
            $accountSubTypeId = $account->account_subtype_id;
        }else{
            $accountCategoryId = isset($data['account_category_id']) ? $data['account_category_id'] : $account->account_category_id;
            $accountTypeId = isset($data['account_type_id']) ? $data['account_type_id'] : $account->account_type_id;
            $accountSubTypeId = isset($data['account_subtype_id']) ? $data['account_subtype_id'] : $account->account_subtype_id;
        }
        //for account level limit
        if (isset($data['parent_account_id']) && $data['parent_account_id'] != null) {
            $parentAccount = Account::where('id', $data['parent_account_id'])->first();
            if ($parentAccount) {
                if($parentAccount->account_category_id == $data['account_category_id']
                    && $parentAccount->account_type_id == $data['account_type_id']
                    && $parentAccount->account_subtype_id == $data['account_subtype_id'] ) {
                    $accountLevel = $parentAccount->account_level + 1;
                    if ($accountLevel > config('constants.LIMIT_ACCOUNT_LEVEL')) {
                        abort(422, 'Account cannot be Created after level ' . config('constants.LIMIT_ACCOUNT_LEVEL') . '.');
                    }
                }else{
                    abort(422,'The chosen parent account does not match the selected category, type, or subtype.');
                }
            }
        }
        // for check if parent account is required or not
        if (isset($data['is_sub_account']) && $data['is_sub_account'] == false) {
            if (isset($data['parent_account_id']) && $data['parent_account_id'] != null) {
                $parentAccountId = null;
                $accountLevel = 1;
            }
        } else {
            if (isset($data['parent_account_id']) && $data['parent_account_id'] == null) {
                abort(422, 'Parent account cannot be null .');
            }
            $parentAccountId = $data['parent_account_id'];
        }
        if($account->can_rename){
            $title = isset($data['title']) ? $data['title'] : $account->title;
        } else{
            $title = $account->title;
        }
        if(isset($data['parent_account_id']) && $data['parent_account_id'] != null){
            $accountParentAccount = $account->parent_account_id;
            if(isset($subAccount) && $subAccount == true){
                if($data['parent_account_id'] !==$accountParentAccount){
                    abort(422,'Account having sub accounts cannot be updated');
                }
            }
        }
        DB::beginTransaction();
        $account->update([
            'title' => $title,
            'opening_balance' => isset($data['opening_balance']) ? $data['opening_balance'] : $account->opening_balance,
            'current_balance' => isset($data['current_balance']) ? $data['current_balance'] : $account->current_balance,
            'currency' => isset($data['currency']) ? $data['currency'] : $account->currency,
            'is_active' => isset($data['is_active']) ? $data['is_active'] : $account->is_active,
            'account_category_id' => $accountCategoryId,
            'account_type_id' => $accountTypeId,
            'account_subtype_id' => $accountSubTypeId,
            'account_no' => isset($data['account_no']) ? $data['account_no'] : '',
            'description' => isset($data['description']) ? $data['description'] : $account->description,
            'bank_account_no' => isset($data['bank_account_no']) ? $data['bank_account_no'] : $account->bank_account_no,
            'is_sub_account' => isset($data['is_sub_account']) ? $data['is_sub_account'] : $account->is_sub_account,
            'parent_account_id' => $parentAccountId,
            'tax_id' => isset($data['tax_id']) ? $data['tax_id'] : null,
            'original_cost' => isset($data['original_cost']) ? $data['original_cost'] : $account->original_cost,
            'account_opening_date' => isset($data['account_opening_date']) ? $data['account_opening_date'] : $account->account_opening_date,
            //'is_default' => isset($data['is_default']) ? $data['is_default'] : false,
            //'can_rename' => isset($data['can_rename']) ? $data['can_rename'] : false,
            'can_change_type_subtype' => isset($data['can_change_type_subtype']) ? $data['can_change_type_subtype'] : $account->can_change_type_subtype,
            'can_create_another_account' => isset($data['can_create_another_account']) ? $data['can_create_another_account'] : $account->can_create_another_account,
            'can_be_deactivated' => isset($data['can_be_deactivated']) ? $data['can_be_deactivated'] : $account->can_be_deactivated,
            'is_depreciation_asset' => isset($data['is_depreciation_asset']) ? $data['is_depreciation_asset'] : $account->is_depreciation_asset,
            'depreciation_amount' => isset($data['depreciation_amount']) ? $data['depreciation_amount'] : $account->depreciation_amount,
            'depreciation_date' => isset($data['depreciation_date']) ? $data['depreciation_date'] : $account->depreciation_date,
            'balance' => isset($data['balance']) ? $data['balance'] : $account->balance,
            'balance_date' => isset($data['balance_date']) ? $data['balance_date'] : $account->balance_date,
            'account_date' => isset($data['account_date']) ? $data['account_date'] : $account->account_date,
            'account_level' => $accountLevel,
            'organization_id' => $organizationId,
            //'created_by' => $userId,
            'platform_type' =>  checkOrganizationPlatformType($organizationId),
        ]);
        DB::commit();
        return;
        //}
    }

    /**
     * Deletes account
     *
     * @param integer $id
     * @param string $type
     * @return mixed
     */
    public function  destroy($id, $type=null){
        $account = Account::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if(!$account){
            if ($type == 'bulk') {
                return 'continue';
            } else {
                abort(422, 'Account not found.');
            }
        }
        if ($account->is_default == 1) {
            if ($type == 'bulk') {
                return 'continue';
            } else {
                abort(422, 'Account Cannot Deleted Because this is Default Account.');
            }
        }
        $this->checkAccountInvolvedInMapping($id, 'delete');
        $sub_accounts = Account::where('parent_account_id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->count();
        if ($sub_accounts > 0) {
            if ($type == 'bulk') {
                return 'continue';
            } else {
                abort(422, 'Account Cannot Deleted Because this account have Sub Account.');
            }
        }
        if($account->has_only_opening_balance !== false && $account->has_only_opening_balance !== null){

            $this->handleJournalEntry(request()->get('_current_user')->current_organization_id, null ,'delete',null,$id);
        }else{
            if($account->has_transaction == true){
                if ($type == 'bulk') {
                    return 'continue';
                } else {
                    abort(404, 'Account cannot be Deleted');
                }
            }
        }
        DB::beginTransaction();
        $account->delete();
        DB::commit();
        return ['status' => true];
    }

    /**
     * bulk delete Accounts
     *
     * @param $deletableIds
     * @return array
     */
    public function bulkDestroy($deletableIds)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($deletableIds as $accountId) {
            $accDestroy = $this->destroy($accountId,'bulk');
            if($accDestroy != 'continue'){
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(422, 'Cannot delete Accounts that are default accounts or having sub accounts.');
        }
        if (count($deletableIds) != $count) {
            return ["message" => "Successfully deleted your selected Account . Could not delete the rest."];
        }
        return ["message" => "Successfully deleted all of your selected accounts."];
    }

    /**
     * mark single Account as either active or inactive depending on status
     *
     * @param $accountId
     * @param $status
     * @return mixed
     *
     */
    public function markAsActiveOrInactive($accountId, $status)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $accountData = Account::where('id', $accountId)->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if(!$accountData){
            abort(404, 'Account not found!');
        }
        if($status == 'inactive'){
            DB::beginTransaction();
            $subAccounts = $this->findAccountTree($accountId,$organizationId);
            foreach($subAccounts as $subAccount){
                $this->checkAccountInvolvedInMapping($subAccount['id'], $status);
                $trialBalance = $this->FindAccountCurrentBalance($subAccount['id'], $onlyAmount = true);
                $account = Account::where('id', $subAccount['id'])
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
                if($account->is_default == 1 && $status == 'inactive'){
                    $message = 'You cannot mark '. $status. ' default account.';
                    abort(422,$message);
                }
                if($account->is_active == 1) {
                    $account->update([
                        "is_active" => 0,
                    ]);
                    if($trialBalance !== 0.0 && $trialBalance !== null){
                        $this->handleJournalEntry($organizationId, $trialBalance, $status, $account, $subAccount['id']);
                    }
                }
            }
            DB::commit();
            return ['status'=>200,'message'=>'Account and its sub accounts mark as inactive successfully'];
        }
        if ($status == 'active') {
            DB::beginTransaction();
            // foreach ($accountIds as $singleAccountId) {
            // $trialBalance = $this->FindAccountCurrentBalance($accountId);
            $accountCurrentBalance = JournalDetails::where(['account_id' => $accountId,
                'account_type' => 'Adjustment (make inactive)',
                'display_entry' => true])->orderBy('id', 'DESC')->first();
            if(isset($accountCurrentBalance) && $accountCurrentBalance != null){
                $amount = $accountCurrentBalance->amount;
            }else{
                $amount = null;
            }
            $account = Account::where('id', $accountId)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if($account) {
                $existingAccount = Account::where('account_no', $account->account_no)
                    ->where('id','!=', $account->id)
                    ->where('account_no','!=', '')
                    ->where('organization_id', $account->organization_id)
                    ->where('is_active',1)
                    ->whereNotNull('account_no')
                    ->get();
                if(count($existingAccount) > 0){
                    abort(422, 'An inactive account with the same name and number already exists.');
                }
            }
            if ($account->is_active == 0) {
                $parentAccountId = $account->parent_account_id;
                if ($parentAccountId) {
                    $parentAccount = Account::where('id', $account->parent_account_id)
                        ->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->first();
                    if ($parentAccount && $parentAccount->is_active == 1) {
                        $account->update([
                            "is_active" => 1,
                        ]);
                    } else {
                        abort(422, 'Account Cannot be Activated because the parent account is inactive.');
                    }
                } else {
                    $account->update([
                        "is_active" => 1,
                    ]);
                }
            } else {
                return ['status' => 422, 'message' => 'Account Already activated.'];
            }
//                dd($amount);
            if($amount !== 0.0 && $amount !== null){
                $this->handleJournalEntry($organizationId, $amount, $status, $account, $accountId);
            }
            DB::commit();
            return ['status' => 200, 'message' => 'Account Activated Successfully'];
            // }
        }
    }

    public function getIncomeAccount(){
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $category = AccountCategory::where('name', 'Income')->first();
            $type = AccountType::where(['name' => 'Income', 'account_category_id' => $category->id])->first();
            $sub_type = AccountSubType::where(['name' => 'Sales of Product Income', 'account_type_id' => $type->id])->first();
            $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
                'account_subtype_id' => $sub_type->id, 'is_active' => 1,
                'organization_id' => request()->get('_current_user')->current_organization_id])->get();
        }
        else {
            $accountGroup = AccountGroup::where(['type' => 'sales', 'organization_id' => request()->get('_current_user')->current_organization_id])->pluck('id')->toArray();
            $accounts = Account::select([DB::raw('(title) AS label'), 'id', 'account_group_id', 'title'])
                ->where(['organization_id' => request()->get('_current_user')->current_organization_id])
                ->whereIn('account_group_id', $accountGroup)->orderBy('title', 'asc')->get();
        }
        return $accounts;
    }

    public function getExpenseAccount(){
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $category = AccountCategory::where('name', 'Expenses')->first();
            $type = AccountType::where(['name' => 'Cost of Goods Sold', 'account_category_id' => $category->id])->first();
            $sub_type = AccountSubType::where(['name' => 'Supplies & Materials - COGS', 'account_type_id' => $type->id])->first();
            $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
                'account_subtype_id' => $sub_type->id, 'is_active' => 1,
                'organization_id' => request()->get('_current_user')->current_organization_id])->get();
        }else{
            $accountGroup = AccountGroup::where(['type' => 'purchase',
                'organization_id' => request()->get('_current_user')->current_organization_id])->pluck('id')->toArray();
            $accounts = Account::select([DB::raw('(title) AS label'),'id', 'account_group_id', 'title'])
                ->where(['organization_id' => request()->get('_current_user')->current_organization_id])
                ->whereIn('account_group_id',$accountGroup)->orderBy('title', 'asc')->get();
        }
        return $accounts;
    }

    public function getExpenseAccountForBill(){
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $category = AccountCategory::where('name', 'Expenses')->first();
            $accounts = Account::where(['account_category_id' => $category->id, 'is_active' => 1,
                'organization_id' => request()->get('_current_user')->current_organization_id])->get();
        }else {
            $accountGroup = AccountGroup::where(['type' => 'purchase',
                'organization_id' => request()->get('_current_user')->current_organization_id])
                ->pluck('id')->toArray();
            $accounts = Account::select([DB::raw('(title) AS label'),'id', 'account_group_id', 'title'])
                ->where(['organization_id' => request()->get('_current_user')->current_organization_id])
                ->whereIn('account_group_id',$accountGroup)->orderBy('title', 'asc')->get();
        }
        return $accounts;
    }

    public function getInventoryAccount(){
        $category = AccountCategory::where('name', 'Assets')->first();
        $type = AccountType::where(['name' => 'Other Current Assets', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Inventory', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1,
            'organization_id' => request()->get('_current_user')->current_organization_id])->get();
        return $accounts;
    }

    public function getPurchaseModulesAccounts(){
        $expenseAccounts = $this->getExpenseAccount()->toArray();
        $invantoryAccounts = $this->getInventoryAccount()->toArray();
        return array_merge($expenseAccounts,$invantoryAccounts);
    }

    public function ShowOldAccountMappingButton($orgId){
        $organization = Organization::where('id',$orgId)->first();
        $platformType = $organization->platform_type;
        if (strpos($platformType, 'ims') !== false) {
            return true;
        }
        return false;
    }

    public function handleJournalEntry($organizationId, $openingBalance ,$action,$account,$accountId)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if($accountsModulePermission == true){
                if($action == 'store'){
                    $accountCategory = AccountCategory::where('id',$account->account_category_id)->first();
                    $journalTrait = $this->AccountStoreJournal($accountId, $organizationId,$openingBalance,$time_zone,$account,$accountCategory, $action);
                    if($journalTrait['status'] == false){
                        abort(422,$journalTrait['message']);
                    }
                }elseif($action == 'delete'){
                    $this->AccountDeleteJournal($accountId,'account',$organizationId, $action);
                }elseif($action == 'inactive'){
                    $accountCategory = AccountCategory::where('id',$account->account_category_id)->first();
                    $this->AccountStoreJournal($accountId, $organizationId,$openingBalance,$time_zone,$account,$accountCategory, $action);
                }elseif($action == 'active'){
                    $accountCategory = AccountCategory::where('id',$account->account_category_id)->first();
                    $this->AccountStoreJournal($accountId, $organizationId,$openingBalance,$time_zone,$account,$accountCategory, $action);
                }
            }
        }
    }

    public function checkAccountInvolvedInMapping($accountId, $action){
        $accountDetails = Account::where('id', $accountId)->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        $organizationAccountPivot = OrganizationAccountsMappingPivot::where('account_id', $accountId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (in_array($accountDetails->title, config('constants.typesOfMappingAccountSlugsForTitleAccounts')) || $organizationAccountPivot != null){
            $messageMappingAccount = 'You cannot mark ' .$action. ' to '
                .$accountDetails->title. ' account' . ' because this account involves in account mapping.';
            abort(422, $messageMappingAccount);
        }
    }

    public function getAccountsWithSameNumber($data,$organizationId,$type){
        if($type == "array"){
            foreach ($data['data'] as $key=>$account){
                $existingAccount = Account::where('account_no', $account['account_no'])
                    ->where('id','!=', $account['id'])
                    ->where('account_no','!=', '')
                    ->where('organization_id', $account['organization_id'])
                    ->where('is_active',1)
                    ->whereNotNull('account_no')
                    ->get();
                if(count($existingAccount) > 0){
                    $data[$key]['accounts_with_same_number'] =  $existingAccount;
                }else{
                    $data[$key]['accounts_with_same_number'] =  false;
                }
            }
        }else{
            foreach ($data as $key=>$account){
                $existingAccount = Account::where('account_no', $account->account_no)
                    ->where('id','!=', $account->id)
                    ->where('account_no','!=', '')
                    ->where('organization_id', $account->organization_id)
                    ->where('is_active',1)
                    ->whereNotNull('account_no')
                    ->get();
                if(count($existingAccount) > 0){
                    $data[$key]->accounts_with_same_number =  $existingAccount;
                }else{
                    $data[$key]->accounts_with_same_number =  false;
                }
            }
        }
    }

    public function getSubAccounts($id){
        return Account::where('parent_account_id', $id)->where('organization_id', request()->get('_current_user')->current_organization_id)->get();
    }

    public function getHasOnlyOpeningBalance($accountId)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $account = Account::where('id', $accountId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if(!$account){
            abort(422, 'Account not found.');
        }
        $journalEntry = JournalEntries::where('account_id', $accountId)
            ->where('display_entry', true)
            ->where('organization_id', $organizationId);
        $journalEntries = $journalEntry
            ->where('transaction_type', '!=', 'Adjustment (make active)')
            ->where('transaction_type', '!=', 'Adjustment (make inactive)')
            ->get();
        if(count($journalEntries) == 1){
            //$journalEntryRecord = $journalEntry->first();
            $journal = Journal::where('id', $journalEntries[0]->journal_id)
                ->where('module_type', 'account')
                ->where('transaction_type', 'Opening Balance')
                ->where('display_entry', true)
                ->with('journal_entries')
                ->first();
            if($journal){
                foreach($journal['journal_entries'] as $journalEnt){
                    $account = Account::select('id','title','organization_id')->where(['id' => $journalEnt->account_id])->first();
                    $journalEnt->account_title = $account->title;
                }
                return $journal;
            }else{
                return false;
            }
        }else{
            return false;
        }
    }

    public function getPaidThroughAccount(){
        $category = AccountCategory::where('name', 'Assets')->first();
        $type = AccountType::where(['name' => 'Other Current Assets', 'account_category_id' => $category->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'is_active' => 1,'organization_id' => request()->get('_current_user')->current_organization_id])->get();
        return $accounts;
    }

}
