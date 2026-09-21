<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Refund Report</title>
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
    $refundList = $result[0];
    $totalPaidAmount = $result[1];
    $organization = $result[2];
    $startingDate = $result[3];
    $endingDate = $result[4];
    $symbol = $organization->baseCurrency->symbol;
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
        <div style="margin-bottom: 15px; overflow: hidden; width: 200px; height: 80px;"> 
            <img style="width: 100%; height: 100%; object-fit: contain;"
                 src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
        </div>
    @endif

    <b>{{ 'Organization: '. $organization->name }}</b>
</div>
<h2>Refund Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td style="width:11.1%">Date</td>
        <td style="width:15%">Transaction No.</td>
        <td>Customer Name</td>
        <td>Payment Method</td>
        <td>Reference</td>
        <td style="text-align: right">Amount</td>
    </tr>
    </thead>
    @foreach( $refundList as $refund )
        <tr>
            <td>{{ App\Helpers\formatDate($refund['date'], $organization) }}</td>
            <td> {{ $refund['transaction_no'] }}</td>
            <td>{!! wordwrap($refund['display_name'], 12, "<br />", true) !!}</td>
            <td>{{ $refund['payment_type'] }}</td>
            <td>{!! wordwrap($refund['reference'], 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($refund['amount'], 2), 12, "<br />", true) !!}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="4"></td>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalPaidAmount, 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>