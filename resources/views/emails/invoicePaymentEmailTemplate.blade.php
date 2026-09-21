@php $symbol = $invoice_payment->currency->symbol @endphp
@php     $no = ($invoice_payment->payment_no) ? $invoice_payment->payment_no : $invoice_payment->advance_payment->payment_no @endphp
<p>Hi {{$invoice_payment->invoice->customer->display_name}},</p>
<p>We have successfully received your payment. Please view the payment confirmation attached with this email.</p>
<p>A summary of the invoice payment is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
<h5>Invoice No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$invoice_payment->invoice->invoice_no}}</h5>
<h5>Payment No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$no}}</h5>
<h5>Payment Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{date('F d, Y', strtotime($invoice_payment->payment_date))}}</h5>
<h5>Payment Mode&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{($invoice_payment->payment_mode) ? $invoice_payment->payment_mode : 'N/A'}}</h5>
<h5>Reference&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{($invoice_payment->reference) ? $invoice_payment->reference : 'N/A'}}</h5>
<h5>Invoice Amount&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$invoice_payment->invoice->total}} </b></h5>
<h5>Payment Amount&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$invoice_payment->payment_made}} </b></h5>
<h5>_________________________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$invoice_payment->organization->name}}</i></b></h4>
