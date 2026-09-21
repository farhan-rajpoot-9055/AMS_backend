<?php

/**
 * Returns invoice/bill number for next invoice/bill
 *
 * @param string $type
 * @param integer $orgId
 *
 * @return string
 */
function GetPaymentNo($type,$orgId)
{
    $advancePayment = \App\Models\AdvancePayment\AdvancePayment::where(['organization_id' => $orgId])->withTrashed()
        ->where('type', $type)
        ->count();
    if($type == 'invoice'){
        $payment = \App\Models\Invoice\InvoicePaymentRecord::where(['organization_id' => $orgId])->withTrashed()
            ->whereNull('advance_payment_id')
            ->count();
    }else{
        $payment = \App\Models\Bill\BillPaymentRecord::where(['organization_id' => $orgId])->withTrashed()
            ->whereNull('advance_payment_id')->count();
    }

    return ($advancePayment+$payment) + 1;
}