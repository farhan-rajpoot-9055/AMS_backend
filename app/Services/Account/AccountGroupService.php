<?php

namespace App\Services\Account;

use App\Models\Account\AccountGroup;
use Illuminate\Support\Facades\DB;

class AccountGroupService
{
    /**
     * Fetches account group list for an organization
     *
     * @param $type
     * @return mixed
     */
    public function list($type = 'all'){
        $type = strtolower($type);
        switch ($type) {
            case 'sales':
            case 'purchase':
            case 'paid_through':
            $result = AccountGroup::where('type', $type)
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)->select('*', DB::raw('(name) AS label'))
                    ->with(['accounts' => function ($query) {
                        $query->select([DB::raw('(title) AS label'),'id', 'account_group_id', 'title'])->orderBy('title', 'asc');
                    }])
                    ->orderBy('name', 'asc')
                    ->get();
//                    ->toArray();
            return $result;
//            return GetCustomPagination($result, $page, $view);
            case 'all':
                $result = AccountGroup::where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->with('accounts')
                    ->orderBy('name', 'asc')
                    ->get();
//                    ->toArray();
                return $result;
//                return GetCustomPagination($result, $page, $view);
            case 'item':
                $result = AccountGroup::where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->has('accounts')
                    ->with(['accounts' => function ($query) {
                        $query->select([DB::raw('(title) AS label'),'id', 'account_group_id', 'title'])->orderBy('title', 'asc');
                    }])
                    ->orderBy('name', 'asc')
                    ->get();
//                    ->toArray();
                return $result;
//                return GetCustomPagination($result, $page, $view);
        }
    }

    /**
     * Creates a new account group
     *
     * @param array $data
     * @return mixed
     */
    public function store($data){
        if (!in_array(strtolower($data['account_type']), ['sales', 'purchase'])) {
            abort(422, "Invalid account type submitted.");
        }
        if (AccountGroup::exists($data['account_group_name'],$data['account_type'], request()->get('_current_user')->current_organization_id)){
            abort('400','Account group of same name is  already added');
         }

        return AccountGroup::create([
            'name' => $data['account_group_name'],
            'type' => strtolower($data['account_type']),
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            // 'is_active' => 1,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);
    }

    /**
     * Creates a new account group for Books
     *
     * @param array $data
     * @return mixed
     */
    public function storeAccountGroup($data){
        if (!in_array(strtolower($data['account_type']), ['sales', 'purchase'])) {
            abort(422, "Invalid account type submitted.");
        }

        if (AccountGroup::exists($data['account_group_name'],$data['account_type'], $data['organization_id'])){
            abort('400','Account group of same name is  already added');
        }

        return AccountGroup::create([
            'name' => $data['account_group_name'],
            'type' => strtolower($data['account_type']),
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $data['organization_id']
        ]);
    }

    /**
     * Returns data required for account group edit
     *
     * @param integer $id
     * @return array
     */
    public function getEditData($id){
        $account_group = AccountGroup::where([
            'id' => $id, 'is_active' => 1,
            'organization_id' => request()->get('_current_user')->current_organization_id
        ])->orderBy('name', 'asc')->get();
        return $account_group;
    }

    /**
     * Account update
     *
     * @param $data
     * @param integer $id
     */
    public function update($data, $id){
        if (!in_array(strtolower($data['account_type']), ['sales', 'purchase'])) {
            abort(422, "Invalid account type submitted.");
        }
        $account = AccountGroup::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$account) {
            abort(404, "There are no account group registered by this id.");
        }
        DB::beginTransaction();
        $account->update([
            'name' => $data['account_group_name'],
            'type' => strtolower($data['account_type']),
        ]);
        DB::commit();
        return;
    }

    /**
     * Deletes account
     *
     * @param integer $id
     */
    public function destroy($id){
        $account = AccountGroup::with('accounts')->where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$account) {
            abort(404, "Account not found");
        }
        if ($account->deletable == 0){
            abort(422, 'Can not delete this account group as it is default.');
        }
        if (count($account->accounts) > 0) {
            abort(422, 'Account group with accounts can not be deleted');
        }
        DB::beginTransaction();
        $account->delete();
        DB::commit();
    }
}