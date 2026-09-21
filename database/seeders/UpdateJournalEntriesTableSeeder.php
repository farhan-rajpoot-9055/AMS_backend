<?php

namespace Database\Seeders;

use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use Illuminate\Database\Seeder;

class UpdateJournalEntriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $journals = Journal::all();
        foreach ($journals as $journal) {
            $journalEntries = JournalEntries::where('journal_id' ,$journal->id)
                ->where('display_entry', true)->get();
            $journalDetails = JournalDetails::where('journal_id' ,$journal->id)
                ->where('display_entry',true)->get();
            if(count($journalEntries) > 0){
                    $data = [
                        'module_type' => $journal->module_type,
                        'transaction_type' => $journal->transaction_type
                    ];
                foreach ($journalEntries as $journalEntry){
                    $journalEntry->update($data);
                }
                echo "journal entry updated against journal id ".$journal->id; echo "\r\n";
            }else{
                echo "journal entries not found against journal id ".$journal->id; echo "\r\n";
            }
            if(count($journalDetails) > 0){
                $dataDeatils = [
                    'module_type' => $journal->module_type,
                    'transaction_type' => $journal->transaction_type
                ];
            foreach ($journalDetails as $journalDetail){
                $journalDetail->update($dataDeatils);
            }
            echo "journal detail updated against journal id ".$journal->id; echo "\r\n";
        }else{
            echo "journal details not found against journal id ".$journal->id; echo "\r\n";
        }
            
        }
    }
}
