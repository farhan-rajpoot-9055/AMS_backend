<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Bill Payment Report</title>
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
    $paymentRecordList = $result[0];
    $organization = $result[1];
    $startingDate = $result[2];
    $endingDate = $result[3];
    $totalPaymentAmount = $result[4];
    $currency = $result[5];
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
<br>
<?php /*
@if($filter)
    @if(isset($filter["warehouse"]->id))
        <p>{{'Warehouse: '. $filter["warehouse"]->name}}</p>
    @else
        <p>{{'Warehouse: All'}}</p>
    @endif
@endif
*/?>
<h2>Bill Payment Report</h2>
<p>
    From {{ App\Helpers\formatDate($startingDate,$organization) }}
    To {{ App\Helpers\formatDate($endingDate,$organization) }}
</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Date</td>
        <td>Reference No.</td>
        <td>Bill No.</td>
        <td>Supplier Name</td>
        <td>Payment Method</td>
        {{--<td>Notes</td>--}}
        <td style="text-align: right;">Amount</td>
    </tr>
    </thead>
    @foreach( $paymentRecordList as $paymentRecord )
        <tr>
            <td>{{ App\Helpers\formatDate($paymentRecord->payment_date,$organization) }}</td>
            <td>{!! wordwrap($paymentRecord->reference, 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($paymentRecord->bill_no, 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($paymentRecord->display_name, 12, "<br />", true) !!}</td>
            <td>{{ $paymentRecord->payment_mode }}</td>
            <!-- <td>{!! wordwrap($paymentRecord->note, 12, "<br />", true) !!}</td> -->
            {{--<td style="max-width: 88px !important; word-wrap: break-word !important; overflow: hidden !important; white-space: normal !important;">
                {!! (strlen($paymentRecord->note) > 24 ? substr($paymentRecord->note, 0, 24) . '...' : $paymentRecord->note) !!}
            </td>--}}
            <td style="text-align: right;"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($paymentRecord->payment_made, 2), 12, "<br />", true) !!}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan='4'></td>
        <td style="border-top: 1px solid;font-weight:bold; text-align: right">Total</td>
        <td style="border-top: 1px solid; text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalPaymentAmount, 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>