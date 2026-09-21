<?php

namespace Database\Seeders;

use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\AdminAccount;
use Illuminate\Database\Seeder;

class AdminAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $accounts = [
            'Assets' => [
                'Banks' => [
                    'Rents Held in Trust' => [
                        ['name' => 'Rents Held in Trust', 'is_default' => 0, 'rename' => 1],
                    ],
                    'Cash on Hand' => [
                        ['name' => 'Cash on Hand', 'is_default' => 1, 'rename' => 0],
                    ]
                ],
                'Accounts Receivable (A/R)' => [
                    'Accounts Receivable (A/R)' => [
                        ['name' => 'Accounts Receivable (A/R)', 'is_default' => 1, 'rename' => 0],
                    ]
                ],
                'Other Current Assets' => [
                    'Inventory' => [
                        ['name' => 'Inventory Asset', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Prepaid Expenses' => [
                        ['name' => 'Prepaid Expenses', 'is_default' => 0, 'rename' => 1],
                    ],
                    'Other Current Assets' => [
                        ['name' => 'Uncategorized Asset', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Undeposited Funds' => [
                        ['name' => 'Undeposited Funds', 'is_default' => 1, 'rename' => 0],
                    ]
                ],
            ],
            'Liabilities' => [
                'Accounts Payable (A/P)' => [
                    'Accounts Payable (A/P)' => [
                        ['name' => 'Accounts Payable (A/P)', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
                'Other Current Liabilities' => [
                    'Sales Tax Payable' => [
                        ['name' => 'Out Of Scope Agency Payable', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Other Current Liabilities' => [
                        ['name' => 'Sales Returns payable', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
            ],
            'Equity' => [
                'Equity' => [
                    'Opening Balance Equity' => [
                        ['name' => 'Opening Balance Equity', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Retained Earnings' =>[
                        ['name' => 'Retained Earnings', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
            ],
            'Income' => [
                'Income' => [
                    'Discounts/Refunds Given' => [
                        ['name' => 'Discounts', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Refunds-Allowances', 'is_default' => 0, 'rename' => 1],
                    ],
                    'Other Primary Income' => [
                        ['name' => 'Shipping, Delivery Income', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Sales of Product Income' => [
                        ['name' => 'Billable Expense Income', 'is_default' => 1, 'rename' => 0],
                        ['name' => 'Gross Receipts', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Sales', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Sales of Product Income', 'is_default' => 1, 'rename' => 0],
                        ['name' => 'Uncategorized Income', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Service/Fee Income' => [
                        ['name' => 'Service/Fee Income', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Unapplied Cash Payment Income' => [
                        ['name' => 'Unapplied Cash Payment Income', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
                'Other Income' => [
                    'Interest Earned' => [
                        ['name' => 'Interest Earned', 'is_default' => 0, 'rename' => 1],
                    ],
                    'Other Miscellaneous Income' => [
                        ['name' => 'Other Ordinary Income', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Other Portfolio Income', 'is_default' => 0, 'rename' => 1],
                    ],
                ],
            ],
            'Expenses' => [
                'Cost of Goods Sold' => [
                    'Cost of Labor - COS' =>[
                        ['name' => 'Cost of Labor - COS', 'is_default' => 1, 'rename' => 0],
                        ['name' => 'Subcontractors - COS', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Other costs of Services - COS' =>[
                        ['name' => 'Other Costs - COS', 'is_default' => 1, 'rename' => 0],
                        ['name' => 'Purchases - COS', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Shipping, Freight & Delivery - COS' =>[
                        ['name' => 'Freight & delivery - COS', 'is_default' => 1, 'rename' => 0],
                    ],
                    'Supplies & Materials - COGS' =>[
                        ['name' => 'Cost of Goods Sold', 'is_default' => 1, 'rename' => 0],
                        ['name' => 'Supplies & Materials - COGS', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
                'Expenses' => [
                    'Advertising/Promotional' => [
                        ['name' => 'Advertising', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Promotional', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Bad Debts' => [
                        ['name' => 'Bad Debts', 'is_default' => 1, 'rename' => 0]
                    ],
                    'Bank Charges' => [
                        ['name' => 'Bank Charges', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Cost of Labor' => [
                        ['name' => 'Subcontractors', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Dues & subscriptions' => [
                        ['name' => 'Dues & subscriptions', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Entertainment Meals' => [
                        ['name' => 'Meals and Entertainment', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Insurance' => [
                        ['name' => 'Insurance', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Insurance - Disability', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Insurance - Liability', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Interest Paid' => [
                        ['name' => 'Interest Expense', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Legal & Professional Fees' => [
                        ['name' => 'Legal & Professional Fees', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Office/General Administrative Expenses' => [
                        ['name' => 'Office Expenses', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Other General and Admin Expenses', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Stationery & Printing', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Other Business Expenses' => [
                        ['name' => 'Commissions & fees', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Disposal Fees', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Uncategorized Expense', 'is_default' => 1, 'rename' => 0]
                    ],
                    'Other Miscellaneous Service Cost' => [
                        ['name' => 'Uncategorized Expense', 'is_default' => 1, 'rename' => 0]
                    ],
                    'Rent or Lease of Buildings' => [
                        ['name' => 'Rent or Lease', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Repair & Maintenance' => [
                        ['name' => 'Repair & Maintenance', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Shipping, Freight & Delivery' => [
                        ['name' => 'Freight & Delivery', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Shipping and delivery expense', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Supplies & Materials' => [
                        ['name' => 'Job Materials', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Purchases', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Supplies', 'is_default' => 0, 'rename' => 1],
                        ['name' => 'Tools', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Taxes Paid' => [
                        ['name' => 'Taxes & Licenses', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Travel' => [
                        ['name' => 'Travel', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Travel meals' => [
                        ['name' => 'Travel meals', 'is_default' => 0, 'rename' => 1]
                    ],
                    'Unapplied Cash Bill Payment Expense' => [
                        ['name' => 'Unapplied Cash Bill Payment Expense', 'is_default' => 1, 'rename' => 0]
                    ],
                ],
                'Other Expenses' => [
                    'Other Miscellaneous Expense' => [
                        ['name' => 'Miscellaneous', 'is_default' => 0, 'rename' => 1],
                    ],
                    'Penalties & Settlements' => [
                        ['name' => 'Penalties & Settlements', 'is_default' => 0, 'rename' => 1],
                    ],
                    'Purchase/Input tax' => [
                        ['name' => 'Purchase/Input tax', 'is_default' => 1, 'rename' => 0],
                    ],
                ],
            ],
        ];
        $i = 0;
        foreach($accounts as $cat => $categories){
            echo $cat ." -----> \r\n";
            $accountCategory = AccountCategory::where('name',$cat)->first();
            if($accountCategory) {
                foreach ($categories as $ty => $types) {
                    echo "\t" . $ty." -----> \r\n";
                    $accountType = AccountType::where('name', $ty)->first();
                    if ($accountType) {
                        foreach ($types as $sbty => $subTypes) {
                            echo "\t\t" . $sbty ." -----> \r\n";
                            $subType = AccountSubType::where('name', $sbty)->first();
                            if ($subType) {
                                foreach ($subTypes as $ac => $account) {
                                    $i++;
                                    echo "\t\t\t".$i." Name --> ".$account['name']." --> is_default --> ".$account['is_default']." --> rename --> ".$account['rename']. "\r\n";
                                    $accountFound = AdminAccount::where(['account_category_id' => $accountCategory->id, 'account_type_id' => $accountType->id,
                                        'account_subtype_id' => $subType->id, 'account_title' => $account['name']])->first();
                                    if($accountFound){
                                        echo "\t\t\t" . "Account is already created. \r\n";
                                    }else{
                                        AdminAccount::create([
                                            'account_category_id' => $accountCategory->id,
                                            'account_type_id' => $accountType->id,
                                            'account_subtype_id' => $subType->id,
                                            'account_title' => $account['name'],
                                            'description' => isset($account['description']) ? $account['description'] : null,
                                            'is_default' => isset($account['is_default']) ? $account['is_default'] : true,
                                            'can_rename' => isset($account['rename']) ? $account['rename'] : false,
                                            'is_sub_account' => isset($account['is_sub_account']) ? $account['is_sub_account'] : false,
                                            'parent_account_id' => isset($account['parent_account_id']) ? $account['parent_account_id'] : null,
                                            'common_account' => isset($account['common_account']) ? $account['common_account'] : true,
                                            'account_level' => isset($account['account_level']) ? $account['account_level'] : 1,
                                            'is_active' => true,
                                            'created_by' => 1,
                                            'is_deleteable' => 0,
                                        ]);
                                        echo "\t\t\t" . "Account is created. \r\n";
                                    }
                                }
                            } else {
                                echo "\t\t" . "Account sub type not found. \r\n";
                            }
                        }
                    } else {
                        echo "\t" ."Account type is not found. \r\n";
                    }
                }
            }else{
                echo "Account category is not found. \r\n";
            }
        }
    }
}
