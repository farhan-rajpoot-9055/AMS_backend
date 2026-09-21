<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Tax Summary (Time Duration) Report</title>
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

        table {
            border-collapse: collapse;
        }
        table, tr, td {
            border: 1px solid #333;
        }
    </style>
</head>
@php
    $expected_tax_to_collect = $result[0]['expected_tax_to_collect'];
    $collected_tax = $result[0]['collected_tax'];
    $expected_tax_to_pay = $result[0]['expected_tax_to_pay'];
    $paid_tax = $result[0]['paid_tax'];
    $organization = $result[1];
    $startingDate = $result[2];
    $endingDate = $result[3];
    $currency = $result[4];
    $currentDate = $result[5];
    $taxes = $result[6];
    $symbol = $currency->symbol;
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF')
@endphp
<body style="margin: 0; padding: 0; font-family:'Roboto', sans-serif; color: #333; font-size: 12px;">
<div>
    @if($organization->logo)
        @if($organization->created_by_platform  == config('app.platformtype_name'))
            <div style="margin-bottom: 15px; overflow: hidden; width: 100px; height: 100px;">
                <img style="width: 100%; height: 100%; object-fit: contain;"
                     src="{{ env('AWS_S3_BUCKET_URL') . $organization->logo }}">
            </div>
        @else
            <div style="margin-bottom: 15px; overflow: hidden; width: 100px; height: 100px;">
                <img style="width: 100%; height: 100%; object-fit: contain;"
                     src="{{ env('AWS_S3_BUCKET_URL_IMS') . $organization->logo  }}">
            </div>
        @endif
    @else
        <div style="margin-bottom: 15px; overflow: hidden; width: 200px; height: 80px;"> 
            <img style="width: 100%; height: 100%; object-fit: contain;"
                 src="{{ env('AWS_S3_BUCKET_URL_IMS') .$defaultLogoPDF }}">
        </div>
    @endif

    <b>{{ 'Organization: '. $organization->name }}</b>
</div>
<h2>Tax Summary (Time Duration) Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Tax Name</td>
        <td>Duration</td>
        <td>Authority</td>
        <td>Current Rate</td>
        <td style="text-align: right">Expected Tax to Collect</td>
        <td style="text-align: right">Collected Tax</td>
        <td style="text-align: right">Expected Tax to Pay</td>
        <td style="text-align: right">Paid Tax</td>
    </tr>
    </thead>
    @foreach( $taxes as $keyTax=> $tax )
            
        <?php $counter = 0; ?>
        @foreach( $tax['tax_history'] as $keyTaxDate=> $taxDuration )
        @php
                $startDate = App\Helpers\formatDate($taxDuration->start_date, $organization);
                $endDate = !empty($taxDuration->end_date) && $taxDuration->end_date != null
                           ? App\Helpers\formatDate($taxDuration->end_date, $organization)
                           : App\Helpers\formatDate($currentDate, $organization);
            @endphp
        <tr>
            @if($counter == 0)
                <td rowspan="{{ count($tax['tax_history']) }}">{{ $tax['tax_name'] }}</td>
            @endif
            <td>{{ $startDate }} - {{ $endDate }}</td>
            <td>{!! wordwrap($tax['authority'], 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($taxDuration->rate, 12, "<br />", true) !!}%</td>
            <td style="text-align: right"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($taxDuration->invoice_tax_amount, 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($taxDuration->invoice_paid_tax, 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($taxDuration->bill_tax_amount, 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($taxDuration->bill_paid_tax, 2), 12, "<br />", true) !!}</td>
        </tr>
       <?php $counter++ ?>
        @endforeach
    @endforeach
    <tr>
        <td colspan="3"></td>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($expected_tax_to_collect, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($collected_tax, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($expected_tax_to_pay, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span> {!! htmlentities($symbol) !!} </span>{!! wordwrap(number_format($paid_tax, 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
<?php // dd('$'); ?>
</body>
</html>
