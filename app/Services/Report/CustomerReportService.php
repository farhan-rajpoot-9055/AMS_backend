<?php

namespace App\Services\Report;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Contact\Contact;
use App\Models\Currency\Currency;
use App\Models\Invoice\Invoice;
use App\Models\Organization\Organization;
use App\Models\SalesReturn\CreditNotes;
use App\Queries\CustomerPaymentsDetailsBasedOnInvoicePayments;
use Illuminate\Support\Facades\DB;

class CustomerReportService extends BaseReportService
{
    private $customerPayments;

    /**
     * InventoryReportService constructor.
     *
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $date_range
     * @param $start
     * @param $end
     * @param $warehouseId
     * @param $contactId
     * @param $status
     * @param $item
     * @param $items
     * @param $type
     */
    public function __construct($sortBy, $orderBy, $view, $page, $date_range,$start, $end, $warehouseId, $status, $contactId, $item, $items,$type)
    {
        parent::__construct($sortBy, $orderBy, $view, $page, $date_range,$start, $start, $warehouseId, $status, $contactId, $item, $items,$type);
        $this->customerPayments = new CustomerPaymentsDetailsBasedOnInvoicePayments();
    }


    /**
     * Returns the customer balance report
     *
     * @param $type
     * @return array
     */
    public function getCustomerBalanceReport($type = null)
    {

        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $this->view = $this->view ?: 20;
        $customers = Contact::select('id','display_name')->where('contacts.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('contacts.deleted_at')->where('contact_type_id', 2)->orderBy($this->sortBy,$this->orderBy);
        if($this->contactId != 'all'){
            $customers = $customers->where('id',  $this->contactId);
        }
        $customers = ($type == 'pdf')? $customers->get() :$customers->paginate($this->view);
        $custoemrReportData = [];
        $finalTotal = 0;
        $finalCreditNote = 0;
        $finalAdvancePayment = 0;
        $finalUnusedBalance = 0;
        if( $this->type == null){
            foreach ($customers as $key=>$customer){
                // get all customers invoices here
                $invoiceBalance = Invoice::where(['customer_id'=>$customer->id ,
                    'organization_id' => request()->get('_current_user')->current_organization_id])
                    ->where('status' ,'!=', 'draft');
                if ($dateRange['start'] === $dateRange['end']) {
                    $invoiceBalance->whereDate('invoice_date', $dateRange['start']);
                } else {
                    $invoiceBalance->whereBetween('invoice_date',[$dateRange['start'], $dateRange['end']]);
                }
                $invoiceBalance = $invoiceBalance->sum('payment_due');
                $creditNoteBalance = CreditNotes::where(['customer_id'=>$customer->id ,
                    'organization_id' => request()->get('_current_user')->current_organization_id])
                    ->where('status' ,'!=', 'draft');
                if ($dateRange['start'] === $dateRange['end']) {
                    $creditNoteBalance->whereDate('credit_note_date', $dateRange['start']);
                } else {
                    $creditNoteBalance->whereBetween('credit_note_date',[$dateRange['start'], $dateRange['end']]);
                }
                $creditNoteBalance = $creditNoteBalance->sum('issued_credits');

                $advancePayment = $this->customerPayments->get(
                    request()->_current_user->current_organization_id,
                    $this->status,
                    $this->sortBy,
                    $this->orderBy,
                    $this->page,
                    $this->view,
                    null,
                    $customer->id,
                    $dateRange['start'],
                    $dateRange['end'],
                    $this->date_range,
                    'all',
                    true,
                    false);
                $advancePaymentBalance = 0;
                foreach ($advancePayment['data'] as $advKey=>$advance){
                    $advancePaymentBalance += $advancePayment['data'][$advKey]->unused_amount;
                }
                $customers[$key]->receivables = $invoiceBalance;
                $customers[$key]->credit_note_balance = $creditNoteBalance;
                $customers[$key]->advance_payment_balance = $advancePaymentBalance;
                $customers[$key]->unused_balance = $creditNoteBalance + $advancePaymentBalance;
                $customers[$key]->total_balance = $invoiceBalance - ($creditNoteBalance + $advancePaymentBalance);
                $finalTotal += $invoiceBalance - ($creditNoteBalance + $advancePaymentBalance);
                $finalCreditNote +=$creditNoteBalance;
                $finalAdvancePayment +=$advancePaymentBalance;
                $finalUnusedBalance +=$creditNoteBalance + $advancePaymentBalance;
            }
        }


        if(isset($this->type) && $this->type != null){
            if($this->view == 0){
                $this->view = 1000;
            }
            switch($this->type ){

                case  'invoice':
                    $invoices = $this->getInvoices($this->contactId ,$dateRange['start'], $dateRange['end']);
                    return $invoices;
                    break;

                case 'credit_notes':
                    $creditNotes = $this->getCreditNotes($this->contactId ,$dateRange['start'], $dateRange['end']);
                    return $creditNotes;
                    break;

                case 'payments':
                    $payments = $this->getPayments($this->contactId ,$dateRange['start'], $dateRange['end']);
                    return $payments;
                    break;

                case 'all':
                    $allRecord = $this->getAllRecord($this->contactId ,$dateRange['start'], $dateRange['end']);
                    return $allRecord;
                    break;
            }
        }
        if($type == 'pdf'){
            $customers = ($this->view) ? GetCustomPagination($customers->toArray(), $this->page, $this->view) : $customers;
        }
        return [
            'data' => $customers,
            'final_total' => $finalTotal,
            'final_credit_note' => $finalCreditNote,
            'final_advance_payment' => $finalAdvancePayment,
            'final_unused_amount' => $finalUnusedBalance,
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
        ];
    }

    /**
     * Returns the customer balance report pdf
     *
     * @return mixed
     */
    public function getCustomerBalanceReportPdf()
    {

        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $customerBalanceReport = $this->getCustomerBalanceReport('pdf');
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.customer-balance-report-pdf',
            [
                'result' =>
                    [
                        $customerBalanceReport['data'],
                        [
                            'final_total' => $customerBalanceReport['final_total'],
                            'final_credit_note' => $customerBalanceReport['final_credit_note'],
                            'final_advance_payment' => $customerBalanceReport['final_advance_payment'],
                            'final_unused_amount' => $customerBalanceReport['final_unused_amount']
                        ],
                        $organization,
                        //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                        $startingDate,
                        //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                        $endingDate,
                        $currency
                    ]
            ]
        )->stream();
    }

    public function getInvoices($contactId,$start,$end){
        $invoices = Invoice::where(['customer_id'=>$contactId,
            'organization_id' => request()->get('_current_user')->current_organization_id])
            ->where('status' ,'!=', 'draft')
            ->select(
                'id', 'status','customer_id','display_name', 'due_date',
                DB::raw('(invoice_no) AS transaction_no'),
                DB::raw('(invoice_date) AS transaction_date'),
                DB::raw('(payment_due) AS balance'),
                DB::raw('(total) AS total_balance')
            );
        if ($start === $end) {
            $invoices->whereDate('invoice_date', $start);
        } else {
            $invoices->whereBetween('invoice_date',[$start,$end]);
        }
        $invoices = $invoices->get();
        foreach ($invoices as $invKey=>$invoice){
            $invoices[$invKey]->transaction_type = 'invoice';
        }
        return $invoices;
    }
    public function getCreditNotes($contactId,$start,$end){
        $creditNotes = CreditNotes::where(['customer_id'=>$contactId,
            'organization_id' => request()->get('_current_user')->current_organization_id])
            ->where('status' ,'!=', 'draft')
            ->select(
                'id', 'status',
                DB::raw('(credit_note_no) AS transaction_no'),
                DB::raw('(credit_note_date) AS transaction_date'),
                DB::raw('(issued_credits) AS total_balance')
            );
        if ($start === $end) {
            $creditNotes->whereDate('credit_note_date', $start);
        } else {
            $creditNotes->whereBetween('credit_note_date',[$start,$end]);
        }
        $creditNotes = $creditNotes->get();
        foreach ($creditNotes as $cnKey=>$creditNote){
            $creditNotes[$cnKey]->transaction_type = 'credit notes';
        }
        return $creditNotes;
    }
    public function getPayments($contactId,$start,$end){
        $advance = [];
        $payment = $this->customerPayments->get(
            request()->_current_user->current_organization_id,
            $this->status,
            $this->sortBy,
            $this->orderBy,
            $this->page,
            $this->view,
            null,
            $contactId,
            $start,
            $end,
            $this->date_range,
            'all',
            true,
            false);
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        foreach ($payment['data'] as $payKey=>$advancePayment){
            if($advancePayment->payment_type == 'advance'){
            $payment['data'][$payKey]->transaction_type = 'Customer Payment';
            $payment['data'][$payKey]->transaction_no = $advancePayment->payment_no;
            $payment['data'][$payKey]->transaction_date = $advancePayment->payment_date;
            $payment['data'][$payKey]->balance = $advancePayment->unused_amount;
            $payment['data'][$payKey]->total_balance = $advancePayment->payment_made;
            $payment['data'][$payKey]->symbol =$organization->baseCurrency->symbol; 
            $advance[] = $payment['data'][$payKey];
            }
        }

        return $advance;
    }

    public function getAllRecord($contactId,$start,$end){
        $invoices = $this->getInvoices($contactId ,$start, $end)->toArray();

        $creditNotes = $this->getCreditNotes($contactId ,$start, $end)->toArray();

        $payment = $this->getPayments($contactId ,$start, $end);


        $invAndCN =  array_merge($invoices,$creditNotes);
        $all =   array_merge($invAndCN,$payment) ;

        return $all;
    }
}
