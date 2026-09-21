<?php

namespace App\Services\SalesReturn;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesReturn\CreditUtilize;
use App\Traits\JournalTrait\InvoicePaymentsJournalTrait;
use App\Services\ActivityLogService;
use App\Services\Invoice\InvoicePaymentRecordService;
use App\Services\Invoice\InvoiceService;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice\Invoice;
use phpDocumesntor\Reflection\Types\Integer;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Journal\JournalDetails;
use App\Models\SalesReturn\CreditNotes;
use Seebiz\SusmmaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class CreditNotesUtilizationService
{
    private $activityLogService;
    use InvoicePaymentsJournalTrait;
    private $invoiceService;
    private $invoicePaymentRecordService;
    /**
     * CreditNotesService constractor
     */
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
        $this->invoiceService = new InvoiceService();
        $this->invoicePaymentRecordService = new InvoicePaymentRecordService();
    }

    /**
     * logs the activity of credit utilize
     *
     * @param CreditUtilize $creditUtilize
     * @param string $type
     * @param string $description
     */
    public function logActivity(CreditUtilize $creditUtilize, $type, $description)
    {
        $title = 'Credit Utilize ' . $type;
        $subject_id = $creditUtilize->id;
        $subject = 'credit_utilize';
        $model_name = 'CreditUtilize';
        $model_key = $creditUtilize->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * get credit utilize create data from invoices
     *
     * @param integer $invoiceId
     * @return mixed
     */
    public function getCreditUtilizeCreateDataFromInvoice($invoiceId){
        $orgId = request()->get('_current_user')->current_organization_id;
        $invoice = Invoice::where(['id'=>$invoiceId,'organization_id'=>$orgId])->first();
        if(!$invoice){
            abort(422, 'Invoice not found.');
        }
        $utilizeAbleCreditNotes = CreditNotes::AllUtilizeableCreditNotes($orgId,$invoice->customer_id);
        $creditNotes = [];
        $index = 0;
        foreach ($utilizeAbleCreditNotes as $key=>$utilizeAbleCreditNote) {
            $creditNotes[$key]['credit_note_id'] = $utilizeAbleCreditNote->id;
            $creditNotes[$key]['advance_payment_id'] = null;
            $creditNotes[$key]['credit_note_date'] = $utilizeAbleCreditNote->credit_note_date;
            $creditNotes[$key]['credit_note_no'] = $utilizeAbleCreditNote->credit_note_no;
            $creditNotes[$key]['status'] = $utilizeAbleCreditNote->status;
            $creditNotes[$key]['issued_credits'] = $utilizeAbleCreditNote->issued_credits;
            $creditNotes[$key]['balance'] = $utilizeAbleCreditNote->balance;
            $creditNotes[$key]['used_credits'] = '';
            $creditNotes[$key]['type'] = 'credit_notes';
            $index = $key;
        }
        $accessPayments = AdvancePayment::CustomerAccessPayments($orgId,$invoice->customer_id);
        foreach ($accessPayments as $key=>$payment) {
            $index++;
            $creditNotes[$index]['credit_note_id'] = null;
            $creditNotes[$index]['advance_payment_id'] = $payment->id;
            $creditNotes[$index]['credit_note_date'] = $payment->payment_date;
            $creditNotes[$index]['credit_note_no'] = $payment->payment_no;
            $creditNotes[$index]['status'] = ($payment->status == 'prtl-applied') ? 'partially applied' : $payment->status;
            $creditNotes[$index]['issued_credits'] = $payment->payment;
            $creditNotes[$index]['balance'] = $payment->unused_amount;
            $creditNotes[$index]['used_credits'] = '';
            $creditNotes[$index]['type'] = 'advance_payment';
        }
        $organization = Organization::where('id',$orgId)->with('baseCurrency')->first();
        $keys = array_column($creditNotes, 'credit_note_date');
        array_multisort($keys, SORT_DESC, $creditNotes);
        return ['creditNotes' => $creditNotes, 'invoice' => $invoice, 'currency' => $organization->baseCurrency];
    }

    /**
     * get credit utilize create data from invoices
     *
     * @param integer $creditNoteId
     * @return mixed
     */
    public function getCreditUtilizeCreateDataFromCreditNote($creditNoteId){
        $creditNote = CreditNotes::where(['id'=>$creditNoteId,'organization_id'=>request()->get('_current_user')->current_organization_id])->first();
        if(!$creditNote){
            abort(422, 'Invoice not found.');
        }
        //$utilizeAbleInvoices = CreditNotes::AllPaymentDueInvoices(request()->get('_current_user')->current_organization_id,$creditNote->customer_id);
        $utilizeAbleInvoices = CreditNotes::AllPaymentDueInvoicesByDate(request()->get('_current_user')->current_organization_id,$creditNote->customer_id);
        //$utilizeAbleInvoicesNew = $utilizeAbleInvoices->sortBy("invoice_date")->all();
        //dd($utilizeAbleInvoicesNew);
        $invoices = [];
        foreach ($utilizeAbleInvoices as $key=>$utilizeAbleInvoice) {
            $invoices[$key]['invoice_id'] = $utilizeAbleInvoice->id;
            $invoices[$key]['invoice_date'] = $utilizeAbleInvoice->invoice_date;
            $invoices[$key]['invoice_no'] = $utilizeAbleInvoice->invoice_no;
            $invoices[$key]['status'] = $utilizeAbleInvoice->status;
            $invoices[$key]['total'] = $utilizeAbleInvoice->total;
            $invoices[$key]['due'] = $utilizeAbleInvoice->payment_due;
            $invoices[$key]['used_credits'] = 0;
            $invoices[$key]['type'] = 'credit_notes';
        }

        $organization = Organization::where('id',request()->get('_current_user')->current_organization_id)->with('baseCurrency')->first();
        return ['creditNote' => $creditNote, 'invoices' => $invoices, 'currency' => $organization->baseCurrency];
    }

    /**
     * create Credit Note utilization from invoice
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $invoice = null;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $invoiceId = isset($data['invoiceId']) ? $data['invoiceId'] : null;
        $creditNoteId = isset($data['creditNoteId']) ? $data['creditNoteId'] : null;
        $appliedCreditNotes = $data['appliedCreditNotes'];
        $amountToCredit = $data['amountToCredit'];
        $invoiceBalanceDue = $data['invoiceBalanceDue'];
        $creditNotesList = $data['creditNotesList'];
        $customerId = null;
        $creditNote = CreditNotes::where(['id'=>$creditNoteId,'organization_id'=>request()->get('_current_user')->current_organization_id])->first();
        if($creditNote){
            if($amountToCredit > $creditNote->balance){
                abort(422, "Amount applied on invoices " .$creditNote->symbol.(int)$amountToCredit." can not be greater than total credits ".$creditNote->symbol.$creditNote->balance);
            }
        }
        if($amountToCredit > $invoiceBalanceDue){
            abort(422, "Amount to Credit can not be greater than invoice due amount");
        }
        if(count($creditNotesList) == 0 || $appliedCreditNotes == 0){
            abort(422, "No credit note found");
        }
        if($invoiceId){
            $invoice = Invoice::where(['organization_id'=>$organizationId, 'id'=>$invoiceId])->first();
            if(!$invoice){
                abort(422, "Invoice not found");
            }
            $customerId = $invoice->customer_id;
        }
        else{
            $creditNote = CreditNotes::where(['organization_id'=>$organizationId, 'id'=>$creditNoteId])->first();
            if(!$creditNote){
                abort(422, "Credit Note not found");
            }
            $customerId = $creditNote->customer_id;
        }

        $creditUtilize = [];
        $creditNoteIds = [];
        DB::beginTransaction();
        if((isset($invoiceId) && $invoiceId != null) && $invoice->status == 'draft'){
            with(new InvoiceService())->handleJournalEntry($invoiceId, request()->get('_current_user')->current_organization_id, $invoice,
                $invoice->customer_id, request()->get('_current_user')->id,'store','sent');
        }
        if(count($creditNotesList) > 0) {
            foreach ($creditNotesList as $key=>$value) {
                if($value['used_credits'] == 0){
                    continue;
                }
                else{
                    if($value['type'] == 'credit_notes'){
                        $invoice = null;
                        $crId = isset($value['credit_note_id']) ? $value['credit_note_id'] : $creditNoteId;
                        $creditNote = CreditNotes::where(['organization_id'=>$organizationId, 'id'=> $crId])->first();
                        if($creditNote->balance == 0 || $value['used_credits'] > $creditNote->balance){
                            abort('422', $creditNote->credit_note_no ." has insufficient balance");
                        }
                        if(!$invoiceId){
                            $invoice = Invoice::where(['organization_id'=>$organizationId, 'id'=> $value['invoice_id']])->first();
                        }
                        $invoice_id = $invoiceId ? $invoiceId : $invoice->id;
                        $creditUtilize = CreditUtilize::create([
                            'invoice_id' => $invoice_id,
                            'credit_note_id' => $creditNote->id,
                            'customer_id' => $customerId,
                            'sales_order_id' => ($creditNote->sale_order_id) ? $creditNote->sale_order_id : null,
                            'used_credits' => $value['used_credits'],
                            'credit_utilize_date' => $data['credit_utilize_date'],
                            'status' => 1,
                            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
                            'currency_id' => request()->get('_current_organization')->base_currency_id,
                            'created_by' => request()->get('_current_user')->id,
                            'organization_id' => $organizationId,
                            'platform_type' => config('app.platform_type'),
                        ]);
                        $this->changeInvoiceStatus($invoice_id, $value['used_credits'], 'decrement');
                        if(!in_array($creditNote->id,$creditNoteIds)){
                            $creditNoteIds[] = $creditNote->id;
                        }
                        $moduleType = 'invoice-payment-credits';
                        $transactionType = 'Invoice Payment via Credits';
                        $this->handleJournalEntry($creditUtilize->id, $organizationId, $customerId, 'store', formatNumber($creditUtilize->used_credits, 'price'), request()->get('_current_user')->id, $creditUtilize, $moduleType, $transactionType);
                    }elseif($value['type'] == 'advance_payment'){
                        $storeAdvancePayment = [];
                        $invId = ($invoiceId) ? $invoiceId : $value['invoice_id'];
                       $storeAdvancePayment = $this->storeAdvancePayment($invId,$organizationId,$value,$data['credit_utilize_date']);
                       $advancePayment = AdvancePayment::where('id', $value['advance_payment_id'])->first();
                        $this->handleJournalEntry($advancePayment->id,  $organizationId, $customerId, 'store', formatNumber($advancePayment->payment, 'price'), request()->get('_current_user')->id, $storeAdvancePayment, 'payment-receipt', 'Invoice Payment via Credits');
                        }
                }
            }
            if(count($creditNoteIds) > 0){
                $this->changeCreditNoteStatus($creditNoteIds);
            }
            
        }
        DB::commit();
        return ['message' => 'Credit Utilize Successfully', 'data' => $creditUtilize];
    }

    public function changeCreditNoteStatus($creditNoteIds){
        $creditNotes = CreditNotes::whereIn('id',$creditNoteIds)->get();
        foreach($creditNotes as $creditNote){
            $creditNoteStatus = $creditNote->status;
            if($creditNote->balance == 0){
                $creditNoteStatus = 'consumed';
            }
            else if($creditNote->balance == $creditNote->issued_credits){
                $creditNoteStatus = 'open';
            }
            else if($creditNote->balance > 0){
                $creditNoteStatus = 'partially applied';
            }
            $creditNote->update([
                'status' =>  $creditNoteStatus
            ]);
        }
    }

    public function changeInvoiceStatus($invoiceId,$amount, $adjustmentType){
        $this->invoicePaymentRecordService->handleStockPaymentRecordCreate($invoiceId,request()->_current_user->current_organization_id);
        $this->invoiceService->handleInvoicePaymentDueForPaymentRecord($invoiceId, $adjustmentType,$amount,request()->_current_user->current_organization_id);
        $this->invoiceService->handleInvoiceStatusForPaymentRecord($invoiceId,request()->_current_user->current_organization_id);
    }

    public function storeAdvancePayment($invId,$orgId,$value,$date){
        $invoicePayments=[];
        $invoice = Invoice::where(['organization_id'=>$orgId, 'id' => $invId])->with('currency')->first();
        $advancePayment = AdvancePayment::where(['organization_id'=>$orgId, 'id' => $value['advance_payment_id']])->first();
        if(!$advancePayment){
            abort(422,'Payment Not Found.');
        }
        $invoicePayment = InvoicePaymentRecord::where(['invoice_id'=>$invoice->id, 'advance_payment_id' => $value['advance_payment_id']])->first();
        //$unusedCredits = $advancePayment->unused_amount-$value['used_credits'];
        if($invoicePayment){
            $totalPayment = $invoicePayment->payment_made+$value['used_credits'];
            if($advancePayment->unused_amount == 0 || $totalPayment > $advancePayment->unused_amount){
                abort('422', 'Payment # '.$advancePayment->payment_no ." has insufficient balance");
            }
            $this->invoicePaymentRecordService->destroy($invoicePayment->id,'pay_via_credits');
            $saveInv['invoice_id'] = $invId;
            $saveInv['payment_date'] = $date;
            $saveInv['payment_mode'] = $advancePayment->payment_mode;
            $saveInv['payment_made'] = $totalPayment;
            $saveInv['advance_payment_id'] = $advancePayment->id;
            $invoicePayments = $this->invoicePaymentRecordService->store($saveInv, $journalEntries = false);
            //$des = $invoice->currency->symbol.$value['used_credits']. ' were applied for '. $invoice->invoice_no.'.';
            $des = 'Invoice payment details modified.';
        }else{
            // add payment with reference of advance payment for specific invoice here
            if($advancePayment->unused_amount == 0 || $value['used_credits'] > $advancePayment->unused_amount){
                abort('422', 'Payment # '.$advancePayment->payment_no ." has insufficient balance");
            }
            $saveInv['invoice_id'] = $invId;
            $saveInv['payment_date'] = $date;
            $saveInv['payment_mode'] = $advancePayment->payment_mode;
            $saveInv['payment_made'] = $value['used_credits'];
            $saveInv['advance_payment_id'] = $advancePayment->id;
            $invoicePayments = $this->invoicePaymentRecordService->store($saveInv, $journalEntries = false);
            $des = $invoice->currency->symbol.$value['used_credits']. ' were applied for '. $invoice->invoice_no.'.';
        }
        if($advancePayment->unused_amount <= 0){
            $advancePayment->update(['status' => 'consumed']);
        }
        $this->activityLogService->store(
            'Advance Payment updated',
            'updated',
            $advancePayment->id,
            'advance_payment',
            $des,
            'AdvancePayment',
            $advancePayment->customer_id);
            return $invoicePayments;
    }

    /**
     * get credit utilize details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $creditNoteUtilize = CreditUtilize::where([
            'organization_id'=>$organizationId,
            'deleted_at'=>null,
            'id'=>$id
        ])->with(['invoice','credit_note'])->first();

        if (!$creditNoteUtilize) {
            abort(422, "Credit Utilize not found.");
        }
        return $creditNoteUtilize;
    }

    /**
     * delete credit utilize
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $creditUtilize = CreditUtilize::where(['id' => $id,'organization_id' => request()->_current_user->current_organization_id])->first();
        if (!$creditUtilize) {
            abort(422, "Credit Utilize not found.");
        }
        $invoiceId = $creditUtilize->invoice_id;
        $amount = $creditUtilize->used_credits;
        $creditNoteIds[] = $creditUtilize->credit_note_id;
        DB::beginTransaction();
        $creditUtilize->delete();
        $this->changeInvoiceStatus($invoiceId, $amount, 'increment');
        $this->changeCreditNoteStatus($creditNoteIds);
        $moduleType = 'invoice-payment-credits';
        $transactionType = 'Invoice Payment via Credits';
        $this->handleJournalEntry($id, request()->get('_current_user')->current_organization_id,
            null , 'delete',null, request()->get('_current_user')->id, null, $moduleType, $transactionType);
        DB::commit();
        return true;
    }

    public function handleJournalEntry($invoiceCreditId, $organizationId, $customerId, $action, $amount, $userId, $data, $moduleType, $transactionType)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
        $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
        $time_zone = request()->get('_current_organization')->time_zone;
        $journalTrait['status'] = true;
        if($accountsModulePermission == true){
            if($invoiceCreditId){
                if($action == 'store'){
                    if($moduleType == 'payment-receipt'){
                        $journalTrait = $this->InvoicePaymentsUpdateJournal($customerId, $organizationId, $amount , $invoiceCreditId, $userId, $time_zone, 
                        $moduleType, $transactionType, $data, $journalDataEntry = false);
                    }
                    if($moduleType == 'invoice-payment-credits'){
                        $journalTrait = $this->InvoicePaymentsStoreJournal($customerId, $organizationId, $amount , $invoiceCreditId, $userId, $time_zone, 
                        $moduleType, $transactionType, $data, $journalDataEntry = true);
                    }
                }elseif($action == 'delete'){
                    if($moduleType == 'payment-receipt'){
                    $journalTrait = $this->InvoicePaymentsUpdateJournal($customerId, $organizationId, $amount , $invoiceCreditId, $userId, $time_zone,
                    $moduleType, $transactionType, $data, $journalDataEntry = false);
                    }
                    if($moduleType == 'invoice-payment-credits'){
                        $journalTrait = $this->InvoicePaymentDeleteJournal($invoiceCreditId, $moduleType, $organizationId, $journalDataEntry = true);
                    } 
                }
                if($journalTrait != null){
                    if($journalTrait['status'] == false){
                        abort(422,$journalTrait['message']);
                    }
                }
            }
          } 
        }
    }

}
