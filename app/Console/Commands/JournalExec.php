<?php

namespace App\Console\Commands;

use App\Models\Bill\Bill;
use App\Models\Invoice\Invoice;
use App\Models\SalesReturn\CreditNotes;
use App\Services\Bill\BillService;
use App\Services\Invoice\InvoiceService;
use App\Services\SalesReturn\CreditNotesService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class JournalExec extends Command
{
    private $invoiceService;
    private $billService;
    private $cnService;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'journal:execution';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will create journal entries against those resource which had not saved journal records in data base';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->invoiceService = new InvoiceService;
        $this->billService = new BillService;
        $this->cnService = new CreditNotesService;
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {
        $time_start = microtime(true);
        // create invoice journal entries here
        $invoices = Invoice::where('journal_exec',0)->with(['invoiceDetails', 'organization'])->get();
        if(count($invoices) > 0){
            DB::BeginTransaction();
            foreach ($invoices as $inv){
                $invJournal = $this->invoiceService->handleCronJournalEntry($inv->id, $inv->organization_id, $inv, $inv->invoiceDetails,
                    $inv->customer_id, $inv->created_by, $inv->organization->time_zone);
                if($invJournal['status'] == false){
                    echo "journal entry for invoice ".$inv->id." ---> ".$inv->invoice_no." which organization id is ".$inv->organization_id." not created because ".$invJournal['message']." \r\n";
                }else{
                    echo "journal entry for invoice ".$inv->id." ---> ".$inv->invoice_no." which organization id is ".$inv->organization_id." created. \r\n";
                    $inv->update(['journal_exec'=>1]);
                }
            }
            DB::commit();
        }

        // create bill journal entries here
        $bills = Bill::where('journal_exec',0)->with(['billItemDetails', 'organization'])->get();
        if(count($bills) > 0){
            DB::BeginTransaction();
            foreach ($bills as $bill){
              $billJournal = $this->billService->handleCronJournalEntry($bill->id, $bill->organization_id, $bill, $bill->billItemDetails,
                  $bill->vendor_id, $bill->created_by, $bill->organization->time_zone);
                if($billJournal['status'] == false){
                    echo "journal entry for bill ".$bill->id." ---> ".$bill->bill_no. " which organization id is ".$bill->organization_id." not created because a".$billJournal['message']." \r\n";
                }else{
                    echo "journal entry for bill ".$bill->id." ---> ".$bill->bill_no." which organization id is ".$bill->organization_id." created. \r\n";
                    $bill->update(['journal_exec'=>1]);
                }
            }
            DB::commit();
        }

        // create credit note journal entries here
        $creditNotes = CreditNotes::where('journal_exec',0)->with(['creditNoteDetails', 'organization'])->get();
        if(count($creditNotes) > 0){
            DB::BeginTransaction();
            foreach ($creditNotes as $creditNote){
                $invoice = Invoice::where(['id' => $creditNote->invoice_id, 'organization_id' => $creditNote->organization_id])->first();
                $IssueAbleCredits = CreditNotes::where(['invoice_id'=>$creditNote->invoice_id, 'organization_id' => $creditNote->organization_id])->sum('issued_credits');
                $totalIssueAbleCredits =  formatNumber(($invoice->total - $IssueAbleCredits),'price');
                $cnJournal = $this->cnService->handleCronJournalEntry($creditNote->id, $creditNote->organization_id, $creditNote, $creditNote->creditNoteDetails,
                    $creditNote->customer_id, $creditNote->created_by, $creditNote['organization']->time_zone, $totalIssueAbleCredits);
                if($cnJournal['status'] == false){
                    echo "journal entry for credit note ".$creditNote->id." ---> ".$creditNote->credit_note_no." which organization id is ".$creditNote->organization_id." not created because ".$cnJournal['message']." \r\n";
                }else{
                    echo "journal entry for credit note ".$creditNote->id." ---> ".$creditNote->credit_note_no." which organization id is ".$creditNote->organization_id." created. \r\n";
                    $creditNote->update(['journal_exec'=>1]);
                }
            }
            DB::commit();
        }
        $time_end = microtime(true);
        $execution_time = ($time_end - $time_start)/60;
        echo "Total Execution Time:".$execution_time." Mins \r\n";
    }
}
