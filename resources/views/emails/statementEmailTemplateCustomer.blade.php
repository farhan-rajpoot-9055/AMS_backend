<p>Hi {{$contact->display_name}},</p>
<p>Thank you for doing business with us. Please view the statement details attached with this email.</p>
<p>A summary of the statement  is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
<h5>From&nbsp;&nbsp;: {{date('F d, Y', strtotime($from))}}&nbsp;&nbsp;  To&nbsp;&nbsp;: {{date('F d, Y', strtotime($to))}}</h5>

<h4>Account Summary</h4>
<h5>Opening balance&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$organization->baseCurrency->symbol}}{{$statement['openingBalance']}}</h5>
<h5>Total credit sales&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$organization->baseCurrency->symbol}}{{$statement['totalCreditSales']}}</h5>
<h5>Total credit notes&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$organization->baseCurrency->symbol}}{{$statement['totalCreditNotes']}}</h5>
<h5>Net credit sales&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;{{$organization->baseCurrency->symbol}}{{$statement['totalCreditNetSales']}}</h5>
<h5>Total payments received&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$organization->baseCurrency->symbol}}{{$statement['totalPaid']}}</b></h5>
<h5>Closing balance&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;<b>{{$organization->baseCurrency->symbol}}{{$statement['totalDue']}}</b></h5>
<h5>_________________________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$organization->name}}</i></b></h4>
