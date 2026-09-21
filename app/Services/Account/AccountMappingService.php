<?php

namespace App\Services\Account;


use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Account\TypeForAccountMapping;
use Illuminate\Support\Facades\DB;

class AccountMappingService
{

    /**
     * Accounts Mapping list
     *
     * @return array
     */
    public function list($page = null, $view = null, $sortBy, $orderBy,$account_category_id,$account_type_id,$account_subtype_id,$added_by, $resolution,$isApplied){
       //
    }


    /**
     * Fetches account categories list needed for account create
     *
     * @return mixed
     */
    public function getCreateData(){
        $title = [];
        $orgId = request()->get('_current_user')->current_organization_id;
        $mappingAccounts = TypeForAccountMapping::where('is_active',1)->where('for_organization',1)->get();
        $pivotAccount = OrganizationAccountsMappingPivot::where('organization_id',$orgId)->get();

        foreach ($mappingAccounts as $key => $mappingAccount){
            $accounts = Account::where('is_active',1)->where('organization_id',$orgId);
            if($mappingAccount->drop_building_category_id){
                $accounts = $accounts->where('account_category_id',$mappingAccount->drop_building_category_id);
            }
            if($mappingAccount->drop_building_type_id){
                $accounts = $accounts->where('account_type_id',$mappingAccount->drop_building_type_id);
            }
            if($mappingAccount->drop_building_subtype_id){
                $accounts = $accounts->where('account_subtype_id',$mappingAccount->drop_building_subtype_id);
            }
            $accountOptions = $accounts->get();
            $selectedOption = $pivotAccount->where('mapping_account_id',$mappingAccount->id)->first();
            $mappingAccounts[$key]['selected_value'] = ($selectedOption) ? $selectedOption->account_id : null;
            $mappingAccounts[$key]['options'] = $accountOptions;
            $title[] = $mappingAccount->type;
        }
        $acctitle = array_values(array_unique($title));
        return [
            'mapping_accounts' => $mappingAccounts,
            'title' => $acctitle,
            'show_old_account_mapping_button' => with(new AccountService())->ShowOldAccountMappingButton($orgId)
        ];

    }


    /**
     * Creates a new inventory account
     * API: POST/ accounts
     *
     * @param array $data
     * @return mixed
     */
    public function store($data){
       //
    }

    /**
     * Returns data required for inventory account edit
     *
     * @param integer $id
     * @return array
     */
    public function getEditData($id){
       //
    }

    /**
     * Account update
     *
     * @param $data
     */
    public function update($data){
        $orgId = request()->get('_current_user')->current_organization_id;
        if(!empty($data['accounts'])){
            foreach ($data['accounts'] as $slug => $value) {

                $typesMappingAccounts = TypeForAccountMapping::where('slug',$slug)->where('for_organization',1)->first();
                if($typesMappingAccounts!= null){
                    $account = Account::where('id',$value)->where('organization_id',$orgId)->first();
                    if($account){
                        $organizationaccountPivot = OrganizationAccountsMappingPivot::
                        where(['mapping_account_id' => $typesMappingAccounts->id,'organization_id' => $orgId,])->first();
                        if($organizationaccountPivot){
                            $organizationaccountPivot->update([
                                'category_id' => $account->account_category_id,
                                'type_id' => $account->account_type_id ,
                                'subtype_id' => $account->account_subtype_id ,
                                'admin_account_id' => $account->admin_account_id,
                                'mapping_account_id' => $typesMappingAccounts->id,
                                'account_id' => $account->id,
                                'organization_id' => $orgId,
                                'created_by' => request()->_current_user->id,
                            ]);
                        }else{
                            OrganizationAccountsMappingPivot::Create([
                                'category_id' => $account->account_category_id,
                                'type_id' => $account->account_type_id ,
                                'subtype_id' => $account->account_subtype_id ,
                                'admin_account_id' => $account->admin_account_id,
                                'mapping_account_id' => $typesMappingAccounts->id,
                                'account_id' => $account->id,
                                'organization_id' => $orgId,
                                'created_by' => request()->_current_user->id,
                            ]);
                        }

                    }else{
                        abort(404,'Account not found');
                    }

                }
                else{
                    abort(404,'Account not found');
                }
            }
        }else{
            abort(422,'Invalid account ids');
        }

    }

    /**
     * Deletes account
     *
     * @param integer $id
     * @param string $type
     */
    public function  destroy($id, $type=null){
    //
    }

}
