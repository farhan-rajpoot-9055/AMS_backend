<?php

namespace App\Services\Bill;

use App\Mail\MailWithPdfAndFiles;
use App\Models\ActivityLog;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Attachment;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactPerson;
use App\Models\Currency\Currency;
use Carbon\Carbon;
use App\Models\Item\Item;
use App\Models\Organization\Organization;
use App\Traits\JournalTrait\BillPaymentsJournalTrait;
use App\Models\Store\Store;
use App\Services\EmailCheckService;
use App\Services\PaymentModeService;
use App\Services\Stock\StockService;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class BillPaymentRecordService
{
    use BillPaymentsJournalTrait;
    /**
     * @var
     */
    private $payment;
    private $activityLogService;
    private $checkEmailService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
    }


    /**
     * Returns list of bill payment records
     *
     * @param integer $billId
     * @param  $orderBy
     * @param  $sortBy
     * @return mixed
     */
    public function billPaymentRecordList($billId,$orderBy, $sortBy)
    {
        if (!Bill::doesBillExist($billId)) {
            abort(422, "Bill not found.");
        }
        $billPayments = BillPaymentRecord::where('bill_id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency'])
            ->orderBy($sortBy, $orderBy)
            ->get();
        $billPayments->show_onboard_screen = Organization::getShowOnboardScreen(request()->get('_current_user')->current_organization_id, 'bill_payment_record');    
        return $billPayments;
    }

    /**
     * Returns the bill payment record details
     *
     * @param $billPaymentRecordId
     * @return mixed
     */
    public function show($billPaymentRecordId)
    {
        $billPaymentRecord = BillPaymentRecord::where('id', $billPaymentRecordId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'bill'])
            ->first();

        if (!$billPaymentRecord) {
            abort(404, 'Invalid bill payment record id.');
        }
        $billPaymentRecord->attachments = Attachment::getAttachments( request()->get('_current_user')->current_organization_id,$billPaymentRecordId,'bill_payments');
        return $billPaymentRecord;
    }

    /**
     * Returns data required for bill payment
     *
     * @param integer $billId
     * @return array
     */
    public function billPaymentRecordGetCreateData($billId)
    {
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$bill) {
            abort(422, "Bill not found.");
        }
        if ($bill->getOriginal('status') == 'draft' && $bill->total == 0) {
            abort(422, 'You can not record payment for bills with zero amount.');
        }
        if ($bill->getOriginal('status') == 'void') {
            abort(422, "You can not make payment for void bills.");
        }
        if ($bill->getOriginal('status') == 'paid') {
            abort(422, "Dues for this bill have already been paid.");
        }
        $supplier = Contact::where('id',$bill->vendor_id)->first();
        //$paymentNo = GetPaymentNo('bill',request()->_current_user->current_organization_id);
        $paymentNo = AdvancePayment::getNextPaymentNo(request()->_current_user->current_organization_id,'bill');
        $data = [];
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $data['payment_details'] = $bill;
        $data['payment_methods'] = with(new PaymentModeService())->list(false);
        $data['bill_date'] = $bill->bill_date;
        $data['payment_no'] = $paymentNo;
        $data['payment_details']['display_name'] = $supplier->display_name;
        return $data;
    }

    /**
     * Stores bill payment
     *
     * @param $data
     * @param $billId
     * @return mixed
     */
    public function billPaymentRecordStore($data, $billId)
    {
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$bill) {
            abort(422, "Bill not found.");
        }
        if ($bill->getOriginal('status') == 'draft' && $bill->total == 0) {
            abort(422, 'You can not record payment for bills with zero amount.');
        }
        $paymentDate = null;
        if(isset($data['payment_date']) && $data['payment_date']) {
            $paymentDate = Carbon::parse($data['payment_date'])->now();
        }
        //$paymentNo = GetPaymentNo('bill',request()->_current_user->current_organization_id);
        $paymentNo = AdvancePayment::getNextPaymentNo(request()->_current_user->current_organization_id,'bill');
        checkModuleDate( request()->get('_current_user')->current_organization_id, $billId,date('Y-m-d', strtotime($data['payment_date'])). ' 00:00:00', 'Bill Payment' );
        DB::beginTransaction();
        $this->payment = $billPayment = BillPaymentRecord::create([
            'bill_id' => $billId,
            'payment_made' => $data['payment_made'],
            'payment_date' =>  $data['payment_date'] ,
            'payment_mode' => $data['payment_mode'],
            'payment_no' => isset($data['advance_payment_id']) ? null : $paymentNo,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'note' => isset($data['note']) ? $data['note'] : null,
            'is_active' => isset($data['is_active']) ? $data['is_active'] : 1,
            'advance_payment_id' => isset($data['advance_payment_id']) ? $data['advance_payment_id'] : null,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);
        DB::commit();
        $this->handleJournalEntry($billPayment->id,  request()->get('_current_user')->current_organization_id, $bill->vendor_id,
            'store', $data['payment_made'], request()->get('_current_user')->id);

        return $this->payment;
    }

    /**
     * Deletes a payment
     *
     * @param integer $paymentRecordId
     */
    public function destroy($paymentRecordId)
    {
        $this->payment = BillPaymentRecord::where('id', $paymentRecordId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->payment) {
            abort(422, "Payment not found.");
        }
        DB::beginTransaction();
        $this->payment->delete();
        $this->handleJournalEntry($paymentRecordId,  request()->get('_current_user')->current_organization_id,
            null , 'delete',null, request()->get('_current_user')->id);
        DB::commit();
    }

    /**
     * Logs the activity of bill payment
     *
     * @param BillPaymentRecord $billPaymentRecord
     * @param $bill
     * @param $type
     * @param $description
     */
    public function logActivity(BillPaymentRecord $billPaymentRecord, $bill, $type, $description)
    {
        $title = 'Bill payment ' . $type;
        $subject_id = $billPaymentRecord->id;
        $subject = 'bill payment record';
        $model_name = "BillPaymentRecord";
        $model_key = $bill->vendor_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * Adjust stock accounting quantity when payment is made
     *
     * @param Bill $bill
     */
    private function adjustStock(Bill $bill)
    {
        $billItemDetails = BillItemDetail::where('bill_id', $bill->id)
            ->with(['item', 'purchaseOrderItemDetail'])
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->get();

        foreach ($billItemDetails as $billItem) {
            if ($billItem->item->inventory_type != 'inventory') {
                continue;
            }
            if (isset($billItem->purchaseOrderItemDetail->purchaseOrder->type) &&
                $billItem->purchaseOrderItemDetail->purchaseOrder->type == 'dropship') {
                continue;
            }
            if (!StockService::doesStockExist($billItem->item_id, $billItem->warehouse_id)) {
                StockService::createEmptyStock($billItem->item_id, $billItem->warehouse_id);
            }
            StockService::updateStockQuantity(
                $billItem->item_id,
                $billItem->warehouse_id,
                'increment',
                'accounting',
                $billItem->quantity
            );
            if (!$billItem->purchase_order_item_detail_id) {
                StockService::updateStockQuantity(
                    $billItem->item_id,
                    $billItem->warehouse_id,
                    'increment',
                    'physical',
                    $billItem->quantity
                );
                // update stock on other platforms from here in case of direct bill and payment is received in draft status
                // $checkStore = Store::checkOrganizationStores(request()->get('_current_user')->current_organization_id);
               /*  if($checkStore['wocom']) {
                        $this->woocomService->updateItemStockOnWocom(
                        $billItem->item_id,
                        request()->get('_current_user')->current_organization_id,
                        $billItem->bill_id,
                        null,
                        request()->get('_current_user')->id
                    );
                }
                if($checkStore['shopify']) {
                        $this->shopifyService->updateItemStockOnShopify(
                        $billItem->item_id,
                        request()->get('_current_user')->current_organization_id,
                        $billItem->bill_id,
                        null,
                        request()->get('_current_user')->id
                    );
                }*/
            }
        }
    }

    /**
     * Handles bill payment record created event
     *
     * @param $billPaymentRecord
     */
    public function handleBillPaymentRecordCreated($billPaymentRecord)
    {
        $bill = Bill::where('id', $billPaymentRecord->bill_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        $oldStatus = $bill->getOriginal('status');
        if ($bill->getOriginal('status') == 'draft') {
            $this->adjustStock($bill);
        }
        if (($bill->balance_due - $billPaymentRecord->payment_made) == 0) {
            $bill->update([
                'balance_due' => $bill->balance_due - $billPaymentRecord->payment_made,
                'status' => 'paid'
            ]);
        }
        if (($bill->balance_due - $billPaymentRecord->payment_made) > 0) {
            $bill->update([
                'balance_due' => $bill->balance_due - $billPaymentRecord->payment_made,
                'status' => 'partially paid'
            ]);
        }
        if ($oldStatus == 'draft') {
            with(new BillService())->handleJournalEntry($bill->id,  request()->get('_current_user')->current_organization_id,
                $bill, $bill->vendor_id, request()->get('_current_user')->id,'store',$bill->status);
        }
    }

    /**
     * Handle bill payment record deleted event
     *
     * @param $billPaymentRecord
     */
    public function handleBillPaymentRecordDelete($billPaymentRecord)
    {
        $bill = Bill::where('id', $billPaymentRecord->bill_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (($bill->balance_due + $billPaymentRecord->payment_made) == $bill->total) {
            $bill->update([
                'balance_due' => $bill->balance_due + $billPaymentRecord->payment_made,
                'status' => 'open'
            ]);
        }
        if (($bill->balance_due + $billPaymentRecord->payment_made) < $bill->total) {
            $bill->update([
                'balance_due' => $bill->balance_due + $billPaymentRecord->payment_made,
                'status' => 'partially paid'
            ]);
        }
    }

    /**
     * PDF generate
     *
     * @param integer $billPaymentRecordId
     * @return mixed
     */
    public function pdf($billPaymentRecordId)
    {
        $billPaymentRecord = BillPaymentRecord::where('id', $billPaymentRecordId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'bill' => function ($query) {
                    $query->setEagerLoads([
                        'vendor' => function ($query) {
                            $query->setEagerLoads([
                                'contactAddresses' => function ($query) {
                                    $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                                }
                            ]);
                        }]);
                },
                'organization'
            ])
            ->first();

        if (!$billPaymentRecord) {
            abort(404, 'Invalid bill payment record id.');
        }

        return \PDF::loadView('new-pdf.bill-payment-record-pdf', [
            'billPaymentRecord' => $billPaymentRecord->toArray(),
        ])->download('bill-payment-pdf');
    }

    /**
     * Ready Payment mail
     *
     * @param integer $paymentId
     * @return mixed
     * @throws \Throwable
     */
    public function readyMail($paymentId)
    {
        $billPaymentRecord = BillPaymentRecord::where('id', $paymentId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'bill', 'organization'])
            ->first();


        if (!$billPaymentRecord) {
            abort(422, "Invoice Payment ID not found.");
        }

        $billPaymentRecord->bill->vendor = Contact::find($billPaymentRecord->bill->vendor_id);
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $billPaymentRecord->bill->vendor->id)->get();
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        if($billPaymentRecord->bill->vendor->email){
            $contactPersons[] = ['id'=>0,'email'=>$billPaymentRecord->bill->vendor->email];
        }

        return [
            'email' => $billPaymentRecord->bill->vendor->email,
            'subject' => 'Bill Payment #' . $billPaymentRecord->id . ' from ' . $billPaymentRecord->organization->name,
            'body' => view('emails.billPaymentEmailTemplate')
                ->with(['bill_payment' => $billPaymentRecord])->render(),
            'defaultFileName' => 'BillPayment#' . $billPaymentRecord->id,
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
     * @return string
     */
    public function sendMail($paymentId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $billPaymentRecord = BillPaymentRecord::where('id', $paymentId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'bill', 'organization'])
            ->first();

        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($paymentId);
            $pdfFileName = 'BillPayment#'. $billPaymentRecord->id;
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

    public function handleJournalEntry($billPaymentId, $organizationId, $vendorId, $action, $amount, $userId)
    {
        if (!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId, 'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if ($accountsModulePermission == true) {
                if ($action == 'store') {
                    if ($billPaymentId) {
                        $journalTrait = $this->BillPaymentsStoreJournal($vendorId, $organizationId, $amount, $billPaymentId, $userId, $time_zone);
                        if ($journalTrait['status'] == false) {
                            abort(422, $journalTrait['message']);
                        }
                    }
                } elseif ($action == 'delete') {
                    $this->BillPaymentDeleteJournal($billPaymentId, 'bill-payment', $organizationId);
                }
            }
        }
    }
}