<?php

namespace App\Traits;

use App\Models\Bill\Bill;
use App\Models\Contact\Contact;
use App\Models\Invoice\Invoice;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditRefund;
use DateTime;

trait TransactionTrait
{
    public function contactTransaction($contactId, $startingDate, $endingDate)
    {
        $result = null;
        $totalCreditSales = null;
        $totalCreditNotes = null;
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $symbol = (request()->get('_current_organization')->baseCurrency->symbol) ?
            request()->get('_current_organization')->baseCurrency->symbol : '$';
        //var_dump($endingDate);
        $tempStartDate = explode(" ", $startingDate);
        $comStartDate = $tempStartDate[0];
        $today = date('Y-m-d');
        $temp = explode(" ", $today);
        $today = $temp[0];
        $tempEndDate = explode(" ", $endingDate);
        $comEndDate = $tempEndDate[0];
        //var_dump($startingDate.'---->'.$today.'---->'.$endingDate);
        //var_dump($comStartDate.'---->'.$today.'---->'.$comEndDate);
        /*$startDate = new DateTime($startingDate);
        //var_dump($startDate->format("Y-m-d").' 00:00:01');
        $startingDate = $startDate->format("Y-m-d").' 00:00:01';
        $endDate = new DateTime($endingDate);
        //var_dump($endDate->format("Y-m-d").' 23:59:59');
        $endingDate = $endDate->format("Y-m-d").' 00:00:01';*/


        $contact = Contact::where('id', $contactId)->first();
        $contactOpeningBalance = isset($contact->opening_balance) ? $contact->opening_balance : 0;

        $previousAmountTotalBeforeToday = 0;

        if ($contact->contact_type_id == 1) {
            // vendor
            $paymentMade = Bill::selectRaw(
            //"bill_payment_records.payment_date as date,
                "CONVERT_TZ(bill_payment_records.payment_date, '+00:00', '$timeZoneOffset') as date,
                'Payment Made' as transaction,
                CONCAT('$symbol',bill_payment_records.payment_made, ' for payment of ', bills.bill_no) as details,
                0 as total,
                payment_made as payments,
                0 as balance,
                bill_payment_records.created_at as created_at"
            )
                ->whereNotIn('bills.status', ['void', 'draft'])
                ->join('bill_payment_records', 'bills.id', '=', 'bill_payment_records.bill_id')
                ->whereNull('bill_payment_records.deleted_at')
                ->where('vendor_id', $contactId)
                ->whereBetween('bill_payment_records.payment_date', [$startingDate, $endingDate]);

            $result = Bill::selectRaw(
            //"bills.bill_date as date,
                "CONVERT_TZ(bills.bill_date, '+00:00', '$timeZoneOffset') as date,
                'Bill' as transaction,
                CONCAT(bills.bill_no, ' - due on ', CONVERT_TZ(bills.due_date, '+00:00', '$timeZoneOffset')) as details,
                total,
                0 as payments,
                0 as balance,
                bills.created_at as created_at"
            )
                ->where('vendor_id', $contactId)
                ->whereNotIn('bills.status', ['void', 'draft'])
                ->whereBetween('bills.bill_date', [$startingDate, $endingDate])
                ->union($paymentMade)
                ->orderBy('date')
                ->orderBy('created_at', 'asc')
                ->get();

            $result = $result->sortBy('created_at');

            $previousPaymentTotal = Bill::join('bill_payment_records', 'bills.id', '=', 'bill_payment_records.bill_id')
                ->whereNull('bill_payment_records.deleted_at')
                ->where('vendor_id', $contactId)
                ->whereNotIn('bills.status', ['void', 'draft'])
                ->where('bill_payment_records.payment_date', '<', $startingDate)
                ->sum('payment_made');

            $previousAmountTotal = Bill::where('vendor_id', $contactId)
                ->whereNotIn('bills.status', ['void', 'draft'])
                ->where('bills.bill_date', '<', $startingDate)
                ->sum('total');

        } else {
            // customer
            $paymentReceived = Invoice::selectRaw(
            //"invoice_payment_records.payment_date as date,
                "CONVERT_TZ(invoice_payment_records.payment_date, '+00:00', '$timeZoneOffset') as date,
                'Payment Received' as transaction,
                CONCAT('$symbol',invoice_payment_records.payment_made, ' for payment of ', invoices.invoice_no) as details,
                0 as total,
                payment_made as payments,
                0 as balance,
                invoice_payment_records.payment_no as invoice_payment_no,
                advance_payments.payment_no as payment_no,
                invoice_payment_records.created_at as created_at"
            )
                ->join('invoice_payment_records', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
                ->leftjoin('advance_payments', 'advance_payments.id', '=', 'invoice_payment_records.advance_payment_id')
                ->whereNull('invoice_payment_records.deleted_at')
                ->where('invoices.customer_id', $contactId)
                ->whereNotIn('invoices.status', ['void', 'draft'])
                ->whereBetween('invoice_payment_records.payment_date', [$startingDate, $endingDate]);

            $creditSale = Invoice::where('customer_id',$contactId)->where('status','!=','draft')
                ->where('status','!=','void')->whereBetween('invoice_date', [$startingDate, $endingDate])->pluck('total')->toArray();
            $totalCreditSales = array_sum($creditSale);
            $creditNote = CreditNotes::where('customer_id',$contactId)->where('status','!=','draft')
                ->where('status','!=','void')->whereBetween('credit_note_date', [$startingDate, $endingDate])->pluck('issued_credits')->toArray();
            $totalCreditNotes = array_sum($creditNote);
            $result = Invoice::selectRaw(
            //"invoices.invoice_date as date,
                "CONVERT_TZ(invoices.invoice_date, '+00:00', '$timeZoneOffset') as date,
                'Invoice' as transaction,
                CONCAT(invoices.invoice_no,' - due on ', CONVERT_TZ(invoices.due_date, '+00:00', '$timeZoneOffset')) as details,
                invoices.total,
                0 as payments,
                0 as balance,
                null as invoice_payment_no,
                null as payment_no,
                invoices.created_at as created_at"
            )
                ->where('customer_id', $contactId)
                ->whereNotIn('invoices.status', ['void', 'draft'])
                ->whereBetween('invoices.invoice_date', [$startingDate, $endingDate])
                ->union($paymentReceived)
                ->orderBy('date')
                ->orderBy('created_at', 'asc')
                ->get();

            $result = $result->sortBy('created_at');

            $previousPaymentTotal = Invoice::join('invoice_payment_records', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
                ->whereNull('invoice_payment_records.deleted_at')
                ->where('customer_id', $contactId)
                ->whereNotIn('invoices.status', ['void', 'draft'])
                ->where('invoice_payment_records.payment_date', '<', $startingDate)
                ->sum('invoice_payment_records.payment_made');

            $creditPayment = Invoice::join('credit_utilize', 'invoices.id', '=', 'credit_utilize.invoice_id')
                ->whereNull('credit_utilize.deleted_at')
                ->where('invoices.customer_id', $contactId)
                ->whereNull('invoices.deleted_at')
                ->whereNotIn('invoices.status', ['void', 'draft'])
                ->where('credit_utilize.credit_utilize_date', '<', $startingDate)
                ->sum('credit_utilize.used_credits');
            $previousPaymentTotal += $creditPayment;

            $previousAmountTotal = Invoice::where('customer_id', $contactId)
                ->whereNull('invoices.deleted_at')
                ->whereNotIn('invoices.status', ['void', 'draft'])
                ->where('invoices.invoice_date', '<', $startingDate)
                ->sum('invoices.total');
        }

        //var_dump($previousPaymentTotal);
        //var_dump($previousAmountTotal);
        //var_dump($previousAmountTotalBeforeToday);
        //$openingBalance = 0;
        $openingBalance = $contactOpeningBalance + ($previousAmountTotal - $previousPaymentTotal);
        $balance = 0;
        $totalAmount = 0;
        $totalPayment = 0;

        $result = $result->toArray();

        array_unshift($result, [
            "date" => $startingDate,
            "transaction" => "***Opening Balance***",
            "details" => "",
            "total" => formatNumber($openingBalance, 'price'),
            "payments" => 0,
            "balance" => 0
        ]);

        $newResult = [];

        foreach ($result as $i) {
            //var_dump($i['total']);
            //echo "<br>";
            if ($i['total'] > 0 && $i['payments'] == 0) {
                $balance = $balance + $i['total'];
                $totalAmount = $totalAmount + $i['total'];
            } else {
                $balance = $balance - $i['payments'];
                $totalPayment = $totalPayment + $i['payments'];
            }
            $i['balance'] = formatNumber($balance, 'price');
            $i['payments'] = formatNumber($i['payments'], 'price');
            $i['total'] = formatNumber($i['total'], 'price');
            $newResult[] = $i;
        }

        /*foreach($newResult as $res){
            var_dump($res['balance']);
            var_dump($res['payments']);
            var_dump($res['total']);
            var_dump($totalAmount);
        }*/
//dd($creditSales);
        return [
            'statement' => $newResult,
            'openingBalance' => formatNumber($openingBalance, 'price'),
            'totalAmount' => formatNumber($totalAmount, 'price'),
            'totalPaid' => formatNumber($totalPayment, 'price'),
            //'totalDue' => formatNumber(($openingBalance + $totalAmount - $totalPayment), 'price')
            'totalDue' => formatNumber(($totalAmount - $totalPayment), 'price'),
            'totalCreditSales'=> formatNumber(($totalCreditSales), 'price'),
            'totalCreditNotes'=> formatNumber(($totalCreditNotes), 'price'),
            'totalCreditNetSales'=> formatNumber(($totalCreditSales - $totalCreditNotes), 'price'),
        ];

    }

}
