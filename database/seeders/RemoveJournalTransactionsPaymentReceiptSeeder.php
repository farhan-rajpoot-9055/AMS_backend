<?php

namespace Database\Seeders;

use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class RemoveJournalTransactionsPaymentReceiptSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $journalRecords = Journal::whereIn('module_type', ['payment-receipt', 'invoice-payment-credits', 'invoice-payment'])->get();
        foreach($journalRecords as $journalRecord){
            $journalEntriesRecord = JournalEntries::where('journal_id',$journalRecord->id)->forceDelete();
            $journalDetailsRecord = JournalDetails::where('journal_id',$journalRecord->id)->forceDelete();
            $journalRecord->forceDelete();
        }
    }
}
