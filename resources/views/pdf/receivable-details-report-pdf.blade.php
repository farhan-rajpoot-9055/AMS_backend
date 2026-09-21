<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Receivable Details Report</title>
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

        .reports-pdf--table{
            width: 100%;
            cell-spacing:0;
            border-collapse: collapse;
            font-size: 10px !important;


        }
        td{
            text-transfrom:capitalize !important;
        }
        .nowrap{
            white-space: nowrap;
        }
        .reports-pdf--table tbody td:nth-child(1) {


            width: 10%;
        }

        .reports-pdf--table tbody td:nth-child(7) {

            width: 25% !important;
        }
        .reports-pdf--table tbody td:nth-child(6) {

            text-align: center;
        }

        .reports-pdf--table tbody td:last-child {


            white-space: nowrap !important;
        }
        .reports--container {


            transform: translateX(-30px);
        }


    </style>
</head>
@php
    $lists = $result[0];
    $totalAmount = $result[1]['total'];
    $quantities = $result[1]['quantities'];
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

<h2>Receivable Details Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate,$organization) }}
    To {{ App\Helpers\formatDate($endingDate,$organization) }}</p>
<div class="reports--container">
    <table cellpadding="10"  class="reports-pdf--table">
        <thead>
        <tr style="background-color: #333; color: #fff; font-weight: bold;">
            <td>Customer</td>
            <td>Date</td>
            <td class="nowrap">Transaction</td>
            <td>Reference</td>
            <td>Status</td>
            <td class="nowrap">Transaction Type</td>
            <td class="nowrap">Product Name</td>
            <td style="text-align: right" class="nowrap">Quantity Ordered</td>
            <td style="text-align: right" class="nowrap">Product Price</td>
            <td style="text-align: right">Total</td>
        </tr>
        </thead>
        @foreach( $lists as $list )
            <tr>
                <td>{!! wordwrap($list['customer_name'], 12, "<br />", true) !!}</td>
                <td class="nowrap">{{ App\Helpers\formatDate($list['date'],$organization)}}</td>
                <td>{!! wordwrap($list['transaction_no'], 12, "<br />", true) !!}</td>
                <td>{!! wordwrap($list['reference'], 12, "<br />", true) !!}</td>
                <td>{{ ($list['status'] == 'partially paid') ? "PRTL Paid" : ucfirst($list['status']) }}</td>
                <td>{!! wordwrap($list['type'], 12, "<br />", true) !!}</td>
                <td>{!! wordwrap($list['item_name'], 12, "<br />", true) !!}</td>
                <td style="text-align: right">
                    @if($list['type'] == 'Credit Note')
                        -
                    @endif
                    {!! wordwrap($list['quantity'], 12, "<br />", true) !!}
                </td>
                <td style="text-align: right">
                    @if($list['type'] == 'Credit Note')
                        -
                    @endif
                    <span id="symbol">{!!htmlentities($symbol)!!}</span>{!!wordwrap(number_format($list['rate'], 2), 12, "<br />", true)!!}
                </td>
                <td style="text-align: right">
                    @if($list['type'] == 'Credit Note')
                        -
                    @endif
                    <span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($list['total'], 2), 12, "<br />", true) !!}
                </td>
            </tr>
        @endforeach
        <tr>
            <td colspan="6"></td>
            <td style="font-weight:bold; border-top: 1px solid" >Total</td>
            <td style="border-top: 1px solid; text-align: right">{!! wordwrap($quantities, 12, "<br />", true) !!}</td>
            <td colspan="2" style="border-top: 1px solid; text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($totalAmount, 2), 12, "<br />", true) !!}</td>
        </tr>
    </table>
</div>
</body>
</html>
