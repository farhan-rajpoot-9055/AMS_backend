@php $symbol = $advancePayment->currency->symbol @endphp
@php     $no = $advancePayment->payment_no @endphp
<p>Hi {{$advancePayment->customer->display_name}},</p>
<p>We have successfully received your payment. Please view the payment confirmation attached with this email.</p>
<p>A summary of the payment is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
{{--<h5>Invoice No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$advancePayment->invoice->invoice_no}}</h5>--}}
<h5>Payment No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$no}}</h5>
<h5>Payment Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{date('F d, Y', strtotime($advancePayment->payment_date))}}</h5>
<h5>Payment Mode&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{($advancePayment->payment_mode) ? $advancePayment->payment_mode : 'N/A'}}</h5>
<h5>Reference&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{($advancePayment->reference) ? $advancePayment->reference : 'N/A'}}</h5>
<h5>Total Amount&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$advancePayment->payment}} </b></h5>
<h5>Used Amount&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$advancePayment->payment-$advancePayment->unused_amount}} </b></h5>
<h5>Unused Amount&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$advancePayment->unused_amount}} </b></h5>
<h5>_________________________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$advancePayment->organization->name}}</i></b></h4>
