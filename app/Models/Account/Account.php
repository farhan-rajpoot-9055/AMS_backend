<?php

namespace App\Models\Account;

//use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillItemDetail;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
//use App\Models\PurchaseOrder\PurchaseOrderItemDetail;

use App\Models\Organization\Organization;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Tax;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Services\NumberPreferenceService;
use App\Traits\AccountCurrentBalanceTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Account extends BaseModel
{

    use SoftDeletes, HasFactory;
    use AccountCurrentBalanceTrait;

    protected $table = 'accounts';
    protected $appends = ['parent_account_name', 'has_transaction', 'has_child_account', 'has_only_opening_balance', 'account_current_balance',
    'account_category_name','tax_name','account_type_name','account_subtype_name'];
    protected $fillable = [
        'title', 
        'opening_balance', 
        'current_balance', 
        'is_active', 
        'account_group_id', 
        'sortorder',
        'admin_account_id',
        'account_category_id',
        'account_type_id',
        'account_subtype_id',
        'account_no',
        'description',
        'bank_account_no',
        'is_sub_account',
        'parent_account_id',
        'currency',
        'tax_id',
        'original_cost',
        'original_cost_date',
        'account_opening_date',
        'organization_type_id',
        'is_default',
        'can_rename',
        'can_change_type_subtype',
        'account_level',
        'can_create_another_account',
        'can_be_deactivated',
        'is_depreciation_asset',
        'depreciation_amount',
        'depreciation_date',
        'balance',
        'balance_date',
        'account_date',
        'organization_id', 
        'created_by', 
        'platform_type',
        'deletable',
        'added_by'
    ];

    /*// if created_by has null value, it means it is created by system, otherwise it is created by user.
    public  function  getAddedByAttribute(){
        if($this->created_by){
            return 'user';
        }else{
            return 'system';
        }
    }*/

    function getOriginalCostAttribute($value){
        if($value){
            return formatNumber($value,'price');
        }
        return null;
    }
    
    public  function  getAccountTypeNameAttribute(){
        $accountTypeId = $this->account_type_id;
        if($accountTypeId){
            $accountType = AccountType::where('id', $accountTypeId)->first();
            if($accountType){
                return $accountType->name;
            }
            return null;
        }
        return null;
    }
    public  function  getAccountSubtypeNameAttribute(){
        $accountSubTypeId = $this->account_subtype_id;
        if($accountSubTypeId){
            $accountSubType = AccountSubType::where('id', $accountSubTypeId)->first();
            if($accountSubType){
                return $accountSubType->name;
            }
            return null;
        }
        return null;
    }
    public  function  getParentAccountNameAttribute(){
        $parentAccountId = $this->parent_account_id;
        if($parentAccountId){
            $parentAccount = Account::where('id', $parentAccountId)->first();
            if($parentAccount){
                return $parentAccount->title;
            }
            return null;
        }
        return null;
    }
    public  function  getAccountCategoryNameAttribute(){
        $accountCategoryId = $this->account_category_id;
        if($accountCategoryId){
            $accountCategory = AccountCategory::where('id', $accountCategoryId)->first();
            if($accountCategory){
                return $accountCategory->name;
            }
            return null;
        }
        return null;
    }
    public  function  getTaxNameAttribute(){
        $taxId = $this->tax_id;
        if($taxId){
            $tax = Tax::where('id', $taxId)->first();
            if($tax){
                return $tax->name;
            }
            return null;
        }
        return null;
    }
    public function setOpeningBalanceAttribute($value)
    {
        $this->attributes['opening_balance'] = formatNumber($value, 'price');
    }

    public function setCurrentBalanceAttribute($value)
    {
        $this->attributes['current_balance'] = formatNumber($value, 'price');
    }

    public function account_category()
    {
        return $this->hasOne('App\Models\Account\AccountCategory', 'id', 'account_category_id');
    }

    public function account_type()
    {
        return $this->hasOne('App\Models\Account\AccountType', 'id', 'account_type_id')->with('basic_type');
    }

    public function account_sub_type()
    {
        return $this->hasOne('App\Models\Account\AccountSubType', 'id', 'account_subtype_id')->with('basic_sub_type');
    }

    public function account_currency(){
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency');
    }

    public function journal_entries()
    {
        return $this->hasMany('App\Models\Journal\JournalEntries', 'account_id', 'id');
    }

    public function account_tax()
    {
        return $this->hasOne('App\Models\Tax', 'id', 'tax_id');
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    public function accountGroup()
    {
        return $this->hasOne('App\Models\Account\AccountGroup', 'id', 'account_group_id');
    }

    /**
     * Checks whether an account title already exists for selected account group
     *
     * @param $accountTitle
     * @param $organizationId
     * @return mixed
     */
    public static function doesAccountNameExist($accountTitle, $organizationId)
    {
        return Account::where('title', $accountTitle)
            ->where('organization_id', $organizationId)
            ->exists();
    }
    /**
     * Checks whether an account number already exists for selected account group
     *
     * @param $accountTitle
     * @param $organizationId
     * @return mixed
     */
    public static function doesAccountNumberExist($accountNo, $organizationId)
    {
        return Account::where('account_no', $accountNo)
            ->where('organization_id', $organizationId)
            ->where('is_active',1)
            ->exists();
    }

    /**
     * Find account title for a specific organization
     *
     * @param $title
     * @param $type
     * @param $organizationId
     * @return mixed
     */
    public static function findAccountByTitle($title, $type, $organizationId)
    {
        return self::select('accounts.*')
            ->where('title', $title)
            ->join('account_groups', 'account_groups.id', 'accounts.account_group_id')
            ->where('account_groups.type', $type)
            ->where('accounts.organization_id', $organizationId)
            ->first();
    }

    public static function returnFirstAccountByType($type, $organizationId)
    {
      return self::select('accounts.*')
        ->join('account_groups', 'account_groups.id', 'accounts.account_group_id')
        ->where('account_groups.type', $type)
        ->where('accounts.organization_id', $organizationId)
        ->first();
    }

    public static function defaultAccount()
    {
        return [
            [
                'account_group_id' => 1,
                'name' => 'Sales'
            ],
            [
                'account_group_id' => 2,
                'name' => 'Office cost'
            ],
            [
                'account_group_id' => 2,
                'name' => 'Marketing cost'
            ],
            [
                'account_group_id' => 2,
                'name' => 'Bad dept'
            ],
            [
                'account_group_id' => 2,
                'name' => 'Other costs'
            ],
            [
                'account_group_id' => 3,
                'name' => 'Cost of Goods Sold'
            ]
        ];
    }

    /**
     * Check that account is already used in any transaction of a specific organization
     *
     * @param  integer $accountId
     * @param  integer $organizationId
     * @return bool
     */
    public static function hasTransactions($accountId, $organizationId)
    {
//        for books only
        if (Item::where('organization_id', $organizationId)
                ->where('purchase_account_id', $accountId)->first()
            || Item::where('organization_id', $organizationId)
                ->where('sales_account_id', $accountId)->first()
            || Item::where('organization_id', $organizationId)
                ->where('inventory_account_id', $accountId)->first()
            || PurchaseOrderItemDetail::where('organization_id', $organizationId)
                ->where('account_id', $accountId)->first()
            || BillItemDetail::where('organization_id', $organizationId)
                ->where('account_id', $accountId)->first()
        )

//            if (Item::where('organization_id', $organizationId)
//                    ->where('purchase_account_id', $accountId)->first()
//                || Item::where('organization_id', $organizationId)
//                    ->where('sales_account_id', $accountId)->first()
//            )
            {
            return true;
        }

        return false;
    }

    public static function getNextAccountNo($orgId){
        $accFormat = with(new NumberPreferenceService())->getAccountPreference($orgId)->preferences->accFormat;
        $accountNO = Account::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $accountNO = str_pad($accountNO, 6, '0', STR_PAD_LEFT);
        $finalAccNumber = $accFormat.'-'.$accountNO;
        while(Account::getCheckACCNo($finalAccNumber,$orgId) === true){
            $accountNO = $accountNO + 1;
            $accountNO = str_pad($accountNO, 6, '0', STR_PAD_LEFT);
            $finalAccNumber = $accFormat.'-'.$accountNO;
            continue;
        }
        return $finalAccNumber;
    }

    public static function getCheckACCNo($no,$orgId){
        return Account::withTrashed()->where('account_no', $no)->where('organization_id', $orgId)->exists();
    }

    public function getHasTransactionAttribute()
    {
        $accId = $this->id;
        $orgId = $this->organization_id;
        if (Item::where('organization_id', $orgId)
                ->where(function($query) use ($accId){
                    $query->where('purchase_account_id', $accId)
                        ->orWhere('sales_account_id', $accId)
                        ->orWhere('inventory_account_id', $accId);
                })->first()
            || PurchaseOrderItemDetail::where('organization_id', $orgId)
                ->where('account_id', $accId)->first()
            || BillItemDetail::where('organization_id', $orgId)
                ->where('account_id', $accId)->first()
            || JournalEntries::where('organization_id', $orgId)
                ->where('account_id', $accId)->where('module_type','!=','account')
                ->where('display_entry', true)->first()
            || OrganizationAccountsMappingPivot::where('organization_id', $orgId)
                ->where('account_id', $accId)->first()
        ){
            return true;
        }
        return false;
    }

    public function getHasChildAccountAttribute()
    {
        return Account::where('parent_account_id', $this->id)->where('organization_id', $this->organization_id)->exists();
    }

    public function getHasOnlyOpeningBalanceAttribute()
    {
        if($this->has_transaction || $this->has_child_account){
            return false;
        }
        $journalEntries = JournalEntries::where('account_id', $this->id)
            ->where('display_entry', true)
            ->where('organization_id', $this->organization_id)
            ->where('transaction_type', '!=', 'Adjustment (make active)')
            ->where('transaction_type', '!=', 'Adjustment (make inactive)')
            ->get();
        if(count($journalEntries) == 1){
            //$journalEntryRecord = $journalEntry->first();
            $journal = Journal::where('id', $journalEntries[0]->journal_id)
                ->where('module_type', 'account')
                ->where('transaction_type', 'Opening Balance')
                ->where('display_entry', true)
                // ->with('journal_entries')
                ->first();
            if($journal){
                return true;
            }else{
                return false;
            }
        }else{
            return false;
        }
    }

    public function getAccountAssociatedToItemAttribute()
    {
        if (Item::where('organization_id', $this->organization_id)
                ->where('purchase_account_id', $this->id)->first()
            || Item::where('organization_id', $this->organization_id)
                ->where('sales_account_id', $this->id)->first()
            || Item::where('organization_id', $this->organization_id)
                ->where('inventory_account_id', $this->id)->first()){
                    return true;
                }else{
                    return false;
                }
    }

    public function getAccountCurrentBalanceAttribute()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $totalDebit = $totalCredit = 0;
        $accountForCurrentBalance = Account::with(['account_category', 'journal_entries' => function($query) use($organizationId){
            $query->with('journal')->where(['organization_id' => $organizationId]);
        }])->where('id',$this->id)->first();
        if(isset($accountForCurrentBalance) && $accountForCurrentBalance->account_category_id != null && $accountForCurrentBalance->account_type_id != null && $accountForCurrentBalance->account_subtype_id != null){
            $totalAccDebit = $totalAccCredit = $debit = $credit = 0;
            $accountType = ($accountForCurrentBalance->account_category->debit) ? 'debit' : 'credit';
            $totalAccDebit = $accountForCurrentBalance->journal_entries->where('type','=','debit')->sum('amount');
            $totalAccCredit = $accountForCurrentBalance->journal_entries->where('type','=','credit')->sum('amount');
            if($accountType == 'debit'){
                $debit = $totalAccDebit - $totalAccCredit;
                $credit = null;
            }else{
                $credit = $totalAccCredit - $totalAccDebit;
                $debit = null;
            }
            if($accountType == 'debit' && $debit < 0){
                $credit = $debit;
                $debit = null;
            }elseif($accountType == 'credit' && $credit < 0){
                $debit = $credit;
                $credit = null;
            }
            $totalDebit += $debit;
            $totalCredit += $credit;
            $amount = $totalCredit ? $totalCredit : $totalDebit;
                return formatNumber($amount,'price');
        }else{
            return 0;
        }
    }

    public static function findItemSalesAccount($title, $organizationId)
    {
        $category = AccountCategory::where('name', 'Income')->first();
        $type = AccountType::where(['name' => 'Income', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Sales of Product Income', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'title' => $title,
            'organization_id' => $organizationId])->first();
        return $accounts;
    }

    public static function returnItemSalesAccount($organizationId)
    {
        $category = AccountCategory::where('name', 'Income')->first();
        $type = AccountType::where(['name' => 'Income', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Sales of Product Income', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'organization_id' => $organizationId])->first();
        return $accounts;
    }

    public static function findItemPurchaseAccount($title, $organizationId)
    {
        $category = AccountCategory::where('name', 'Expenses')->first();
        $type = AccountType::where(['name' => 'Cost of Goods Sold', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Supplies & Materials - COGS', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'title' => $title,
            'organization_id' => $organizationId])->first();
        return $accounts;
    }

    public static function returnItemPurchaseAccount($organizationId)
    {
        $category = AccountCategory::where('name', 'Expenses')->first();
        $type = AccountType::where(['name' => 'Cost of Goods Sold', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Supplies & Materials - COGS', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'organization_id' => $organizationId])->first();
        return $accounts;
    }

    public static function findItemInventoryAccount($title, $organizationId)
    {
        $category = AccountCategory::where('name', 'Assets')->first();
        $type = AccountType::where(['name' => 'Other Current Assets', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Inventory', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'title' => $title,
            'organization_id' => $organizationId])->first();
        return $accounts;
    }

    public static function returnItemInventoryAccount($organizationId)
    {
        $category = AccountCategory::where('name', 'Assets')->first();
        $type = AccountType::where(['name' => 'Other Current Assets', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Inventory', 'account_type_id' => $type->id])->first();
        $accounts = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'organization_id' => $organizationId])->first();
        return $accounts;
    }

}
