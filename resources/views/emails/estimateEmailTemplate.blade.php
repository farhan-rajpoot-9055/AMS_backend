<p>Hi {{$estimate->display_name}},</p>
<p>Thank you for showing interest in our products. Please view the details of the estimate attached with this email.</p>
<p>A summary of the estimate is also available below for your reference:  </p>
<h5>_________________________________________________</h5>
{{--<h5>From&nbsp;&nbsp;: {{date('F d, Y', strtotime($from))}}&nbsp;&nbsp;  To&nbsp;&nbsp;: {{date('F d, Y', strtotime($to))}}</h5>--}}
{{--<h4>Account Summary</h4>--}}
<h5>Estimate no.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{$estimate['estimate_no']}}</h5>
<h5>Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{date('F d, Y', strtotime($estimate['estimate_date']))}}</h5>
<h5>Expiry Date&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{date('F d, Y', strtotime($estimate['expiry_date']))}}</h5>
<h5>Total&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{$organization->baseCurrency->symbol}}{{$estimate['total']}}</h5>
<h5>_________________________________________________</h5>
<h5></h5>
<p>Regards,</p>
<h4><b><i>{{$organization->name}}</i></b></h4>
