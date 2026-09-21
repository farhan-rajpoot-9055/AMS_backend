@php $symbol = $organization->baseCurrency->symbol; @endphp
<p>Hi {{$contact->display_name}},</p>
<p>Please view the details of the credit note attached with this email.</p>
<p>A summary of the credit note is also available below for your reference: </p>
<h5>______________________________________</h5>
<h5>Credit Note No.&nbsp;&nbsp;&nbsp;&nbsp; :&nbsp;&nbsp;&nbsp;{{$creditNote->creditNote->credit_note_no}}</h5>
<h5>Credit Note Date &nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;{{date('F d, Y', strtotime($creditNote->creditNote->credit_note_date))}}</h5>
<h5>Total Invoice &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;<b>{!! htmlentities($symbol) !!}{{number_format($creditNote->total,2)}}</b></h5>
<h5>Total Deductions&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;<b>{!! htmlentities($symbol) !!}{{number_format($creditNote->creditNote->deductions,2)}}</b></h5>
<h5>Total Credits &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;&nbsp;&nbsp;<b>{!! htmlentities($symbol) !!}{{number_format($creditNote->creditNote->issued_credits,2)}}</b></h5>
<h5>______________________________________</h5>
<h5>&nbsp;</h5>
<p>Regards,</p>
<h4><b><i>{{$organization->name}}</i></b></h4>
