<?php

namespace Database\Seeders;

use App\Models\Journal\Journal;
use App\Models\Journal\JournalDetails;
use App\Models\Journal\JournalEntries;
use Illuminate\Database\Seeder;

class UpdateTransactionDateInJournalEntriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $journals = Journal::all();
        foreach ($journals as $key=>$journal){
            echo $journal->id." -----> ".$journal->organization_id. " \r\n";
            $journalEntries = JournalEntries::where(['journal_id'=>$journal->id,'organization_id'=>$journal->organization_id,
            'display_entry', true])->get();
            foreach ($journalEntries as $journalEntry){
                echo "\t".$journalEntry->id." -----> ".$journal->id." -----> ".$journal->organization_id. " \r\n";
                $journalEntry->update(['transaction_date'=>$journal->transaction_date]);
            }
        }
    }
}
