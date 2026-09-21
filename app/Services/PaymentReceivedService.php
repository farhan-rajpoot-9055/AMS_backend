<?php

namespace App\Services;

use App\Mail\MailWithPdfAndFiles;
use App\Services\Role\RoleService;
use App\Services\TableSetting\TableSettingService;
use App\Traits\JournalTrait\InvoicePaymentsJournalTrait;
use App\Traits\SearchContactTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\AdvancePayment\PaymentRefund;
use App\Models\Attachment;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Contact\ContactPerson;
use App\Models\Currency\Currency;
use App\Models\Organization\Organization;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Queries\CustomerPaymentsDetailsBasedOnInvoicePayments;
use App\Services\Invoice\InvoicePaymentRecordService;
use DB;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Invoice\Invoice;
use App\Services\Invoice\InvoiceService;
use App\Models\ActivityLog;
use App\Services\Stock\StockService;
use App\Models\SalesOrder\SalesOrder;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class PaymentReceivedService
{
    use SearchContactTrait;
    use InvoicePaymentsJournalTrait;
    private $activityLogService;
    private $checkEmailService;
    private $invoiceService;
//    private $stockService;
    private $customerPayments;
    private $invoicePaymentRecordService;

    /**
     * invoiceService constractor
     */
    public function __construct()
    {
        $this->invoiceService = new InvoiceService;
//        $this->stockService = new StockService;
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
        $this->customerPayments = new CustomerPaymentsDetailsBasedOnInvoicePayments();
        $this->invoicePaymentRecordService = new InvoicePaymentRecordService();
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
     * @param $status
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $resolution
     * @param $contactId
     * @param $start
     * @param $end
     * @param $date_range
     * @param $filter
     * @param $isApplied
     * @return mixed
     */
    public function list($status, $sortBy, $orderBy, $page, $view, $contactId, $search = null, $resolution, $start = null, $end = null, $date_range, $filter, $isApplied)
    {
        $org_id = request()->get('_current_user')->current_organization_id;
        $i =0;
        $tableSetting = with(new TableSettingService())->list('payment-received', $resolution);
        $filterPreference = with(new FilterPreferenceService())->list('payment_reciepts');
        $advancePayment =$this->customerPayments->get(
            request()->_current_user->current_organization_id,
            $status,
            $sortBy,
            $orderBy,
            $page,
            $view,
            $search,
            $contactId,
            $start,
            $end,
            $date_range,
            $filter,
            $isApplied);
        if (isset($status) && $status != null && $status != 'all') {
            $result = $advancePayment[$i];
        }elseif(isset($view) && $view != null){
            $result = $advancePayment['data'];
        }else{
            $result = $advancePayment[$i];
        }
        $showOnboardScreen = Organization::getShowOnboardScreen($org_id, 'payment-receipt');
        return [
            'advancePayments' => $result,
                'table_setting' => $tableSetting,
                'total_applied' =>  $advancePayment['total_applied'],
                'total_applied_amount' => $advancePayment['total_applied_amount'],
                'total_un_applied' =>  $advancePayment['total_un_applied'],
                'total_un_applied_amount' => $advancePayment['total_un_applied_amount'],
                'total_partially_applied' =>  $advancePayment['total_partially_applied'],
                'total_partially_applied_amount' => $advancePayment['total_partially_applied_amount'],
                'filter_preference' => $filterPreference,
                "show_onboard_screen" => $showOnboardScreen
            ];
    }

    /**
     * Returns list of customers
     *
     * @param null $customerId
     * @return mixed
     */
    public function customerList($customerId = null)
    {
        $customers = Contact::select('id', 'company_name', 'display_name', 'contact_type_id')
            ->where('organization_id', request()->get('_current_user')->current_organization_id);
        if(!$customerId) {
            $customers = $customers->where('contact_type_id', 2) // for customers
            ->where('is_active', 1);
        }else{
            $customers = $customers->where('id', $customerId);
        }
        $customers = $customers->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")->get();
        return $customers;
    }

    public function searchCustomerInvoices($customer_id, $start_date, $end_date, $invoiceNo, $status){
        $timeZoneOffset = "+00:01";
        if(!$customer_id){
            abort(400,'customer_id is required for search invoices');
        }
        $invoices = Invoice::select('id','customer_id','invoice_no','status','invoice_date','due_date','total',
            'payment_due','note','currency_id','created_by','organization_id','order_no','created_at')->where('organization_id', request()->_current_user->current_organization_id)
            ->where('customer_id', $customer_id)
            ->whereNotIn('status', ['draft', 'void', 'paid']);
        //get invoice by InvoiceNumber instead of customer
        if(isset($invoiceNo) && $invoiceNo != null){
            $invoices = $invoices->where('invoice_no', 'like', '%'.$invoiceNo.'%');
        }
        if(!$start_date){
            $start_date = date('Y-m-d 00:00:00', strtotime(request()->get('_current_organization')->created_at));
        }
        if(!$end_date){
            $end_date = date('Y-m-d 23:59:59');
        }
        $invoices = $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
            date('Y-m-d 00:00:00', strtotime($start_date)))
            ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                date('Y-m-d 23:59:59', strtotime($end_date)));
        //implementing status on invoices Default status is all
        $timeZoneOffset = "+00:01";
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($status) {
            case 'all':
                break;
            case 'overdue':
                $invoices->where('due_date', '<', $today)
                    ->whereIn('status', ['sent', 'partially paid']);
                break;
            case 'partially paid':
                $invoices->whereIn('status', ['partially paid']);
                break;
            case 'sent':
                $invoices->whereIn('status', ['sent']);
                break;
            default:
                if ($status) {
                    $invoices->where('status', $status);
                }
        }
        $invoices = $invoices->orderBy('invoice_date','asc')->get();
        return $invoices;
    }

    /**
     * get data for advance payment record
     *
     * @param integer $customerId
     * @return array
     */
    public function getAdvancePaymentCreateData($customerId, $sortBy, $orderBy)
    {
        if ($customerId) {
            $customer = Contact::where(['id'=>$customerId,'organization_id' => request()->_current_user->current_organization_id])->first();
            if (!$customer) {
                abort(422, 'Customer does not exist');
            }
            $invoices = Invoice::select('id','customer_id','invoice_no','status','invoice_date','due_date','total',
                'payment_due','note','currency_id','created_by','organization_id','order_no','created_at')
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->where('customer_id', $customer->id)
                ->whereNotIn('status', ['draft', 'void', 'paid'])
//                ->orderBy($sortBy,$orderBy)
                ->get();
            $dueAmount = 0;
            foreach ($invoices as $inv){
                $dueAmount += $inv->payment_due;
            }
            return [
                'customer_list' => $this->customerList($customer->id),
                'payment_no' => AdvancePayment::getNextPaymentNo(request()->_current_user->current_organization_id,'invoice'),
                'invoices' => $invoices,
                'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
                'payment_methods' => with(new PaymentModeService())->list(false),
                'received_full_amount' => $dueAmount,
            ];
        } else {
            return [
                'customer_list' => [],
                'payment_no' => AdvancePayment::getNextPaymentNo(request()->_current_user->current_organization_id,'invoice'),
                'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
                'payment_methods' => with(new PaymentModeService())->list(false),
                'invoices' => [],
                'received_full_amount' => 0
            ];
        }
    }

    /**
     * store advance invoice payment record
     *
     * @param array $data
     * @return array
     */
    public function storeInvoiceAdvancePayment($data){
        $organizationId = request()->_current_user->current_organization_id;
        $consumedAmount = 0;
        $advancePayment = [];
        if(isset($data['invoices']) && count($data['invoices']) > 0){
            $err = [];
            $consumedAmount = array_sum(array_column($data['invoices'],'payment'));

            foreach ($data['invoices'] as $key=>$inv){
                $invoice = Invoice::where('id',$inv['invoice_id'])->first();
                if($invoice){
                    if($data['invoices'][$key]['payment'] > $invoice->payment_due){
                        $err[] = $invoice->invoice_no;
                    }
                }
            }
            if(count($err) > 0){
                $errList = implode(',', $err);
                abort(422,'Invoice payment in ' .$errList. ' cannot be greater than due payment');
            }
        }
        if($consumedAmount > $data['payment']){
            abort(404, 'Applied payment on invoice is greater than Payment total.');
        }
        $paymentDate = null;
        if(isset($data['payment_date']) && $data['payment_date']) {
            $paymentDate = Carbon::parse($data['payment_date'])->now();
        }
        $contact = null;
        if(isset($data['customer_id']) && $data['customer_id']) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }
        if(!$contact){
            abort(403,'Customer not exist');
        }
        $paymentNo = $data['payment_no'];
        $count = AdvancePayment::withTrashed()->where(["payment_no"=>$paymentNo,"organization_id"=>$organizationId])->exists();
        if($count){
            // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
            //abort(422, 'Blocked due to some Illegal Operation');
            $paymentNo = AdvancePayment::getNextPaymentNo($organizationId,'invoice');
        }

        DB::beginTransaction();
        // save advance payment here
        $advancePayment = AdvancePayment::create([
            'customer_id' => $data['customer_id'],
            'payment_no'  => $paymentNo,
            //'payment_date' => $data['payment_date'],
            //'payment_date' => date('Y-m-d',strtotime($data[ 'payment_date'])).' '.date('H:i:s'),
            //for books only
            'payment_date' => $paymentDate,
            'payment' => $data['payment'],
            'payment_mode' => $data['payment_mode'],
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'note' => isset($data['note']) ? $data['note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : '',
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'status' => 'open',
            'type' => 'invoice',
            'platform_type' => config('app.platform_type'),
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->_current_user->current_organization_id
        ]);

        if($advancePayment){
            $count = AdvancePayment::where(["payment_no" => $advancePayment->payment_no, "organization_id" => $advancePayment->organization_id])->count();
            if($count > 1){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $advancePayment->update(['payment_no' => GetPaymentNo('invoice',request()->_current_user->current_organization_id)]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        $invoicePayments = [];
        $paymentUsed = 0;
        $invNo = null;
        $totalInvoices = count($data['invoices']);
//        $i = 0;
        // foreach loop for add payment in invoices
        if(isset($data['invoices']) && count($data['invoices']) > 0){
            foreach($data['invoices'] as $inv){
                if((isset($inv['invoice_id']) && $inv['invoice_id']) && (isset($inv['payment']) && $inv['payment'] > 0)){
                    $invoice = Invoice::where(['organization_id'=>request()->_current_user->current_organization_id, 'id' => $inv['invoice_id']])->first();
                    if(!$invoice){
                        continue;
                    }
//                    if($inv['payment'] <= $invoice->payment_due){
                        $saveInv['invoice_id'] = $inv['invoice_id'];
                        $saveInv['payment_date'] = $advancePayment->payment_date;
                        $saveInv['payment_mode'] = $advancePayment->payment_mode;
                        $saveInv['payment_made'] = $inv['payment'];
                        $saveInv['advance_payment_id'] = $advancePayment->id;
                        $invoicePayments[] = $this->invoicePaymentRecordService->store($saveInv, $journalEntries = false);
                        $paymentUsed += $inv['payment'];
                        $invNo = ($invNo) ? $invNo. ', '. $invoice->invoice_no : $invoice->invoice_no;
//                        $i++;
//                    }
                }
            }
            if($paymentUsed >= $advancePayment->payment){
            //if($data['used_amount'] == $data['payment']){
                $advancePayment->update(['status' => 'consumed']);
            }
            if($paymentUsed != $data['used_amount']){
                abort(403,'Used Payments total is not equal');
            }
        }
        $symbol = Currency::find(request()->get('_current_organization')->base_currency_id)->symbol;
        $desc = 'Payment of amount  '.$symbol.$advancePayment->payment.' received';
        if($paymentUsed > 0){
            $desc = $desc . ' and ' .$symbol.$paymentUsed. ' were applied for '. $invNo;
        }
        $desc = $desc.'.';
        $this->activityLogService->store(
            'Advance payment created',
            'created',
            $advancePayment->id,
            'advance_payment',
            $desc,
            'AdvancePayment',
            $advancePayment->customer_id);
            $advancePayment['invoices'] = $invoicePayments;
        $this->handleJournalEntry($advancePayment->id,  request()->get('_current_user')->current_organization_id, $advancePayment->customer_id,
            'store', $advancePayment->payment, request()->get('_current_user')->id, $advancePayment, 'payment-receipt', 'Payment Receipt');
        DB::commit();
        $data = ['advance_payment' => $advancePayment, 'invoicePayments' => $invoicePayments];
        $message = 'Payment receipt created successfully.';
//        if($totalInvoices != $i) {
//            $message = $message.' Payment successfully added to invoices. Invoices with payments exceeding the balance due are not affected.';
//        }else if($i == 0 && $totalInvoices > 0){
//            $message = $message.' Cannot add payments to invoices that exceed the balance due.';
//        }
        return ["message" => $message, "data" => $data];
    }

    /**
     * get data for edit advance payment record
     *
     * @param string $payment_no
     * @return array
     */
    public function getAdvancePaymentEditData($payment_no)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where(['payment_no' => $payment_no, 'organization_id' => request()->_current_user->current_organization_id])->first();
        if($invoicePaymentRecord){
            abort(404,'Cannot edit direct invoice payment');
        }
        $advancePayment = AdvancePayment::where(['payment_no'=>$payment_no,'organization_id' => request()->_current_user->current_organization_id])->with('invoice_payments')->first();
        $refunds = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
        $refundAmount = 0;
        if(count($refunds) > 0){
            foreach ($refunds as $r){
                $refundAmount += $r->amount;
            }
        }
        $advancePayment->refund_amount = $refundAmount;
        if(!$advancePayment){
            abort(404,'Customer Payment not found.');
        }
        $customer = Contact::where(['id'=>$advancePayment->customer_id,'organization_id' => request()->_current_user->current_organization_id])->first();
        if (!$customer) {
            abort(422, 'Customer does not exist');
        }
        $paidInvoices2 = [];
        $invoiceIds = [];
        foreach ($advancePayment->invoice_payments as $ip){
            $invoice = Invoice::select('id','customer_id','invoice_no','status','invoice_date','due_date','total',
                'payment_due','note','currency_id','created_by','organization_id','order_no','created_at')->where('organization_id', request()->_current_user->current_organization_id)
                ->where(['customer_id'=>$customer->id,'id'=>$ip->invoice_id])->first();
            $due = in_array($ip->invoice_id,$invoiceIds) ? $ip->payment_made : $invoice->payment_due+$ip->payment_made;
            $invoiceIds[] = $ip->invoice_id;
            $paidInvoices2[] = [
                'id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'invoice_no' => $invoice->invoice_no,
                'status' => $invoice->status,
                'invoice_date' => $invoice->invoice_date,
                'due_date' => $invoice->due_date,
                'total' => $invoice->total,
                'payment_due' => $due,
                'note' => $invoice->note,
                'currency_id' => $invoice->currency_id,
                'created_by' => $invoice->created_by,
                'organization_id' => $invoice->organization_id,
                'order_no' => $invoice->order_no,
                'created_at' => $invoice->created_at,
                'payment' => $ip->payment_made,
            ];
        }
        /*$paidInvoices2 = Invoice::where('organization_id', request()->_current_user->current_organization_id)
            ->where('customer_id', $customer->id)
            ->whereIn('id', $invoiceIds)
            ->orderBy('invoice_date','desc')
            ->get();*/

        $invoices = Invoice::select('id','customer_id','invoice_no','status','invoice_date','due_date','total',
            'payment_due','note','currency_id','created_by','organization_id','order_no','created_at')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['draft', 'void', 'paid'])
            ->whereNotIn('id', $invoiceIds)
            ->orderBy('invoice_date','desc')
            ->get();
        //$invoices = $invoices->merge((object)$paidInvoices2);
        $invoices = $invoices->toArray();
        $invoices = array_merge($invoices,$paidInvoices2);
        $keys = array_column($invoices, 'invoice_date');
        array_multisort($keys, SORT_ASC, $invoices);
        $dueAmount = 0;
        foreach ($invoices as $inv){
            $dueAmount += $inv['payment_due'];
        }
        return [
            'advance_payment' => $advancePayment,
            'payment_no' => $advancePayment->payment_no,
            'customer_list' => $this->customerList($advancePayment->customer_id),
            'invoices' => $invoices,
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'payment_methods' => with(new PaymentModeService())->list(false),
            'received_full_amount' => $dueAmount
        ];
    }

    /**
     * update advance invoice payment record
     *
     * @param array $data
     * @param integer $id
     * @return array
     */
    public function updateAdvancePayment($data,$id)
    {
        $advancePayment = [];
        $consumedAmount = 0;
        if(isset($data['invoices']) && count($data['invoices']) > 0){
            $err = [];
            $consumedAmount = array_sum(array_column($data['invoices'],'payment'));
            $payloadInvoices = $data['invoices'];
            $invData = $this->getAdvancePaymentEditData($data['payment_no'])['invoices'];
            $invoiceDueMap = [];
            foreach ($invData as $inv) {
                $invoiceDueMap[$inv['id']] = $inv['payment_due'];
            }
            foreach ($payloadInvoices as $payloadInvoice) {
                $invoiceId = $payloadInvoice['invoice_id'];
                $paymentAmount = $payloadInvoice['payment'];
                if (isset($invoiceDueMap[$invoiceId])) {
                    if ($paymentAmount > $invoiceDueMap[$invoiceId]) {
                        $invoiceNo = Invoice::where('id', $invoiceId)->value('invoice_no');
                        $err[] = $invoiceNo;
                    }
                }
            }

            // If there are any errors, return a 422 response
            if (count($err) > 0) {
                $errList = implode(',', $err);
                abort(422, 'Invoice payment in ' . $errList . ' cannot be greater than due payment');
            }
        }
        if(($consumedAmount+$data['refund_amount']) > $data['payment']){
            //abort(404, 'Applied payment on invoice is greater than Payment total.');
            abort(404, 'Payment amount is lesser than the applied/refunded amount. Please enter a valid amount.');
        }
        $advancePayment = AdvancePayment::where(['id'=>$id,'organization_id' => request()->_current_user->current_organization_id])->with('invoice_payments')->first();
        if(!$advancePayment){
            abort(404,'Customer Payment ID not found.');
        }
        $totalInvoices = count($data['invoices']);
//        $i = 0;
        DB::beginTransaction();
        // save advance payment here
        $advancePayment->update([
            //'payment_date' => $data['payment_date'],
            'payment_date' => date('Y-m-d',strtotime($data[ 'payment_date'])).' '.date('H:i:s'),
            'payment' => $data['payment'],
            'payment_mode' => $data['payment_mode'],
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'note' => isset($data['note']) ? $data['note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : '',
        ]);
        foreach ($advancePayment->invoice_payments as $ip){
            $this->invoicePaymentRecordService->destroy($ip->id);
        }
        $invoicePayments = [];
        $paymentUsed = 0;
        $invNo = null;
        // foreach loop for add payment in invoices
        if(isset($data['invoices']) && count($data['invoices']) > 0){
            foreach($data['invoices'] as $inv) {
                if ((isset($inv['invoice_id']) && $inv['invoice_id']) && (isset($inv['payment']) && $inv['payment'] > 0)) {
                    $invoice = Invoice::where(['organization_id' => request()->_current_user->current_organization_id, 'id' => $inv['invoice_id']])->first();
                    if (!$invoice) {
                        continue;
                    }
                    //echo $inv['invoice_id'] ." ==> ". $inv['payment'] ." ==> ". $invoice->payment_due. "\r\n";
//                    if ($inv['payment'] <= $invoice->payment_due) {
                        //echo "here in if \r\n";
                        $saveInv['invoice_id'] = $inv['invoice_id'];
                        $saveInv['payment_date'] = $advancePayment->payment_date;
                        $saveInv['payment_mode'] = $advancePayment->payment_mode;
                        $saveInv['payment_made'] = $inv['payment'];
                        $saveInv['advance_payment_id'] = $advancePayment->id;
                        $invoicePayments[] = $this->invoicePaymentRecordService->store($saveInv, $journalEntries = false);
                        $paymentUsed += $inv['payment'];
                        $invNo = ($invNo) ? $invNo . ', ' . $invoice->invoice_no : $invoice->invoice_no;
//                        $i++;
//                    }
                }
                if($paymentUsed >= $advancePayment->payment){
                //if($data['used_amount'] == $data['payment']){
                    $advancePayment->update(['status' => 'consumed']);
                }
            }
            if($paymentUsed != $data['used_amount']){
                abort(403,'Used Payments total is not equal');
            }
        }
        $symbol = Currency::find($advancePayment->currency_id)->symbol;
        $desc = 'Payment of amount  '.$symbol.$advancePayment->payment.' updated';
        if($paymentUsed > 0){
            $desc = $desc . ' and ' .$symbol.$paymentUsed. ' were applied for '. $invNo;
        }
        $desc = $desc.'.';
        $this->activityLogService->store(
            'Advance Payment updated',
            'updated',
            $advancePayment->id,
            'advance_payment',
            $desc,
            'AdvancePayment',
            $advancePayment->customer_id);
            $advancePayment['invoices'] = $invoicePayments;
                $this->handleJournalEntry($advancePayment->id,  request()->get('_current_user')->current_organization_id, $advancePayment->customer_id,
            'update', $advancePayment->payment, request()->get('_current_user')->id, $advancePayment, 'payment-receipt', 'Payment Receipt');
        
        DB::commit();
        $message = 'Payment receipt updated successfully.';
//        if($totalInvoices != $i) {
//            $message = $message.' Payment successfully added to invoices. Invoices with payments exceeding the balance due are not affected.';
//        }else if($i == 0 && $totalInvoices > 0){
//            $message = $message.' Cannot add payments to invoices that exceed the balance due.';
//        }
        $data = ['advance_payment' => $advancePayment, 'invoicePayments' => $invoicePayments];
        return ["message" => $message, "data" => $data];
    }

    /**
     * Returns the payment received record details
     *
     * @param $payment_no
     * @return mixed
     */
    public function showPaymentReceived($payment_no)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'invoice', 'advance_payment'])
            ->first();

        if($invoicePaymentRecord){
//            for books only
//            $invoicePaymentRecord['attachments']= Attachment::where(['model'=>'invoice_payment', 'subject_id' => $invoicePaymentRecord->id])->get();
            $invoicePaymentRecord->status = 'applied';
            $invoicePaymentRecord->attachments = Attachment::getAttachments( request()->get('_current_user')->current_organization_id,$invoicePaymentRecord->id,'invoice_payment');
            return $invoicePaymentRecord;
        }else{
            $advancePayment = AdvancePayment::where(['payment_no' => $payment_no, 'organization_id' => request()->_current_user->current_organization_id])
                ->with(['invoice_payments'=> function ($query) {
                    $query->with('getInvoice');
                },'currency','customer'])->first();
            if(!$advancePayment){
                abort(404, 'Invalid invoice payment record id.');
            }
            $advancePayment['refunds'] = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
//            for books only
            $advancePayment['attachments'] = Attachment::getAttachments( request()->get('_current_user')->current_organization_id,$advancePayment->id,'advance_payment');
//            $advancePayment['attachments'] = Attachment::where(['model'=>'advance_payment', 'subject_id' => $advancePayment->id])->get();
            return $advancePayment;
        }
    }

    /**
     * PDF Payment Received generate
     *
     * @param string $payment_no
     * @return mixed
     */
    public function pdfPaymentReceived($payment_no)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'invoice',
                'organization',
                'advance_payment'
            ])
            ->first();

        if ($invoicePaymentRecord) {
            if ($invoicePaymentRecord['invoice']['order_no'])
                $salesOrder = SalesOrder::where(['sales_order_no' => $invoicePaymentRecord['invoice']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
            if (isset($salesOrder->id)) {
                $invoicePaymentRecord['sales_order'] = $salesOrder;
            } else {
                $invoicePaymentRecord['sales_order'] = null;
            }

            return \PDF::loadView('new-pdf.invoice-payment-record-pdf', [
                'invoicePaymentRecord' => $invoicePaymentRecord->toArray(),
            ])->download('Payment Received Record');
        }
        else{
            $advancePayment = AdvancePayment::where(['payment_no' => $payment_no, 'organization_id' => request()->_current_user->current_organization_id])
                ->with(['invoice_payments'=> function ($query) {
                    $query->with([
                        'invoice' => function ($query) {
                            $query->with('estimate');
                        }
                    ]);
                },'currency','organization'])->first();
            $advancePayment['refund'] = 0;
            $refunds = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
            if(count($refunds) > 0){
                foreach ($refunds as $r){
                    $advancePayment['refund'] += $r->amount;
                }
            }
            foreach($advancePayment->invoice_payments as $ip){
                if ($ip['invoice']['order_no'])
                    $salesOrder = SalesOrder::where(['sales_order_no' => $ip['invoice']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
                if (isset($salesOrder->id)) {
                    $ip['invoice']['sales_order'] = $salesOrder->toArray();
                } else {
                    $ip['invoice']['sales_order'] = null;
                }
            }
            $advancePayment['customer'] = Contact::where('id',$advancePayment->customer_id)->first()->toArray();
            $advancePaymentbilling_address = ContactAddress::where(['contact_id' => $advancePayment->customer_id, 'address_type' => 'billing'])->first();
            if($advancePaymentbilling_address){
                $advancePayment['billing_address'] = $advancePaymentbilling_address->toArray();
            }else{
                $advancePayment['billing_address'] = array();
            }
            $advancePaymentshipping_address = ContactAddress::where(['contact_id' => $advancePayment->customer_id, 'address_type' => 'shipping'])->first();
            if($advancePaymentshipping_address){
                $advancePayment['shipping_address'] = $advancePaymentshipping_address->toArray();
            }else{
                $advancePayment['shipping_address'] = array();
            }
            //dd($advancePayment->toArray());
            return \PDF::loadView('new-pdf.advance-payment-record-pdf', [
                'advancePayment' => $advancePayment->toArray(),
            ])->download('Payment Received Record');
        }
    }

    /**
     * PDF generate and store
     *
     * @param integer $invoicePaymentRecordId
     * @return mixed
     */
    public function pdfMobile($payment_no)
    {
//        run php artisan storage:link (edited)
        $invoicePaymentRecord = InvoicePaymentRecord::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'invoice',
                'organization',
                'advance_payment'
            ])
            ->first();
        if ($invoicePaymentRecord) {
            if ($invoicePaymentRecord['invoice']['order_no'])
                $salesOrder = SalesOrder::where(['sales_order_no' => $invoicePaymentRecord['invoice']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
            if (isset($salesOrder->id)) {
                $invoicePaymentRecord['sales_order'] = $salesOrder;
            } else {
                $invoicePaymentRecord['sales_order'] = null;
            }

            $pdf = \PDF::loadView('new-pdf.invoice-payment-record-pdf', [
                'invoicePaymentRecord' => $invoicePaymentRecord->toArray(),
            ]);

            $img_name = imagickConversion($pdf, 'Payment no ' . $invoicePaymentRecord['payment_no']);
            return $img_name;
        }else{
            $advancePayment = AdvancePayment::where(['payment_no' => $payment_no, 'organization_id' => request()->_current_user->current_organization_id])
                ->with(['invoice_payments'=> function ($query) {
                    $query->with(['invoice']);
                },'currency','organization'])->first();
            $advancePayment['refund'] = 0;
            $refunds = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
            if(count($refunds) > 0){
                foreach ($refunds as $r){
                    $advancePayment['refund'] += $r->amount;
                }
            }
            foreach($advancePayment->invoice_payments as $ip){
                if ($ip['invoice']['order_no'])
                    $salesOrder = SalesOrder::where(['sales_order_no' => $ip['invoice']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
                if (isset($salesOrder->id)) {
                    $ip['invoice']['sales_order'] = $salesOrder->toArray();
                } else {
                    $ip['invoice']['sales_order'] = null;
                }
            }
            $advancePayment['customer'] = Contact::where('id',$advancePayment->customer_id)->first()->toArray();
            $advancePayment['billing_address'] = ContactAddress::where(['contact_id' => $advancePayment->customer_id, 'address_type' => 'billing'])->first()->toArray();
            $advancePayment['shipping_address'] = ContactAddress::where(['contact_id' => $advancePayment->customer_id, 'address_type' => 'shipping'])->first()->toArray();
            //dd($advancePayment->toArray());
            $pdf =  \PDF::loadView('new-pdf.advance-payment-record-pdf', [
                'advancePayment' => $advancePayment->toArray(),
            ]);
            $img_name = imagickConversion($pdf, 'Payment no ' . $advancePayment['payment_no']);
            return $img_name;

        }

    }
    /**
     * Imagic Jpg Folder Delete Function
     *
     * @param integer $id
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileDelete($id, $folderdate)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('payment_no', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'currency',
                'invoice',
                'organization',
                'advance_payment'
            ])
            ->first();

        if ($invoicePaymentRecord['invoice']['order_no'])
            $salesOrder = SalesOrder::where(['sales_order_no' => $invoicePaymentRecord['invoice']['order_no'], 'organization_id' => request()->_current_user->current_organization_id])->first();
        if (isset($salesOrder->id)) {
            $invoicePaymentRecord['sales_order'] = $salesOrder;
        } else {
            $invoicePaymentRecord['sales_order'] = null;
        }

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'Payment no '.$invoicePaymentRecord['payment_no'].'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }


    /**
     * invoice advance payment record delete
     *
     * @param integer $id
     * @return void
     */
    public function destroyAdvancePayment($id)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where(['payment_no' => $id, 'organization_id' => request()->_current_user->current_organization_id])->first();
        if ($invoicePaymentRecord) {
            $this->invoicePaymentRecordService->destroy($invoicePaymentRecord->id);
        } else {
            $advancePayment = AdvancePayment::where(['payment_no' => $id, 'organization_id' => request()->_current_user->current_organization_id])
                ->with('invoice_payments')->first();
            if (!$advancePayment) {
                abort(422, "Payment record does not exist.");
            }
            $refunds = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
            DB::beginTransaction();
            if(count($refunds) > 0){
                foreach ($refunds as $r){
                    $r->delete();
                }
            }
            foreach ($advancePayment->invoice_payments as $ip) {
                $this->invoicePaymentRecordService->destroy($ip->id);
            }
            $advancePayment->delete();
            $this->handleJournalEntry($advancePayment->id,  request()->get('_current_user')->current_organization_id, $advancePayment->customer_id,
                'delete', null, request()->get('_current_user')->id, null, 'payment-receipt', 'Payment Receipt');
            DB::commit();
        }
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
            $invoicePaymentRecord = InvoicePaymentRecord::where(['payment_no' => $id, 'organization_id' => $orgId])->first();
            if ($invoicePaymentRecord) {

                $this->invoicePaymentRecordService->destroy($invoicePaymentRecord->id);
                $count++;
            } else {
                $advancePayment = AdvancePayment::where(['payment_no' => $id, 'organization_id' => $orgId])
                    ->with('invoice_payments')->first();
                if (!$advancePayment) {
                    continue;
                }

                $refunds = PaymentRefund::where(['advance_payment_id'=>$advancePayment->id,'type'=>'invoice'])->get();
                if(count($refunds) > 0){
                    foreach ($refunds as $r){
                        $r->delete();
                    }
                }
                foreach ($advancePayment->invoice_payments as $ip) {
                    $this->invoicePaymentRecordService->destroy($ip->id);
                }
                $advancePayment->delete();
                $this->handleJournalEntry($advancePayment->id,  request()->get('_current_user')->current_organization_id, $advancePayment->customer_id,
                    'delete', null, request()->get('_current_user')->id, $data, 'payment-receipt', 'Payment Receipt');
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'Cannot delete payment records.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully deleted your selected payment records. Could not delete the rest.'];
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
    public function readyPaymentReceivedMail($payment_no)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('payment_no',$payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'invoice', 'organization', 'advance_payment'])->first();
        if($invoicePaymentRecord){
            $email = $this->readyInvoicePaymentMail($invoicePaymentRecord);
            return[
                'email' => $email['email'],
                'subject' => $email['subject'],
                'body' => $email['body'],
                'defaultFileName' => $email['defaultFileName'],
                'contact_persons' => $email['contact_persons']
            ];
        }
        else{
            $email = $this->readyAdvancePaymentMail($payment_no);
            return[
                'email' => $email['email'],
                'subject' => $email['subject'],
                'body' => $email['body'],
                'defaultFileName' => $email['defaultFileName'],
                'contact_persons' => $email['contact_persons']
            ];
        }
    }

    private function readyInvoicePaymentMail($invoicePaymentRecord){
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
            'subject' => 'Payment Received # '. $no.' from '.$invoicePaymentRecord->organization->name,
            'body' => view('emails.invoicePaymentEmailTemplate')
                ->with(['invoice_payment' => $invoicePaymentRecord])->render(),
            'defaultFileName' => 'PaymentReceived#'.$no,
            'contact_persons' => $contactPersons
        ];
    }

    private function readyAdvancePaymentMail($payment_no){
        $advancePayment = AdvancePayment::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with('currency','organization','customer')
            ->first();
        if (!$advancePayment) {
            abort(422, "PaymentReceived ID not found.");
        }

        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $advancePayment->customer->id)->get();
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        if($advancePayment->customer->email){
            $contactPersons[] = ['id'=>0,'email'=>$advancePayment->customer->email];
        }
        $no = $advancePayment->payment_no;
        return [
            'email' => $advancePayment->customer->email,
            'subject' => 'Payment Received # ' . $no . ' from ' . $advancePayment->organization->name,
            'body' => view('emails.advancePaymentEmailTemplate')
                ->with(['advancePayment' => $advancePayment])->render(),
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
    public function sendPaymentReceivedMail($payment_no, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdfPaymentReceived($payment_no);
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
    public function paymentActivityLog($id,$type,$sortBy, $orderBy)
    {
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $orgId = request()->get('_current_organization')->id;
        if ($type == 'advance') {
            if (!AdvancePayment::find($id)) {
                abort(422, 'Payment Received id not found.');
            }
            // get advance payment activities
            $logs = $this->getAdvancePaymentLogs($id, $timeZoneOffset, $orgId, $sortBy, $orderBy);
        }
        else {
            if (!InvoicePaymentRecord::find($id)) {
                abort(422, 'Payment Received id not found.');
            }
            $logs = $this->getPaymentLogs($id, $timeZoneOffset, $orgId, $sortBy, $orderBy);
        }
        return $logs;
    }

    private function getAdvancePaymentLogs($id, $timeZoneOffset, $orgId, $sortBy, $orderBy){
        $payment = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $id)
            ->where('subject', 'advance_payment')
            ->where('organization_id', $orgId)
            ->orderBy('created_at', 'desc')
            ->get();

        $refundIds = PaymentRefund::withTrashed()
            ->where('advance_payment_id', $id)
            ->where('organization_id', $orgId)
            ->pluck('id')
            ->toArray();
        $refundPaymentActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'payment_refund')
            ->where('organization_id', $orgId)
            ->whereIn('subject_id', $refundIds)
            ->get();
        $activities = $payment->merge($refundPaymentActivities);
        foreach($activities as $key => $index){
            $user = with(new RoleService())->currentUserRoles($index->creator_id);
            $roleName = isset($user->name)?$user->name : null;
            $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
        }
        return array_values(($orderBy == 'desc') ? $activities->sortByDesc($sortBy)->all()
            : $activities->sortBy($sortBy)->all());
    }

    private function getPaymentLogs($id, $timeZoneOffset, $orgId, $sortBy, $orderBy){
        $activities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $id)
            ->where('subject', 'invoice_payment')
            ->where('organization_id', $orgId)
//            ->orderBy('created_at', 'desc')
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
     * update Payment note
     *
     * @param $data
     * @param $payment_no
     */
    public function updatePaymentNote($data, $payment_no)
    {
        $invoicePaymentRecord = InvoicePaymentRecord::where('payment_no', $payment_no)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['currency', 'invoice', 'advance_payment'])
            ->first();

        if($invoicePaymentRecord){
            $paymentReceived = $invoicePaymentRecord;
        }else {
            $advancePayment = AdvancePayment::where(['payment_no' => $payment_no, 'organization_id' => request()->_current_user->current_organization_id])
                ->with(['invoice_payments' => function ($query) {
                    $query->with('getInvoice');
                }, 'currency', 'customer'])->first();
            $paymentReceived = $advancePayment;
        }
        if (!$paymentReceived) {
            abort(404, "There are no Payment Received by this id.");
        }
            $paymentReceived->update(['note' => $data['notes']]);
    }

    /**
     * Get contacts for drop-down
     *
     * @param string $module
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $contactId
     * @param integer $invoiceNo
     * @param boolean $showAll
     * @return mixed
     */
    public function getDropDownContacts($module, $view, $page, $search, $contactId, $invoiceNo,$showAll){
        $orgId = request()->_current_user->current_organization_id;
        return $this->getContacts($view, $search, $contactId,2, $orgId, $module, $invoiceNo,$showAll,$page);
    }

    public function handleJournalEntry($advancePaymentId, $organizationId, $customerId, $action, $amount, $userId, $data, $moduleType, $transactionType)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId, 'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            $journalTrait['status'] = true;
            if ($accountsModulePermission == true) {
                if ($advancePaymentId) {
                    if ($action == 'store') {
                        $journalTrait = $this->InvoicePaymentsStoreJournal($customerId, $organizationId, $amount, $advancePaymentId, $userId, $time_zone,
                            $moduleType, $transactionType, $data);
                    } elseif ($action == 'update') {
                        $journalTrait = $this->InvoicePaymentsUpdateJournal($customerId, $organizationId, $amount, $advancePaymentId, $userId, $time_zone,
                            $moduleType, $transactionType, $data, $journalDataEntry = false);

                    } elseif ($action == 'delete') {
                        $this->InvoicePaymentDeleteJournal($advancePaymentId, $moduleType, $organizationId, $journalDataEntry = true);
                    }
                    if ($journalTrait['status'] == false) {
                        abort(422, $journalTrait['message']);
                    }
                }

            }
        }
    }

    public function createRefundData($payment_no){
        $orgId = request()->get('_current_user')->current_organization_id;
        $advance_payment = AdvancePayment::with('currency')->where(['payment_no' => $payment_no, 'organization_id' => $orgId])->first();
        if(!$advance_payment){
            abort(422,'Payment receipt not found');
        }
        $organization = Organization::where('id',$orgId)->with('baseCurrency')->first();
        $refunded_amount = PaymentRefund::where(['advance_payment_id'=>$advance_payment->id,'organization_id'=>$orgId])->sum('amount');
        $paymentMethods = (new PaymentModeService())->list();
        //return ['creditNote' => $creditNote, 'currency' => $organization->baseCurrency,];
        return ['refunded_amount' => $refunded_amount, 'transaction_no' => $advance_payment->payment_no, 'paymentMethods' => $paymentMethods, 'currency' => $advance_payment->currency];
    }
}
