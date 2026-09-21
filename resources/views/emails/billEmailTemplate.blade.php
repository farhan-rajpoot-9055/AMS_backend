<p>Hi {{$bill->vendor->display_name}},</p>
<p>Thank you for doing business with us. Please view  the bill attached with this email.</p>
<p>A summary of the bill is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
<h5>Bill No.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{$bill->bill_no}}</h5>
<h5>Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{date('F d, Y', strtotime($bill->bill_date))}}</h5>
<h5>Due Date&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{date('F d, Y', strtotime($bill->due_date))}}</h5>
<h5>Total&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>{{$bill->currency_symbol}}{{number_format($bill->total,2)}} </b></h5>
<h5>_________________________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$bill->organization->name}}</i></b></h4>
