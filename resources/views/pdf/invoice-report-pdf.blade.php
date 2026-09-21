<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Invoice Report</title>
    <style>
        @font-face {
            font-family: "Roboto-Bold";
            src: url({{storage_path('fonts/Roboto-Bold.ttf')}}) format("truetype");
        }
        @font-face {
            font-family: "Roboto-Light";
            src: url({{storage_path('fonts/Roboto-Light.ttf')}}) format("truetype");
        }
        @font-face {
            font-family: "Roboto-Regular";
            src: url({{storage_path('fonts/Roboto-Regular.ttf')}}) format("truetype");
        }
        body {
            font-family: 'Roboto-Bold', sans-serif;
            font-family: 'Roboto-Light', sans-serif;
            font-family: 'Roboto-Regular', sans-serif;
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
        table{
            border-collapse:collapse;
            transfrom:translateX(-30px);
            font-size:10px !important;
            white-space: nowrap;
        }
        table td{

            white-space: nowrap;
        }
        .last--row td{
            background-color: red;
            width: 100%;

        }


    </style>
</head>
@php
    $invoiceList = $result[0];
    $totalInvoiceAndDueAmount = $result[1];
    $organization = $result[2];
    $startingDate = $result[3];
    $endingDate = $result[4];
    $currency = $result[5];
    $filter = $result[6];
    $symbol = $currency->symbol;
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF')
@endphp
<body style="margin: 0; padding: 0; font-family:'Roboto', sans-serif; color: #333; font-size: 12px;">
<div>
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
</div>
@if($filter)
    @switch($filter["status"])
        @case('all')
        <p>Status: All</p>
        @break
        @default
        <p>Status: @php echo ucwords($filter["status"]); @endphp</p>
    @endswitch
    {{--@if(isset($filter["warehouse"]->id))--}}
        {{--<p>{{'Warehouse: '. $filter["warehouse"]->name}}</p>--}}
    {{--@else--}}
        {{--<p>{{'Warehouse: All'}}</p>--}}
    {{--@endif--}}
@endif
<h2>Invoice Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Invoice Date</td>
        <td>Due Date</td>
        <td>Invoice No.</td>
        <td>Sale Order/EST No.</td>
        <td>Customer Name</td>
        <td>Status</td>
        <td style="text-align: right">Balance Due</td>
        <td style="text-align: right">Invoice Amount</td>
    </tr>
    </thead>
    @foreach( $invoiceList as $invoiceItem )
        <tr>
            <td>{{ App\Helpers\formatDate($invoiceItem->invoice_date, $organization) }}</td>
            <td>{{ App\Helpers\formatDate($invoiceItem->due_date, $organization) }}</td>
            <td>{!! wordwrap($invoiceItem->invoice_no, 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($invoiceItem->sales_order_no, 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($invoiceItem->customer_name, 12, "<br />", true) !!}</td>
            <td>{{ ($invoiceItem->status == 'partially paid') ? "PRTL Paid" : ucfirst($invoiceItem->status) }}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($invoiceItem->balance_due, 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($invoiceItem->invoice_amount, 2), 12, "<br />", true) !!}</td>
        </tr>
    @endforeach
    <tr >
        <td colspan="5"></td>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid"  class="last--row">
            <span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalInvoiceAndDueAmount['total_payment_due'], 2), 12,  true) !!}
        </td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalInvoiceAndDueAmount['total_invoiced_amount'], 2), 12,  true) !!}</td>
    </tr>
</table>
</body>
</html>