<?php

namespace App\Services\Invoice;

use App\Mail\MailWithPdfAndFiles;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactPerson;
use App\Models\Item\Item;
use App\Models\Organization\Organization;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
use App\Services\PaymentModeService;
use App\Traits\JournalTrait\InvoicePaymentsJournalTrait;
use App\Traits\GetExchangePriceTrait;
use DB;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Invoice\Invoice;
use App\Services\OrganizationService;
use App\Services\Stock\StockService;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Invoice\InvoiceItemDetail;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class InvoicePaymentRecordService
{
    use InvoicePaymentsJournalTrait;
    use GetExchangePriceTrait;
    private $activityLogService;
    private $checkEmailService;
    private $invoiceService;
    private $stockService;

    /**
     * invoiceService constractor
     */
    public function __construct()
    {
        $this->invoiceService = new InvoiceService;
       $this->stockService = new StockService;
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
    }

    public function logActivity( InvoicePaymentRecord $invoicePaymentRecord, $invoice, $type, $description)
    {
        $title = 'Invoice payment  ' . $type;
        $subject_id = $invoicePaymentRecord->id;
        $subject = 'invoice_payment';
        $model_name = "InvoicePaymentRecord";
        $model_key = $invoice->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }


    /**
     * get data for invoice payment record 
     *
     * @param integer $invoice_id
     * @return array
     */
    public function getCreateData($invoice_id)
    {
        $invoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
                    ->where('id', $invoice_id)
                    ->first();
        if(!$invoice)
        {
            abort(422, 'Invoice does not exist');
        }
        if($invoice->status == 'void')
        {
            abort(422, 'Void invoices cannot record payment');
        }
        if($invoice->status == 'paid')
        {
            abort(422, 'All dues for this invoice is already paid');
        }
        return [
            'invoice' => $invoice,
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'payment_methods' => with(new PaymentModeService())->list(false),
        ];
    }

    /**
     * Returns the invoice payment record details
     *
     * @param $invoicePaymentRecordId
     * @return mixed
     */
    public function show($invoicePaymentRecordId)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('id', $invoicePaymentRecordId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'invoice', 'advance_payment'])
            ->first();

        if (!$invoicePaymentRecord) {
            abort(404, 'Invalid invoice payment record id.');
        }
        return $invoicePaymentRecord;
    }

    /**
     * store invoice payment record
     *
     * @param array $data
     * @return object
     */
    public function store($data, $journalEntries = true)
    {
        $invoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
                    ->find($data['invoice_id']);
        if (!$invoice) {
            abort(422, "Invoice does not exist.");
        }
        if(!isset($data['advance_payment_id']) || $data['advance_payment_id'] == null){
            checkModuleDate( request()->get('_current_user')->current_organization_id, $data['invoice_id'],date('Y-m-d', strtotime($data['payment_date'])). ' 00:00:00', 'Invoice Payment' );
        }
        $paymentNo = GetPaymentNo('invoice',request()->_current_user->current_organization_id);
        DB::beginTransaction();
        if((isset($data['invoice_id']) && $data['invoice_id'] != null) && $invoice->status == 'draft'){
            with(new InvoiceService())->handleJournalEntry($data['invoice_id'], request()->get('_current_user')->current_organization_id, $invoice,
                $invoice->customer_id, request()->get('_current_user')->id,'store','sent');
        }
        $base_payment = $this->gePaymentBasePrice($data[ 'payment_made'], $invoice);
        $invoicePaymentRecord = InvoicePaymentRecord::create([
            'invoice_id' => $data[ 'invoice_id'],
            'payment_date' => $data[ 'payment_date'],
//            'payment_date' => date('Y-m-d',strtotime($data[ 'payment_date'])).' '.date('H:i:s'),
            'payment_mode' => $data[ 'payment_mode'],
            'payment_made' => $base_payment,
            'exchanged_payment_made' => $data['payment_made'],
            'payment_no' => isset($data['advance_payment_id']) ? null : $paymentNo,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'advance_payment_id' => isset($data['advance_payment_id']) ? $data['advance_payment_id'] : null,
            'note' => isset($data['note']) ? $data['note'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' => request()->get('_current_user')->id,
            'platform_type' => config('app.platform_type'),
            'organization_id' => request()->_current_user->current_organization_id
        ]);
       $this->handleStockPaymentRecordCreate($data[ 'invoice_id'],request()->_current_user->current_organization_id);
       $this->invoiceService->handleInvoicePaymentDueForPaymentRecord($data[ 'invoice_id'], 'decrement',$data[ 'payment_made']
           ,request()->_current_user->current_organization_id);
       $this->invoiceService->handleInvoiceStatusForPaymentRecord($data[ 'invoice_id'],request()->_current_user->current_organization_id);
       if($journalEntries == true){
        $this->handleJournalEntry($invoicePaymentRecord->id,  request()->get('_current_user')->current_organization_id, $invoice->customer_id,
        'store', $data['payment_made'], request()->get('_current_user')->id, $invoicePaymentRecord, 'invoice-payment', 'Invoice payment');
       }
        DB::commit();
        return $invoicePaymentRecord;
    }

    /**
     * invoice payment record delete
     *
     * @param integer $id
     * @param string $type
     * @return void
     */
    public function destroy($id,$type =null)
    {
        $invoicePayment = InvoicePaymentRecord::where('id', $id)
        ->where('organization_id', request()->get('_current_user')->current_organization_id)
        ->first();
        if (!$invoicePayment) {
            abort(422, "Invoice payment record does not exist.");
        }
        DB::beginTransaction();
        // change status for advance payment to open. if advance payment is fully consumed,
        // then after delete invoice payment, advance payment status is changed from consumed to open.
        if($invoicePayment->advance_payment_id){
            $advancePayment = AdvancePayment::where(['id'=>$invoicePayment->advance_payment_id,
                'organization_id'=>request()->get('_current_user')->current_organization_id]);
                $advancePayment->first()->update(['status' => 'open']);
                $paymentId = $advancePayment->pluck('id')->first();
                $moduleType = 'payment-receipt';
                $transactionType = 'Invoice Payment via Credits';
        }else{
            $moduleType = 'invoice-payment';
            $transactionType = 'Invoice payment';
            $paymentId = $id;
        }
        InvoicePaymentRecord::find($id)->delete();
        $this->invoiceService->handleInvoicePaymentDueForPaymentRecord($invoicePayment->invoice_id, 'increment',$invoicePayment->payment_made,
            request()->_current_user->current_organization_id);
        $this->invoiceService->handleInvoiceStatusForPaymentRecord($invoicePayment->invoice_id,request()->_current_user->current_organization_id);
        $this->handleJournalEntry($paymentId, request()->get('_current_user')->current_organization_id,
            null , 'delete',null, request()->get('_current_user')->id, null, $moduleType, $transactionType);
        DB::commit();
    }

    public function handleStockPaymentRecordCreate($invoiceId,$organizationId)
    {
        $invoice = Invoice::where('organization_id', $organizationId)
                ->find($invoiceId);  
        if ($invoice->status == 'draft') {
            // $salesOrder = SalesOrder::where('organization_id', $organizationId)
            //     ->where('id', $invoice['sales_order_id'])
            //     ->first();
            $invoiceItemDetail = InvoiceItemDetail::where('organization_id', $organizationId)
                ->where('invoice_id', $invoiceId)
                ->with('item')
                ->get();
            foreach ($invoiceItemDetail as $value) {
                if($value['sales_order_item_detail_id'] && $value->salesOrderItemDetail->dropshipped > 0){
                    continue;
                }
                if($value->item['inventory_type'] == 'inventory') {
                    if (!StockService::doesStockExist($value['item_id'], $value['warehouse_id'])) {
                        StockService::createEmptyStock($value['item_id'], $value['warehouse_id']);
                    }
                    $this->stockService->updateStockQuantity(
                        $value['item_id'],
                        $value['warehouse_id'],
                        'decrement',
                        'accounting',
                        $value['quantity']
                    );
                    if (!$value['sales_order_item_detail_id']) {
                        Item::updateItemAvailableForSaleStock($value['item_id'], $value['quantity'],'decrement');
                        StockService::updateStockQuantity(
                            $value['item_id'],
                            $value['warehouse_id'],
                            'decrement',
                            'physical',
                            $value['quantity']
                        );
                    }
                }
            }
        }
    }

    /**
     * PDF generate
     *
     * @param integer $invoicePaymentRecordId
     * @return mixed
     */
    public function pdf($invoicePaymentRecordId)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('id', $invoicePaymentRecordId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'invoice',
                'organization',
                'advance_payment'
            ])
            ->first();

        if (!$invoicePaymentRecord) {
            abort(404, 'Invalid invoice payment record id.');
        }
        if($invoicePaymentRecord['invoice']['order_no'])
            $salesOrder = SalesOrder::where(['sales_order_no'=>$invoicePaymentRecord['invoice']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
        if(isset($salesOrder->id)){
            $invoicePaymentRecord['sales_order'] = $salesOrder;
        }else{
            $invoicePaymentRecord['sales_order'] = null;
        }

        return \PDF::loadView('new-pdf.invoice-payment-record-pdf', [
            'invoicePaymentRecord' => $invoicePaymentRecord->toArray(),
        ])->download('Payment Received Record');
    }

    /**
     * Ready Payment mail
     *
     * @param integer $paymentId
     * @return mixed
     * @throws \Throwable
     */
    public function readyPaymentMail($paymentId)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('id', $paymentId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'invoice',
                'organization',
                'advance_payment'
            ])
            ->first();

        if (!$invoicePaymentRecord) {
            abort(422, "Invoice Payment ID not found.");
        }

        $invoicePaymentRecord->invoice->customer = Contact::find($invoicePaymentRecord->invoice->customer_id);
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $invoicePaymentRecord->invoice->customer->id)->get();
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        if($invoicePaymentRecord->invoice->customer->email){
            $contactPersons[] = ['id'=>0,'email'=>$invoicePaymentRecord->invoice->customer->email];
        }
        $no = ($invoicePaymentRecord->payment_no) ? $invoicePaymentRecord->payment_no : $invoicePaymentRecord->advance_payment->payment_no;
        return [
            'email' => $invoicePaymentRecord->invoice->customer->email,
            'subject' => 'Payment Received # ' . $no . ' from ' . $invoicePaymentRecord->organization->name,
            'body' => view('emails.invoicePaymentEmailTemplate')
                ->with(['invoice_payment' => $invoicePaymentRecord])->render(),
            'defaultFileName' => 'PaymentReceived#'.$no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $paymentId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @param null|array $defaultFileStatus
     * @return string
     */
    public function sendMail($paymentId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $invoicePaymentRecord = InvoicePaymentRecord::where('id', $paymentId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'invoice',
                'organization',
                'advance_payment'
            ])
            ->first();

        $no = ($invoicePaymentRecord->payment_no) ? $invoicePaymentRecord->payment_no : $invoicePaymentRecord->advance_payment->payment_no;

        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($paymentId);
            $pdfFileName = 'PaymentReceived#' . $no;
        }

        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;
        foreach ($allEmails as $email){
            $emailStatus = $this->checkEmailService->checkEmail($email);
            if($emailStatus['status']) {
                Mail::to($email)->send(new MailWithPdfAndFiles(
                    $subject,
                    $cc ?: [],
                    str_replace(array('\r\n', '\r', '\n', '\t'), '', $body),
                    $pdfFile,
                    $pdfFileName,
                    $files,
                    $organization,
                    false,
                    $replyTo,
                    $from
                ));
            }
        }
        return 'Sent';
    }

    public function handleJournalEntry($invoicePaymentId, $organizationId, $customerId, $action, $amount, $userId, $data, $moduleType, $transactionType)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
        $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
        $time_zone = request()->get('_current_organization')->time_zone;
        if($accountsModulePermission == true){
            if($invoicePaymentId){
                if($action == 'store'){
                    // invoice-payment
                    $journalTrait = $this->InvoicePaymentsStoreJournal($customerId, $organizationId, $amount , $invoicePaymentId, $userId, $time_zone,
                    $moduleType, $transactionType, $data);
                    if($journalTrait['status'] == false){
                        abort(422,$journalTrait['message']);
                    }
                } elseif ($action == 'delete') {
                    if($moduleType == 'payment-receipt'){
                        $journalTrait = $this->InvoicePaymentsUpdateJournal($customerId, $organizationId, $amount , $invoicePaymentId, $userId, $time_zone,
                        $moduleType, $transactionType, $data, $journalDataEntry = false);
                    }
                    if($moduleType == 'invoice-payment'){
                        $journalTrait = $this->InvoicePaymentDeleteJournal($invoicePaymentId, $moduleType, $organizationId, $journalDataEntry = true);
                    }
                }
            }
        }
    }
 }
}
