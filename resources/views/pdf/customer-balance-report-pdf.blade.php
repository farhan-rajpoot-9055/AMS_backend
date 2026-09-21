<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Customer Balance Report</title>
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
        table{
            border-collapse:collapse;
            white-space: nowrap;
            font-size: 10px !important;
        }


    </style>
</head>
@php
    $customerList = $result[0]['data'];
    $totalAmount = $result[1]['final_total'];
    $creditNoteAmount = $result[1]['final_credit_note'];
    $advancePaymentAmount = $result[1]['final_advance_payment'];
    $unusedAmount = $result[1]['final_unused_amount'];
    $organization = $result[2];
    $startingDate = $result[3];
    $endingDate = $result[4];
    $currency = $result[5];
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
<h2>Customer Balance Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Customer Name</td>
        <td style="text-align: right">Receivables</td>
        <td style="text-align: right">Unused Credit</td>
        <td style="text-align: right">Credit Note Balance</td>
        <td style="text-align: right">Advance Payments</td>
        <td style="text-align: right">Balance</td>
    </tr>
    </thead>
    @foreach( $customerList as $customer )

        <tr>
            <td>{!! wordwrap($customer['display_name'], 12, "<br />", true) !!}</td>
            <td style="text-align: right">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($customer['receivables'], 2), 12,  true) !!}</td>
            <td style="text-align: right">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($customer['unused_balance'], 2), 12,  true) !!}</td>
            <td style="text-align: right">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($customer['credit_note_balance'], 2), 12,  true) !!}</td>
            <td style="text-align: right">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($customer['advance_payment_balance'], 2), 12,  true) !!}</td>
            <td style="text-align: right">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($customer['total_balance'], 2), 12,  true) !!}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="1"></td>

        <td style="text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($unusedAmount, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($creditNoteAmount, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($advancePaymentAmount, 2), 12, true) !!}</td>
        <td style="text-align: right; border-top: 1px solid">{!! htmlentities($symbol) !!}{!! wordwrap(number_format($totalAmount, 2), 12 , true) !!}</td>
    </tr>
</table>
</body>
</html>