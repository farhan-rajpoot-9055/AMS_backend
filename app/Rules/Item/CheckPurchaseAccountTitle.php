<?php

namespace App\Rules\Item;

use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use Illuminate\Contracts\Validation\Rule;

class CheckPurchaseAccountTitle implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        /*return Account::where('accounts.title', $value)
           ->join('account_groups', 'account_groups.id', 'accounts.account_group_id')
           ->where('account_groups.type', 'purchase')
           ->where('accounts.organization_id', request()->get('_current_user')->current_organization_id)
           ->exists();*/
        $category = AccountCategory::where('name', 'Expenses')->first();
        $type = AccountType::where(['name' => 'Cost of Goods Sold', 'account_category_id' => $category->id])->first();
        $sub_type = AccountSubType::where(['name' => 'Supplies & Materials - COGS', 'account_type_id' => $type->id])->first();
        return Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'title' => $value])
            ->where('accounts.organization_id', request()->get('_current_user')->current_organization_id)->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Invalid purchase account title.';
    }
}
