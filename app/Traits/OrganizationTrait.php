<?php

namespace App\Traits;

use App\Models\Account\Account;
use App\Models\Account\AccountGroup;

trait OrganizationTrait
{
    public function orgAccountGroup($createdBy, $orgId)
    {
        $accountGroup = new AccountGroup;

        $data = [
            [
                "name" => "Income",
                "type" => "Sales",
                "deletable" => 0,
                "platform_type" => config('app.platform_type'),
                "is_active" => 1,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "name" => "Expense",
                "type" => "Purchase",
                "deletable" => 0,
                "platform_type" => config('app.platform_type'),
                "is_active" => 1,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "name" => "Cost of Goods Sold",
                "type" => "Purchase",
                "deletable" => 0,
                "platform_type" => config('app.platform_type'),
                "is_active" => 1,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "name" => "Bank",
                "type" => "paid_through",
                "deletable" => 0,
                "platform_type" => config('app.platform_type'),
                "is_active" => 1,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "name" => "Cash",
                "type" => "paid_through",
                "deletable" => 0,
                "platform_type" => config('app.platform_type'),
                "is_active" => 1,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "name" => "Other Current Liability",
                "type" => "paid_through",
                "deletable" => 0,
                "platform_type" => config('app.platform_type'),
                "is_active" => 1,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ]
        ];

        $accountGroup::insert($data);
    }

    public function orgAccount($createdBy, $orgId)
    {
        $income = AccountGroup::where('name', 'Income')->where('organization_id', $orgId)->first();
        $expense = AccountGroup::where('name', 'Expense')->where('organization_id', $orgId)->first();
        $costOfGoods = AccountGroup::where('name', 'Cost of Goods Sold')->where('organization_id', $orgId)->first();
        $account = new Account;

        $data = [
            [
                "title" => "General Sales",
                "opening_balance" => 0,
                "current_balance" => 0,
                "deletable" => 0,
                "is_active" => 1,
                'platform_type' => config('app.platform_type'),
                "account_group_id" => $income->id,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "title" => "General Office cost",
                "opening_balance" => 0,
                "current_balance" => 0,
                "deletable" => 0,
                "is_active" => 1,
                'platform_type' => config('app.platform_type'),
                "account_group_id" => $expense->id,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "title" => "General Marketing cost",
                "opening_balance" => 0,
                "current_balance" => 0,
                "deletable" => 0,
                "is_active" => 1,
                'platform_type' => config('app.platform_type'),
                "account_group_id" => $expense->id,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "title" => "General Bad debt",
                "opening_balance" => 0,
                "current_balance" => 0,
                "deletable" => 0,
                "is_active" => 1,
                'platform_type' => config('app.platform_type'),
                "account_group_id" => $expense->id,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "title" => "General Other costs",
                "opening_balance" => 0,
                "current_balance" => 0,
                "deletable" => 0,
                "is_active" => 1,
                'platform_type' => config('app.platform_type'),
                "account_group_id" => $expense->id,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
            [
                "title" => "General Cost of Goods Sold",
                "opening_balance" => 0,
                "current_balance" => 0,
                "deletable" => 0,
                "is_active" => 1,
                'platform_type' => config('app.platform_type'),
                "account_group_id" => $costOfGoods->id,
                "created_by" => $createdBy,
                "organization_id" => $orgId,
                "created_at" => date("Y-m-d H:i:s")
            ],
        ];

        $account::insert($data);
    }
}
