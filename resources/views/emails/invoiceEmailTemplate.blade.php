<p>Hi {{$invoice->customer->display_name}},</p>
<p>Thank you for doing business with us. Please view  the invoice attached with this email.</p>
<p>A summary of the invoice is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
<h5>Invoice No.&nbsp;&nbsp;:&nbsp;&nbsp;{{$invoice->invoice_no}}</h5>
<h5>Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{date('F d, Y', strtotime($invoice->invoice_date))}}</h5>
<h5>Total&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$invoice->currency_symbol}}{{$invoice->total}} </b></h5>
<h5>_________________________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$invoice->organization->name}}</i></b></h4>
