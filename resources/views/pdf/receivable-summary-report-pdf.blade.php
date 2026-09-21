<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Receivable Summary Report</title>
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
        .transaction--tbl th{
            font-size: 13px !important;
            font-weight: 400;
        }
    </style>
</head>
@php
    $lists = $result[0];
    $totalAmount = $result[1]['total'];
    $balanceAmount = $result[1]['balance'];
    $organization = $result[2];
    $startingDate = $result[3];
    $endingDate = $result[4];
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

<h2>Receivable Summary Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate,$organization) }}
    To {{ App\Helpers\formatDate($endingDate,$organization) }}</p>
<table cellpadding="10" width="100%" class="transaction--tbl">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td style="width:17%">Customer</td>
        <td style="width:16%">Date</td>
        <td style="width:14%">Transaction</td>
        <td style="width:16%">Reference</td>
        <td style="width:15%">Status</td>
        <td style="width:18%">Transaction Type</td>
        <td style="text-align: right;width:22%;">Total</td>
        <td style="text-align: right;width:22%;">Balance</td>
    </tr>
    </thead>
    @foreach( $lists as $list )
        @php
            if($list['status'] == 'partially applied'){
            $status = 'PRTL Applied';
            }else if($list['status'] == 'partially paid'){
            $status = 'PRTL Paid';
            }else{
            $status = $list['status'];
            }
        @endphp
        <tr>
            <td>{!! wordwrap($list['customer_name'], 12, "<br />", true) !!}</td>
            <td>{{ App\Helpers\formatDate($list['date'],$organization)}}</td>
            <td>{!! wordwrap($list['transaction_no'], 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($list['reference'], 12, "<br />", true) !!}</td>
            <td>{{ wordwrap(ucfirst($status), 12, "<br />", true) }}</td>
            <td>{!! wordwrap(ucfirst($list['type']), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($list['total'], 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($list['balance'], 2), 12, "<br />", true) !!}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="5"></td>
        <td style="font-weight:bold; border-top: 1px solid" >Total</td>
        <td style="border-top: 1px solid; text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalAmount, 2), 12, "<br />", true) !!}</td>
        <td style="border-top: 1px solid; text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($balanceAmount, 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>
