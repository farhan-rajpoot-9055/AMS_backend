<?php

namespace App\Traits;

use App\Models\Account\Account;

trait AccountsTreeTrait
{
    public function findAccountTree($accountId, $organizationId)
    {
        $finalAccounts = [];
        $this->fetchSubAccounts($accountId, $organizationId, $finalAccounts);
        $account = Account::where('organization_id', $organizationId)
            ->where('id', $accountId)
            ->first();
        $accounts = array_merge([$account], $finalAccounts);
        return $accounts;
    }

    private function fetchSubAccounts($accountId, $organizationId, &$finalAccounts)
    {
        $subAccounts = Account::where('organization_id', $organizationId)
            ->where('parent_account_id', $accountId)
            ->get();
        if(count($subAccounts)>0){
            foreach ($subAccounts as $subAccount) {
                $finalAccounts[] = $subAccount->toArray();
                // Recursively fetch subaccounts of the current subaccount
                $this->fetchSubAccounts($subAccount->id, $organizationId, $finalAccounts);
            }
        }

    }
}
