<?php
use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Organization\Organization;
use App\Models\Account\AdminAccount;
use App\Models\Item\Item;
use Illuminate\Database\Eloquent\Factories\Factory;
function ItemsInventoryAssetsAccountUpdate($org)
{
    $category = AccountCategory::where('name', 'Assets')->first();
    $type = AccountType::where(['name' => 'Other Current Assets', 'account_category_id' => $category->id])->first();
    $sub_type = AccountSubType::where(['name' => 'Inventory', 'account_type_id' => $type->id])->first();

    $account = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
        'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'organization_id' => $org->id])->first();
    if(!$account){
        $adminAccount = AdminAccount::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id, 'is_active' => 1])->first();
        $account = Account::create([
            'account_category_id' => $category->id,
            'account_type_id' => $type->id,
            'account_subtype_id' => $sub_type->id,
            'title' => $adminAccount->account_title,
            'description' => isset($adminAccount->description) ? $adminAccount->description : null,
            'is_default' => isset($adminAccount->is_default) ? $adminAccount->is_default : true,
            'can_rename' => isset($adminAccount->can_rename) ? $adminAccount->can_rename : false,
            'is_sub_account' => isset($adminAccount->is_sub_account) ? $adminAccount->is_sub_account : false,
            'parent_account_id' => isset($adminAccount->parent_account_id) ? $adminAccount->parent_account_id : null,
            'account_level' => isset($adminAccount->account_level) ? $adminAccount->account_level : 1,
            'organization_id' => $org->id,
            'is_active' => true,
            'created_by' => $org->owner_id,
            'deletable' => 0,
        ]);
    }
    Item::where(['organization_id' => $org->id, 'inventory_account_id' => null, 'inventory_type' => 'inventory'])->update(['inventory_account_id' => $account->id]);
    return $account;
}