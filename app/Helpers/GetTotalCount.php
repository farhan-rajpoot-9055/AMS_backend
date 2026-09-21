<?php

function getTotalStatusCount($baseCurrency, $paymentTotal)
{
    $appliedPayments = [];
    $totalAppliedPaymentAmount = 0;
    $unAppliedPayments = [];
    $totalUnAppliedPaymentAmount = 0;
    $partiallyAppliedPayments = [];
    $totalPartiallyAppliedPaymentAmount = 0;
    $paymentReceived = $paymentTotal->get()->toArray();
    foreach ($paymentReceived as $payment) {
        $total = round($payment['payment_made'],2);
        $remainAmount = round($payment['unused_amount'],2);
        if ($remainAmount == 0) {
            $appliedPayments[] = $payment;
            $totalAppliedPaymentAmount += (float)$payment['payment_made'];
        }
        if ($remainAmount == $total && $total != 0) {
            $unAppliedPayments[] = $payment;
            $totalUnAppliedPaymentAmount += (float)$payment['payment_made'];

        }
        if ($remainAmount < $total && $remainAmount > 0.00) {
            $partiallyAppliedPayments[] = $payment;
            $totalAm = $total;
            $remainingAm = $remainAmount;
            $usedAm = $totalAm - $remainingAm;
            $totalPartiallyAppliedPaymentAmount += $usedAm;
        }
    }


    $totalAppliedPaymentRecord = count($appliedPayments);
    $totalAppliedPaymentRecordAmount = $baseCurrency->symbol.number_format($totalAppliedPaymentAmount,2);
    $totalUnAppliedPaymentRecord = count($unAppliedPayments);
    $totalUnAppliedPaymentRecordAmount = $baseCurrency->symbol.number_format($totalUnAppliedPaymentAmount,2);
    $totalPartiallyAppliedPaymentRecord = count($partiallyAppliedPayments);
    $totalPartiallyAppliedPaymentRecordAmount = $baseCurrency->symbol.number_format($totalPartiallyAppliedPaymentAmount,2);
    return [
        'total_applied' =>  $totalAppliedPaymentRecord,
        'total_applied_amount' => $totalAppliedPaymentRecordAmount,
        'total_un_applied' =>  $totalUnAppliedPaymentRecord,
        'total_un_applied_amount' => $totalUnAppliedPaymentRecordAmount,
        'total_partially_applied' =>  $totalPartiallyAppliedPaymentRecord,
        'total_partially_applied_amount' => $totalPartiallyAppliedPaymentRecordAmount,
    ];
}