<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization\Organization;
use App\Models\Account\Account;
use App\Models\Account\ImsBmsAccountsPivot;
use App\Models\Account\IndustryBusinessStructurePivot;
use App\Models\Account\AdminAccount;

class BooksOrganizationAccountsUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $bmsOrganizations = Organization::where('platform_type', '["books"]')->get();
        foreach ($bmsOrganizations as $bmsOrganization) {
            // Check if the organization already exists in the ImsBmsAccountsPivot table
            $imsBmsTableOrgIdExist = ImsBmsAccountsPivot::where('organization_id', $bmsOrganization->id)->first();

            if (!$imsBmsTableOrgIdExist) {
                // Fetch accounts for the organization
                $accounts = Account::where('organization_id', $bmsOrganization->id)
                    ->whereNotNull('account_group_id')->where('platform_type', '["books"]')->get();

                // Add accounts to ImsBmsAccountsPivot table
                if ($accounts->count() > 0) {
                    foreach ($accounts as $account) {
                        $data = [
                            'bms_account_id' => $account->id,
                            'bms_account_title' => $account->title,
                            'organization_id' => $account->organization_id,
                        ];
                        ImsBmsAccountsPivot::create($data);
                    }
                    echo $bmsOrganization->name . "------------ Old Accounts added\n\r";


                    // Fetch account IDs based on organization type and llc_type
                    $accountIdsQuery = IndustryBusinessStructurePivot::where('organization_type_id', $bmsOrganization->organization_type_id);
                    if ($bmsOrganization->llc_type) {
                        $accountIdsQuery->where('business_type_id', $bmsOrganization->llc_type);
                    }
                    $accountIds = $accountIdsQuery->pluck('account_id')->toArray();

                    // Get all common accounts
                    $adminAccounts = AdminAccount::with('admin_account_mapping')->whereIn('id', $accountIds)->get()->toArray();
                    $commonAccounts = AdminAccount::with('admin_account_mapping')->where('common_account', 1)->get()->toArray();
                    $allAccounts = array_merge($adminAccounts, $commonAccounts);

                    // Copy admin accounts to accounts table with organization_id
                    foreach ($allAccounts as $adminAccount) {
                        $parentAccountIdForAccounts = null;

                        if (isset($adminAccount['parent_account_id']) && $adminAccount['parent_account_id'] != null) {
                            $adminAccountParent = AdminAccount::find($adminAccount['parent_account_id']);
                            $parentAccountForAccounts = Account::where('title', $adminAccountParent->account_title)
                                ->where('organization_id', $bmsOrganization->id)
                                ->first();
                            if ($parentAccountForAccounts) {
                                $parentAccountIdForAccounts = $parentAccountForAccounts->id;
                            }
                        }

                        $accountData = [
                            'title' => $adminAccount['account_title'],
                            'opening_balance' => isset($adminAccount['opening_balance']) ? $adminAccount['opening_balance'] : 0,
                            'current_balance' => isset($adminAccount['current_balance']) ? $adminAccount['current_balance'] : 0,
                            'currency' => $bmsOrganization->base_currency_id,
                            'is_active' => $adminAccount['is_active'],
                            'admin_account_id' => $adminAccount['id'],
                            'account_category_id' => isset($adminAccount['account_category_id']) ? $adminAccount['account_category_id'] : null,
                            'account_type_id' => isset($adminAccount['account_type_id']) ? $adminAccount['account_type_id'] : null,
                            'account_subtype_id' => isset($adminAccount['account_subtype_id']) ? $adminAccount['account_subtype_id'] : null,
                            'account_no' => isset($adminAccount['account_no']) ? $adminAccount['account_no'] : null,
                            'description' => isset($adminAccount['description']) ? $adminAccount['description'] : null,
                            'bank_account_no' => isset($adminAccount['bank_account_no']) ? $adminAccount['bank_account_no'] : null,
                            'is_sub_account' => $adminAccount['is_sub_account'],
                            'parent_account_id' => $parentAccountIdForAccounts,
                            'tax_id' => null, // add organization_taxes if there any or it will be nullable
                            'original_cost' => isset($adminAccount['original_cost']) ? $adminAccount['original_cost'] : 0,
                            'original_cost_date' => date('Y-m-d H:i:s'),
                            'account_opening_date' => date('Y-m-d H:i:s'),
                            'is_default' => isset($adminAccount['is_default']) ? $adminAccount['is_default'] : 0,
                            'can_rename' => isset($adminAccount['can_rename']) ? $adminAccount['can_rename'] : 0,
                            'can_change_type_subtype' => isset($adminAccount['can_change_type_subtype']) ? $adminAccount['can_change_type_subtype'] : 0,
                            'can_create_another_account' => isset($adminAccount['can_create_another_account']) ? $adminAccount['can_create_another_account'] : 0,
                            'can_be_deactivated' => isset($adminAccount['can_be_deactivated']) ? $adminAccount['can_be_deactivated'] : 0,
                            'is_depreciation_asset' => isset($adminAccount['is_depreciation_asset']) ? $adminAccount['is_depreciation_asset'] : 0,
                            'depreciation_amount' => isset($adminAccount['depreciation_amount']) ? $adminAccount['depreciation_amount'] : 0,
                            'depreciation_date' => date('Y-m-d H:i:s'),
                            'balance' => isset($adminAccount['balance']) ? $adminAccount['balance'] : 0,
                            'balance_date' => date('Y-m-d H:i:s'),
                            'account_date' => date('Y-m-d H:i:s'),
                            'account_level' => $adminAccount['account_level'],
                            'organization_id' => $bmsOrganization->id,
                            'created_by' => $bmsOrganization->owner_id,
                            'deletable' => (isset($adminAccount['is_default']) && $adminAccount['is_default'] == 1) ? 1 : 0,
                            'platform_type' => config('app.platform_type'),
                        ];

                        Account::create($accountData);
                        echo $adminAccount['account_title'] . "------------  Accounts created with organization ----- " . $bmsOrganization->name . "------------  with id ----- " . $bmsOrganization->id . "\n\r";
                    }
                }
            }else{
                Account::where('organization_id', $bmsOrganization->id)->update(['platform_type' => '["books"]']);
            }
        }
    }
}
