<?php

namespace Database\Seeders;

use App\Models\Account\ImsBmsAccountsPivot;
use Illuminate\Database\Seeder;

class RemovePivotTableDuplicateEntriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $duplicateEntries = ImsBmsAccountsPivot::select('organization_id', 'ims_account_id', 'bms_account_id')
            ->groupBy('organization_id', 'ims_account_id', 'bms_account_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        if (count($duplicateEntries) > 0) {
            foreach ($duplicateEntries as $entry) {
                $duplicates = ImsBmsAccountsPivot::where('organization_id', $entry->organization_id)
                    ->where('ims_account_id', $entry->ims_account_id)
                    ->where('bms_account_id', $entry->bms_account_id)
                    ->get();

                $isFirst = true;
                foreach ($duplicates as $duplicate) {
                    if ($isFirst) {
                        $isFirst = false;
                        continue;
                    }
                    $duplicate->delete();
                }
            }
        }else{
            echo "No duplicate entries found.\n";
        }


    }
}
