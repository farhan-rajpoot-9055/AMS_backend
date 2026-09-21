<?php
/*
 * Get Payment Terms days as value
 *
 */
function GetPaymentTermsValueDateRange($start_date, $invoice_term_id,$organizationId=null){
    $userId = request()->get('_current_user')->id;
    $orgPlatForm = GetPlatformTypeById($organizationId);
    $invoiceTerm = \App\Models\Invoice\InvoiceTerm::where('id' ,$invoice_term_id);
    if($orgPlatForm == 'books'){
        $invoiceTerm = $invoiceTerm->whereNull('organization_id');
    }else{
        $invoiceTerm = $invoiceTerm->where('organization_id', $organizationId);
    }

    $invoiceTerm = $invoiceTerm->first();

    if(!$invoiceTerm){
        abort(422, "Payment term not found.");
    }
//    return $invoiceTerm;
    $startDate = date("Y-m-d", strtotime($start_date));

    switch ($invoiceTerm->value) {

        case 'this month':
            return date("Y-m-t", strtotime($startDate));
            break;
        case 'next month':
            return date('Y-m-t', strtotime($startDate. ' + 1 months'));
            break;
        case 'receipt':
            return $startDate;
            break;
        default:
            $date = strtotime($startDate);
            $date = strtotime('+'.$invoiceTerm->value.' day', $date);
            $dueDate = date('Y-m-d', $date);
            return $dueDate;
    }

}

