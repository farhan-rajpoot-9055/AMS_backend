@php $symbol = $bill_payment->currency->symbol @endphp
@php     $no = ($bill_payment->payment_no) ? $bill_payment->payment_no : $bill_payment->advance_payment->payment_no @endphp
<p>Hi {{$bill_payment->bill->vendor->display_name}},</p>
<p>We have successfully received your payment. Please view the payment confirmation attached with this email.</p>
<p>A summary of the invoice payment is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
<h5>Bill No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$bill_payment->bill->bill_no}}</h5>
<h5>Payment No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$no}}</h5>
<h5>Payment Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{date('F d, Y', strtotime($bill_payment->payment_date))}}</h5>
<h5>Payment Mode&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{($bill_payment->payment_mode) ? $bill_payment->payment_mode : 'N/A'}}</h5>
<h5>Reference&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{($bill_payment->reference) ? $bill_payment->reference : 'N/A'}}</h5>
<h5>Bill Amount&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$bill_payment->bill->total}} </b></h5>
<h5>Payment Amount&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$symbol}}{{$bill_payment->payment_made}} </b></h5>
<h5>_________________________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$bill_payment->organization->name}}</i></b></h4>
