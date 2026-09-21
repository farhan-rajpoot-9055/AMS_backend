<?php

namespace App\Traits;

use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;

trait BalanceAndBalanceDateHideShowTrait
{
    /**
     * check account form fields visibility
     *
     * @param array $data
     * @return array
     */
    function balanceAndBalanceDateFiledHideShow($data)
    {
        $accountCategory = AccountCategory::where('id',$data['account_category_id'])->first();
        $accountType = AccountType::where('id',$data['account_type_id'])->with('basic_type')->first();
        $accountSubType = AccountSubType::where('id',$data['account_subtype_id'])->with('basic_sub_type')->first();
        if($accountCategory) {
            if ($accountCategory->balance_sheet == 0) {
                if ((isset($data['balance']) && $data['balance'] != null) ||
                    (isset($data['balance_date']) && $data['balance_date'] != null)) {
                    return ['code' => 422, 'status' => false, 'message' => 'You cannot add balance or balance date because selected category is not balance sheet' ];
                }
            } else {
                if ($accountType) {
                    if ($accountType->basic_type->slug != 'bank_accounts') {
                        if ((isset($data['bank_account_no']) && $data['bank_account_no'] != null)) {
                            return ['code' => 422, 'status' => false, 'message' => 'You cannot add bank account number because selected Type is not Bank' ];
                        }
                        if ($accountType->basic_type->slug  == 'accounts_receivable' || $accountType->basic_type->slug  == 'accounts_payable') {
                            if ((isset($data['balance']) && $data['balance'] != null) ||
                                (isset($data['balance_date']) && $data['balance_date'] != null)) {
                                return ['code' => 422, 'status' => false, 'message' => 'You cannot add balance or balance date because selected Type is not A/P or A/R'];
                            }
                        }
                        if ($accountType->basic_type->slug  == 'depreciable_assets') {
                            if ($accountSubType) {
                                if ($accountSubType->basic_sub_type->slug != 'depreciable_assets') {
                                    if ((isset($data['original_cost']) && $data['original_cost'] != null) ||
                                        (isset($data['original_cost_date']) && $data['original_cost_date'] != null) ||
                                        (isset($data['is_depreciation_asset']) && $data['is_depreciation_asset'] != null)
                                    ){
                                        return ['code' => 422, 'status' => false, 'message' => 'You cannot add original cost or original cost date or track depreciable asset because selected sub type is not depreciable asset'];
                                    }
                                }else{
                                    if ((isset($data['balance']) && $data['balance'] != null) ||
                                        (isset($data['balance_date']) && $data['balance_date'] != null)) {
                                        return ['code' => 422, 'status' => false, 'message' => 'You cannot add balance or balance date because selected sub type  is depreciable asset' ];
                                    }
                                    if((isset($data['is_depreciation_asset']) && $data['is_depreciation_asset'] == false)){
                                        if ((isset($data['depreciation_amount']) && $data['depreciation_amount'] != null) ||
                                            (isset($data['depreciation_date']) && $data['depreciation_date'] != null)) {
                                            return ['code' => 422, 'status' => false, 'message' => 'You cannot add depreciation amount or depreciation date because track depreciation asset is not checked'];
                                        }
                                    }
                                }
                            }else{
                                return ['code' => 422, 'status' => false, 'message' => 'Invalid account sub type Id'];
                            }
                        }
                    }
                }else{
                    return ['code' => 422, 'status' => false, 'message' => 'Invalid account type Id'];
                }
            }
        }else{
            return ['code' => 422, 'status' => false, 'message' => 'Invalid Category Id'];
        }
    }

    function editAnAccount($account,$data){
        if($account){
            /*if($account->is_default == 1){
                return ['code' => 422, 'status' => false, 'message' => 'Default account cannot be updated' ];
            }else {*/
                $sub_account = Account::where('parent_account_id', $account->id)
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
                if (isset($sub_account) && $sub_account != null) {
                    return ['code' => 422, 'status' => false, 'message' => 'Account with sub accounts cannot be updated.' ];
                }
            //}
            $this->balanceAndBalanceDateFiledHideShow($data);
        }
    }
}