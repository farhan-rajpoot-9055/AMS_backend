<?php

namespace Database\Seeders;

use App\Models\Account\Account;
use App\Models\Account\AdminAccountsMappingPivot;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use Illuminate\Database\Seeder;
use App\Models\Account\TypeForAccountMapping;
use Illuminate\Support\Facades\DB;

class AccountMappingPivotSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::beginTransaction();
        $slugs = ['sales-shipping'];
        $mappingAccounts = TypeForAccountMapping::where(['is_active' => 1 ])->wherein('slug',$slugs)->get();
        foreach ($mappingAccounts as $key => $mappingAccount){
            $orgMappingAccounts = OrganizationAccountsMappingPivot::where(['mapping_account_id' => $mappingAccount->id])->get();
            foreach ($orgMappingAccounts as $orgMappingAccount){
                $adminAccountMapping = AdminAccountsMappingPivot::where([ 'mapping_account_id' => $mappingAccount->id])->first();
                $account = Account::where(['is_active' => 1, 'organization_id' => $orgMappingAccount->organization_id]);
                if($mappingAccount->drop_building_category_id){
                    $account = $account->where('account_category_id', $mappingAccount->drop_building_category_id);
                }
                if($mappingAccount->drop_building_type_id){
                    $account = $account->where('account_type_id', $mappingAccount->drop_building_type_id);
                }
                if($mappingAccount->drop_building_subtype_id){
                    $account = $account->where('account_subtype_id', $mappingAccount->drop_building_subtype_id);
                }
                $account = $account->first();
                if($account) {
                    $journalEntries = JournalEntries::where(['account_id' => $orgMappingAccount->account_id,
                        'organization_id' =>  $orgMappingAccount->organization_id,
                        'display_entry' ,true])
                        ->whereHas('journal', function ($query) {
                            $query->where('transaction_type', '!=', 'Opening Balance');
                            $query->whereNull('deleted_at');
                        })->get();
                    if(count($journalEntries) > 0){
                        foreach ($journalEntries as $entry){
                            $entry->update(['account_id' => $account->id]);
                        }
                    }
                    $journalDetails = JournalDetails::where(['account_id' => $orgMappingAccount->account_id,
                        'organization_id' =>  $orgMappingAccount->organization_id,
                        'display_entry' => true])
                        ->whereHas('journal', function ($query) {
                            $query->where('transaction_type', '!=', 'Opening Balance');
                            $query->whereNull('deleted_at');
                        })->get();
                    if(count($journalDetails) > 0){
                        foreach ($journalDetails as $detail){
                            $detail->update(['account_id' => $account->id]);
                        }
                    }
                    $orgMappingAccount->update([
                        'category_id' => $account->account_category_id,
                        'type_id' => $account->account_type_id ,
                        'subtype_id' => $account->account_subtype_id ,
                        'admin_account_id' => $adminAccountMapping->admin_account_id,
                        'mapping_account_id' => $mappingAccount->id,
                        'account_id' => $account->id
                    ]);
                }
            }
        }
        DB::commit();
    }
}
