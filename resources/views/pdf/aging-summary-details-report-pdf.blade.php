<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Aging Summary Report Details</title>
    <style>
        @font-face {
            font-family: "Roboto-Bold";
            src: url({{ storage_path('fonts/Roboto-Bold.ttf') }}) format("truetype");
        }
        @font-face {
            font-family: "Roboto-Light";
            src: url({{ storage_path('fonts/Roboto-Light.ttf') }}) format("truetype");
        }
        @font-face {
            font-family: "Roboto-Regular";
            src: url({{ storage_path('fonts/Roboto-Regular.ttf') }}) format("truetype");
        }
        body {
            font-family: 'Roboto-Regular', sans-serif;
            color: #333;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .currency {
            display: inline-block;
            min-width: 80px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #333;
            color: #fff;
            font-weight: bold;

        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .total-row {
            font-weight: bold;
            border-top: 1px solid #ddd;
        }
        .pull-right {
            float: right;
            margin-right: 10px;
            margin-bottom: 5px;
        }
        .pull-left {
            float: left;
            margin-left: 10px;
            margin-bottom: 5px;
        }
        table{
            clear: both;
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
    </style>
</head>
<body>
@php
    $organization = $result[0];
    $agingSummaryDetailsCustomer = $result[1];
    $total = $result[2];
    $dateRange = $result[3];
    $agingBy = $result[4];
    $intervalType = $result[5];
    $numberOfColumns = $result[6];
    $intervalRange = $result[7];
    $showBy = $result[8];
    $selected_interval = $result[9];
    $asOfDate = $result[10];
    $dateRangesIntervals = $result[11];
    $headers = $result[12];
    $sumColumns = $result[13];
    $customerId = $result[14];
    $customerName = $result[15];
    $grandTotal = $result[16];
    $invoicesGrandTotal = $result[17];
    $creditNotesGrandTotal = $result[18];
    $currencySymbol = $result[19];
    // dd($agingSummaryDetailsCustomer[2]['intervals']);
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp

<div class="pull-left">
    @if($organization->logo)
        @if($organization->created_by_platform  == config('app.platformtype_name'))
            <div style="margin-bottom: 15px; overflow: hidden; width: 100px; height: 100px;">
                <img style="width: 100%; height: 100%; object-fit: contain;"
                     src="{{ config('constants.AWS_S3_BUCKET_URL') . $organization->logo }}">
            </div>
        @else
            <div style="margin-bottom: 15px; overflow: hidden; width: 100px; height: 100px;">
                <img style="width: 100%; height: 100%; object-fit: contain;"
                     src="{{ config('constants.AWS_S3_URL_IMS') . $organization->logo  }}">
            </div>
        @endif
    @else
        <div style="margin-bottom: 15px; overflow: hidden; max-width: 250px; height: 100px;">
            <img style="width: 100%; height: 100%; object-fit: contain;"
                 src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
        </div>
    @endif
    <b>{{ 'Organization: '. $organization->name }}</b>
    <h2>AR Aging Details By @if($agingBy == 'invoicedate')
            Invoice
        @elseif($agingBy == 'invoiceduedate')
            Invoice Due
        @endif Date</h2>
    <h3>
        {{--@if(isset($customerId) && $customerId != null && $customerId != 'undefined')--}}
            {{--Customer Name: {{ $customerName }}--}}
        {{--@elseif($customerId == null || $customerId == 'undefined')--}}
            Customers Total Records
        {{--@endif--}}
    </h3>
    <h4>As of Date: {{ $asOfDate }}</h4>
</div>
<div class="pull-right">
    <h2>Total balance: @if($customerId == null || $customerId == 'undefined')
            <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($grandTotal, 2), 12, "<br />", true)!!}
        @elseif(isset($customerId) && $customerId != null && $customerId != 'undefined')
            <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($grandTotal, 2), 12, "<br />", true)!!}
        @endif
    </h2>
    <h3>
        Invoices count: {{ $invoicesGrandTotal }}
        <br>
        Credit Notes count: {{ $creditNotesGrandTotal }}
    </h3>
</div>
<table cellpadding="10">
    <thead>
    <tr>
{{--        @if($customerId == null || $customerId == 'undefined')--}}
            <th colspan="2">CUSTOMER NAME</th>
        {{--@endif--}}
        <th>TRANSACTION#</th>
        <th>STATUS</th>
        <th>TRANSACTION TYPE</th>
        <th>AMOUNT</th>
        <th>BALANCE DUE</th>
        {{-- <th>AGE</th> --}}
        {{-- <th>Total Invoices</th>
        <th>Total Credit Notes</th>
        <th>Total Balance</th> --}}
    </tr>
    </thead>
    <tbody>
    @foreach($agingSummaryDetailsCustomer as $key => $customer)
        @if(isset($customer['intervals']) && $customer['intervals'] != null)
{{--            @if($customerId == null || $customerId == 'undefined')--}}
                <tr>
                    <td colspan="6"> <b> {{ $customer['customer_name'] }} </b> </td>
                    {{-- <td> {{ $customer['invoices_count'] }} </td>
                    <td> {{ $customer['credit_notes_count'] }} </td>
                    <td> {{ $customer['total'] }} </td> --}}
                </tr>
            {{--@endif--}}
            @foreach($customer['intervals'] as $intervalKey => $interval)
                <tr>
                    {{--@if($customerId == null)--}}
                        {{--<td colspan="1"> </td>--}}
                    {{--@endif--}}
                    <td colspan="5"> <b>
                            @if (preg_match('/^weeks_(\d+)-(\d+)$/', $intervalKey, $matches))
                                {{'Weeks ' . $matches[1] . '-' . $matches[2]}}
                            @elseif(preg_match('/^weeks_(\d+)-$/', $intervalKey, $matches))
                                {{'Weeks > ' . $matches[1]}}
                                @elseif(preg_match('/^days_(\d+)-(\d+)$/', $intervalKey, $matches))
                                {{'Days ' . $matches[1] . '-' . $matches[2]}}
                            @elseif(preg_match('/^days_(\d+)-$/', $intervalKey, $matches))
                                {{'Days > ' . $matches[1]}}
                            @endif
                        </b> </td>
                    @foreach($sumColumns as $sum)
                        @if($sum['interval'] == $intervalKey)
                            @if($sum['customer_id'] == $customer['customer_id'])
                                <td> <b> <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($sum['interval_total'], 2), 12, "<br />", true)!!} </b> </td>
                                <td> <b> <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($sum['interval_balance_due_total'], 2), 12, "<br />", true)!!} </b> </td>
                            @endif
                        @endif
                    @endforeach
                </tr>
                @if(isset($interval['invoices']) && $interval['invoices'] != null)
                    {{-- <tr>
                        <td colspan="2"> </td>
                        <td colspan="10"> Invoices </td>
                     </tr> --}}
                    @foreach($interval['invoices'] as $invoiceKey => $invoice)
                        <tr>
                            {{--@if($customerId == null || $customerId == 'undefined')--}}
                                {{--<td colspan="2"> </td>--}}
                            {{--@elseif(isset($customerId) && $customerId != null && $customerId != 'undefined')--}}
                                <td colspan="2"> </td>
                            {{--@endif--}}
                            <td > {{$invoice['transaction_no']}} </td>
                            <td > {{ ($invoice['status'] == 'partially paid') ? "PRTL Paid" : ucfirst($invoice['status']) }} </td>
                            <td > {{$invoice['type']}} </td>
                            <td > <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($invoice['amount'], 2), 12, "<br />", true)!!} </td>
                            <td > <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($invoice['balance_due'], 2), 12, "<br />", true)!!} </td>
                        </tr>
                    @endforeach
                @endif
                @if(isset($interval['credit_notes']) && $interval['credit_notes'] != null)
                    {{-- <tr>
                        <td colspan="2"> </td>
                        <td colspan="10"> Credit Notes </td>
                     </tr> --}}
                    @foreach($interval['credit_notes'] as $creditNoteKey => $creditNote)
                        <tr>
                            {{--@if($customerId == null || $customerId == 'undefined')--}}
                                <td colspan="2"> </td>
                            {{--@elseif(isset($customerId) && $customerId != null && $customerId != 'undefined')--}}
                                {{--<td colspan="1"> </td>--}}
                            {{--@endif--}}
                            <td > {{$creditNote['transaction_no']}} </td>
                            <td > {{$creditNote['status']}} </td>
                            <td > {{$creditNote['type']}} </td>
                            <td > -<span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($creditNote['amount'], 2), 12, "<br />", true)!!} </td>
                            <td > -<span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($creditNote['balance_due'], 2), 12, "<br />", true)!!} </td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
        @endif
        @if(isset($customer['intervals']) && $customer['intervals'] != null)
            <tr>
{{--                @if($customerId == null || $customerId == 'undefined')--}}
                    <td colspan="4"> </td>
{{--                @elseif(isset($customerId) && $customerId != null && $customerId != 'undefined')--}}
                    {{--<td colspan="3"> </td>--}}
                {{--@endif--}}
                <td> <b>TOTAL</b> </td>
                <td > <b> <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($customer['customer_total'], 2), 12, "<br />", true)!!} </b> </td>
                <td > <b> <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($customer['customer_balance_due_total'], 2), 12, "<br />", true)!!} </b> </td>
            </tr>
            <tr>
                {{--@if($customerId == null || $customerId == 'undefined')--}}
                    <td colspan="5"> </td>
{{--                @elseif(isset($customerId) && $customerId != null && $customerId != 'undefined')--}}
                    {{--<td colspan="4"> </td>--}}
                {{--@endif--}}
                <td > Invoices count: </td>
                <td > <b> {{ $customer['customer_invoices_count'] }} </b> </td>
            </tr>
            <tr>
{{--                @if($customerId == null || $customerId == 'undefined')--}}
                    <td colspan="5"> </td>
{{--                @elseif(isset($customerId) && $customerId != null && $customerId != 'undefined')--}}
                    {{--<td colspan="4"> </td>--}}
                {{--@endif--}}
                <td > Credit notes count: </td>
                <td > <b> {{ $customer['customer_credit_notes_count'] }} </b> </td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>
<?php // dd('$'); ?>
</body>
</html>
