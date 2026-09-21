<?php

namespace App\Queries;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Invoice\InvoicePaymentRecord;
use Illuminate\Support\Facades\DB;

class PaymentReceiveReportQuery
{

    /**
     * Returns the inventory bills and invoices details report
     *
     * @param $orgId
     * @param $status
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $start
     * @param $end
     * @return mixed
     */
    public static function get($orgId, $status, $sortBy, $orderBy, $page, $view, $date_range, $start, $end, $contactId = null)
    {
        $dateRange= [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $today, $start, $end);
        }
        $totalPaidAmount = 0;
        $totalUnusedAmount = 0;
        $invoicePayment = InvoicePaymentRecord::select(
            'invoice_payment_records.invoice_id',
            'invoice_payment_records.payment_made',
            'invoice_payment_records.payment_date',
            'invoice_payment_records.payment_mode',
            'invoice_payment_records.reference',
            'invoice_payment_records.note',
            'invoice_payment_records.is_active as type',
            'invoice_payment_records.advance_payment_id',
            'invoice_payment_records.payment_no',
            'invoice_payment_records.currency_id',
            'invoice_payment_records.created_by',
            'invoice_payment_records.organization_id',
            'invoice_payment_records.deleted_at',
            'invoice_payment_records.created_at',
            'invoices.invoice_no',
            'contacts.display_name')
        ->leftJoin('invoices', 'invoice_payment_records.invoice_id', '=', 'invoices.id')
            ->leftJoin('contacts', 'invoices.customer_id', '=', 'contacts.id')
            ->where('invoice_payment_records.deleted_at', null)
            ->where('invoices.deleted_at', null)
            ->where('invoice_payment_records.advance_payment_id', null)
            ->where('contacts.deleted_at', null)
            ->with('currency')
        ;
        if($orgId != null){
            $invoicePayment = $invoicePayment->where('invoice_payment_records.organization_id', $orgId);
        }
        if($dateRange != null){
            if ($dateRange['start'] === $dateRange['end']) {
                $invoicePayment->whereDate('invoice_payment_records.payment_date', $dateRange['start']);
            } else {
                $invoicePayment->whereBetween('invoice_payment_records.payment_date',[$dateRange['start'], $dateRange['end']]);
            }
        }
        if($contactId != null){
            $invoicePayment = $invoicePayment->where('invoices.customer_id', $contactId);
        }

        $advancePayments = AdvancePayment::select(
            'advance_payments.is_active as invoice_id',
            'advance_payments.payment as payment_made',
            'advance_payments.payment_date',
            'advance_payments.payment_mode',
            'advance_payments.reference',
            'advance_payments.note',
            'advance_payments.type',
            'advance_payments.id as advance_payment_id',
            'advance_payments.payment_no',
            'advance_payments.currency_id',
            'advance_payments.created_by',
            'advance_payments.organization_id',
            'advance_payments.deleted_at',
            'advance_payments.created_at',
            'advance_payments.customer_id as invoice_no',
            'contacts.display_name')
            ->leftJoin('contacts', 'advance_payments.customer_id', '=', 'contacts.id')
            ->where('advance_payments.deleted_at', null)
            ->where('contacts.deleted_at', null)
            ->with('currency')
        ;
        if($orgId != null){
            $advancePayments = $advancePayments->where('advance_payments.organization_id', $orgId);
        }
        if($dateRange != null){
            if ($dateRange['start'] === $dateRange['end']) {
                $advancePayments->whereDate('advance_payments.payment_date', $dateRange['start']);
            } else {
                $advancePayments->whereBetween('advance_payments.payment_date',[$dateRange['start'], $dateRange['end']]);
            }
        }
        if($contactId != null){
            $advancePayments = $advancePayments->where('advance_payments.customer_id', $contactId);
        }
        switch ($status) {
            case 'all':
                //$payments = $invoicePayment->union($advancePayments);
                $payments = $advancePayments->union($invoicePayment);
                break;
            case 'invoice':
                $payments = $invoicePayment;
                break;
            case 'advance':
                $payments = $advancePayments;
                break;
        }
        $allPayments = (clone $payments)->get();
        foreach ($allPayments as $payment){
            $totalPaidAmount+=$payment->payment_made;
            $totalUnusedAmount+=$payment->unused_amount;
        }
        if($sortBy != 'unused_amount'){
            if($sortBy == 'payment_no'){
                $payments->orderBy(DB::raw('cast(payment_no as unsigned)'),$orderBy);
            }else{
                $payments = $payments->orderBy($sortBy,$orderBy);
            }
            //dd($search,$payments->toSql());
            if ($view) {
                $payments = $payments->paginate($view);
            }else{
                $payments =  $payments->get();
            }
        }
        else{
            $paymentData= $payments->get()->toArray();
            $keys = array_column($paymentData, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $paymentData) :
                array_multisort($keys, SORT_ASC, $paymentData);

            $payments =   GetCustomPagination($paymentData, $page, $view);
        }
        return ['data'=>$payments,'totalPaidAmount'=>$totalPaidAmount,'totalUnusedAmount'=>$totalUnusedAmount];
    }

}