<?php

namespace App\Services;

use App\Mail\MailWithPdfAndFiles;
use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Services\Role\RoleService;
use App\Services\TableSetting\TableSettingService;
use App\Traits\SearchContactTrait;
use Illuminate\Support\Facades\File;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\AdvancePayment\PaymentRefund;
use App\Models\Attachment;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Contact\ContactPerson;
use App\Models\Currency\Currency;
use App\Models\Organization\Organization;
use App\Queries\CustomerPaymentsDetailsBasedOnInvoicePayments;
use App\Services\Invoice\InvoicePaymentRecordService;
use App\Traits\JournalTrait\BillPaymentsJournalTrait;
use DB;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Invoice\Invoice;
use App\Services\Invoice\InvoiceService;
use App\Models\ActivityLog;
use App\Services\Stock\StockService;
use App\Models\SalesOrder\SalesOrder;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class BillPaymentReceivedService
{
    use BillPaymentsJournalTrait;
    use SearchContactTrait;
    private $activityLogService;
    private $checkEmailService;
    private $customerPayments;
    /**
     * invoiceService constractor
     */
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
        $this->customerPayments = new CustomerPaymentsDetailsBasedOnInvoicePayments();
    }

    public function logActivity( AdvancePayment $advancePayment, $type, $description)
    {
        $title = 'Advance payment  ' . $type;
        $subject_id = $advancePayment->id;
        $subject = 'advance_payment';
        $model_name = "AdvancePayment";
        $model_key = $advancePayment->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * Payments List
     *
     * @param $filter
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $resolution
     * @param $start
     * @param $end
     * @param $date_range
     * @param $isApplied
     * @param $contactId
     * @return mixed
     */
    public function list($filter, $sortBy, $orderBy, $page, $view, $search = null,
                         $resolution, $start = null, $end = null, $date_range, $isApplied, $contactId)
    {
        $i =0;
        $tableSetting = with(new TableSettingService())->list('bill-payment-received', $resolution);
        $filterPreference = with(new FilterPreferenceService())->list('bill_payments');
        $org_id = request()->_current_user->current_organization_id;
        $showOnboardScreen = Organization::getShowOnboardScreen($org_id, 'bill_payment');
        $advancePayment =$this->customerPayments->getBill(
            request()->_current_user->current_organization_id,
            $filter,
            $sortBy,
            $orderBy,
            $page,
            $view,
            $search,
            $start,
            $end,
            $date_range,
            $isApplied,
            $contactId
        );
        if (isset($status) && $status != null && $status != 'all') {
            $result = $advancePayment[$i];
        }elseif(isset($view) && $view != null){
            $result = $advancePayment['data'];
        }else{
            $result = $advancePayment[$i];
        }
        return [
            'billPayments' => $result,
            'table_setting' => $tableSetting,
            'filter_preference' => $filterPreference,
            "show_onboard_screen" => $showOnboardScreen
//                'total_applied' =>  $advancePayment['total_applied'],
//                'total_applied_amount' => $advancePayment['total_applied_amount'],
//                'total_un_applied' =>  $advancePayment['total_un_applied'],
//                'total_un_applied_amount' => $advancePayment['total_un_applied_amount'],
//                'total_partially_applied' =>  $advancePayment['total_partially_applied'],
//                'total_partially_applied_amount' => $advancePayment['total_partially_applied_amount'],
        ];
    }

    /**
     * Returns the payment received record details
     *
     * @param $payment_no
     * @return mixed
     */
    public function show($payment_no)
    {
        $billPaymentRecord = BillPaymentRecord::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'bill'])
            ->first();

        if($billPaymentRecord){
            $billPaymentRecord->attachments = Attachment::getAttachments( request()->get('_current_user')->current_organization_id,$payment_no,'bill_payments');
            return $billPaymentRecord;
        }else{
            $advancePayment = AdvancePayment::where(['payment_no' => $payment_no, 'organization_id' => request()->_current_user->current_organization_id])
                ->with(['invoice_payments'=> function ($query) {
                    $query->with('getInvoice');
                },'currency','customer'])->first();
            if(!$advancePayment){
                abort(404, 'Invalid Bill payment record id.');
            }
            $advancePayment['attachments'] = Attachment::getAttachments( request()->get('_current_user')->current_organization_id,$payment_no,'advance_payment');
            $advancePayment['refunds'] = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
            return $advancePayment;
        }
    }

    /**
     * PDF Payment Received generate
     *
     * @param string $payment_no
     * @return mixed
     */
    public function pdf($payment_no)
    {
        $billPaymentRecord = BillPaymentRecord::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'bill',
                'organization'
            ])
            ->first();
        if ($billPaymentRecord) {
            if ($billPaymentRecord['bill']['order_no'])
                $purchaseOrder = PurchaseOrder::where(['purchase_order_no' => $billPaymentRecord['bill']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
            if (isset($purchaseOrder->id)) {
                $billPaymentRecord['purchase_order'] = $purchaseOrder;
            } else {
                $billPaymentRecord['purchase_order'] = null;
            }

            return \PDF::loadView('new-pdf.bill-payment-record-pdf', [
                'billPaymentRecord' => $billPaymentRecord->toArray(),
            ])->download('Payment Received Record');
        }
    }

    /**
     * invoice advance payment record delete
     *
     * @param integer $id
     * @return void
     */
    public function destroy($id)
    {
        $billPayment = BillPaymentRecord::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$billPayment) {
            abort(422, "Payment Not Found.");
        }
        DB::beginTransaction();
        $billPayment->delete();
        $this->handleJournalEntry($id, request()->get('_current_user')->current_organization_id, $billPayment->customer_id,
                'delete', null, request()->get('_current_user')->id, null);
        DB::commit();
    }

    /**
     * Bulk Delete Payment Received generate
     *
     * @param array $data
     * @return mixed
     */
    public function bulkDestroy($data){
        DB::beginTransaction();
        $count = 0;
        $orgId = request()->_current_user->current_organization_id;
        foreach ($data['ids'] as $id) {
            $billPaymentRecord = BillPaymentRecord::where(['id' => $id, 'organization_id' => $orgId])->first();

                if ($billPaymentRecord) {
                    $this->destroy($billPaymentRecord->id);
                    $this->handleJournalEntry($id, request()->get('_current_user')->current_organization_id, $billPaymentRecord->customer_id,
                'delete', null, request()->get('_current_user')->id, null);
                    $count++;
                }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'Cannot delete IMS payment records.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully deleted your selected payment records. Could not delete the rest.Or Payments from IMS'];
        }
        return ['message' => 'Successfully deleted all of your selected payment records.'];
    }

    /**
     * Ready Payment Received mail
     *
     * @param integer $payment_no
     * @return mixed
     * @throws \Throwable
     */
    public function readyMail($payment_no)
    {
        $billPaymentRecord = BillPaymentRecord::where('payment_no',$payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'bill', 'organization'])->first();
        if($billPaymentRecord){
            $email = $this->readyBillPaymentMail($billPaymentRecord);
            return[
                'email' => $email['email'],
                'subject' => $email['subject'],
                'body' => $email['body'],
                'defaultFileName' => $email['defaultFileName'],
                'contact_persons' => $email['contact_persons']
            ];
        }
    }

    private function readyBillPaymentMail($billPaymentRecord){
        $billPaymentRecord->bill->vendor = Contact::find($billPaymentRecord->bill->vendor_id);
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $billPaymentRecord->bill->vendor->id)->get();
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        if($billPaymentRecord->bill->vendor->email){
            $contactPersons[] = ['id'=>0,'email'=>$billPaymentRecord->bill->vendor->email];
        }
        $no = ($billPaymentRecord->payment_no) ? $billPaymentRecord->payment_no : $billPaymentRecord->advance_payment->payment_no;
        return [
            'email' => $billPaymentRecord->bill->vendor->email,
            'subject' => 'Payment Received # '. $no.' from '.$billPaymentRecord->organization->name,
            'body' => view('emails.billPaymentEmailTemplate')
                ->with(['bill_payment' => $billPaymentRecord])->render(),
            'defaultFileName' => 'PaymentReceived#'.$no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $payment_no
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @param boolean $defaultFileStatus
     * @return string
     */
    public function sendMail($payment_no, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($payment_no);
            $pdfFileName = 'PaymentReceived#' . $payment_no;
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

    /**
     * Activity log for payment received
     *
     * @param $id
     * @param $type
     * @param $sortBy
     * @param $orderBy
     * @return array
     */
    public function ActivityLog($id,$type,$sortBy, $orderBy)
    {
        $timeZoneOffset = "+00:01";
        $orgId = request()->get('_current_organization')->id;
        if (!BillPaymentRecord::find($id)) {
            abort(422, 'Bill Payment Received id not found.');
        }
        $logs = $this->getPaymentLogs($id, $timeZoneOffset, $orgId, $sortBy, $orderBy);
        return $logs;
    }

    private function getPaymentLogs($id, $timeZoneOffset, $orgId, $sortBy, $orderBy){
        $activities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $id)
            ->where('subject', 'bill payment record')
            ->where('organization_id', $orgId)
            ->orderBy($sortBy, $orderBy)
            ->get();
        foreach($activities as $key => $index){
            $user = with(new RoleService())->currentUserRoles($index->creator_id);
            $roleName = isset($user->name)?$user->name : null;
            $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
        }
        return $activities;
    }

    /**
     * update invoice note
     *
     * @param $data
     * @param $id
     */
    public function updateBillPaymentNote($data, $id)
    {
        $bill = BillPaymentRecord::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$bill) {
            abort(404, "There are no Bill Payment registered by this id.");
        }
        if(isset($data['notes'])){
            $bill->update(['note' => $data['notes']]);
        }
    }

    public function handleJournalEntry($billPaymentId, $organizationId, $customerId, $action, $amount, $userId, $data)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId, 'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            $journalTrait['status'] = true;
            if ($accountsModulePermission == true) {
                if ($billPaymentId) {
                    if ($action == 'delete') {
                        $this->BillPaymentDeleteJournal($billPaymentId, 'bill-payment', $organizationId);
                    }
                }

            }
        }
    }

}
