<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Payments Receipt Report</title>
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
    </style>
</head>
@php
    $paymentList = $result[0];
    $totalPaidAmount = $result[1];
    $totalUnusedAmount = $result[2];
    $organization = $result[3];
    $startingDate = $result[4];
    $endingDate = $result[5];
    $currency = $result[6];
    $filter = $result[7];
    $symbol = $currency->symbol;
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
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
{{--@if($filter)--}}
    {{--@if(isset($filter["warehouse"]->id))--}}
        {{--<p>{{'Warehouse: '. $filter["warehouse"]->name}}</p>--}}
    {{--@else--}}
        {{--<p>{{'Warehouse: All'}}</p>--}}
    {{--@endif--}}
{{--@endif--}}
<h2>Payments Receipt Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td style="width:11.1%">Date</td>
        <td style="width:15%">Payment No.</td>
        <td>Invoice No.</td>
        <td>Customer Name</td>
        <td>Payment Method</td>
        <td>Reference</td>
        {{--<td>Notes</td>--}}
        <td style="text-align: right">Amount</td>
        <td style="text-align: right">Unused Amount</td>
    </tr>
    </thead>
    @foreach( $paymentList as $paymentItem )
        <tr>
            <td>{{ App\Helpers\formatDate($paymentItem->payment_date, $organization) }}</td>
            <td>Payment # {{ $paymentItem->payment_no }}</td>
            <td>{!! wordwrap($paymentItem->invoice_no, 12, "<br />", true) !!}</td>
             <!-- <td>{!! wordwrap($paymentItem->display_name, 12, "<br />", true) !!}</td> -->
             <td style="max-width: 88px !important; word-wrap: break-word !important; overflow: hidden !important; white-space: normal !important;">{!! (strlen($paymentItem->display_name) > 24 ? substr($paymentItem->display_name, 0, 24) . '...' : $paymentItem->display_name) !!}</td>
            <td>{{ $paymentItem->payment_mode }}</td>
            <td>{!! wordwrap($paymentItem->reference, 12, "<br />", true) !!}</td>
            <!-- <td style="display: -webkit-box !important; -webkit-box-orient: vertical !important; overflow: hidden !important; -webkit-line-clamp: 2 !important; max-width: 120px; text-overflow: ellipsis !important;">{!! wordwrap($paymentItem->note, 12, "<br />", true) !!}</td> -->
            {{--<td style="max-width: 88px !important; word-wrap: break-word !important; overflow: hidden !important; white-space: normal !important;">{!! (strlen($paymentItem->note) > 24 ? substr($paymentItem->note, 0, 24) . '...' : $paymentItem->note) !!}</td>--}}
            <!-- <td style="display: -webkit-box !important; -webkit-box-orient: vertical !important; overflow: hidden !important; -webkit-line-clamp: 2 !important; max-width: 93px; text-overflow: ellipsis !important;">{!! nl2br(e(wordwrap($paymentItem->note, 12))) !!}</td> -->

            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($paymentItem->payment_made, 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($paymentItem->unused_amount, 2), 12, "<br />", true) !!}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="5"></td>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalPaidAmount, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalUnusedAmount, 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>