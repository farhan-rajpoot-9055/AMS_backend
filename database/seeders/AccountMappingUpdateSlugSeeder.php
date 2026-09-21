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

class AccountMappingUpdateSlugSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::beginTransaction();
        $updateAccountTypes = [
            [
                'old_type' => 'payments received',
                'new_type' => 'payment receipts',
                'old_name' => 'Payments Received account',
                'new_name' => 'Payment Receipts account',
            ]
        ];
        foreach ($updateAccountTypes as $key => $type) {
            echo 'old type is --> '. $type['old_type'];
            $mappingAccount = TypeForAccountMapping::where(['type' => $type['old_type'] ])->first();
            if($mappingAccount){
                echo " found \r\n";
                $mappingAccount->update([
                    'name' => $type['new_name'],
                    'type' => $type['new_type'],
                ]);
                echo " updated successfully \r\n";
            }else{
                echo " not fond \r\n";
            }
        }
        DB::commit();
    }
}
