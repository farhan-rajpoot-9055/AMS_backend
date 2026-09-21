<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Tax by Product Report</title>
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
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
    </style>
</head>
@php
    $itemList = $result[0];
    $expected_tax_to_collect = $result[1]['expected_tax_to_collect'];
    $collected_tax = $result[1]['collected_tax'];
    $expected_tax_to_pay = $result[1]['expected_tax_to_pay'];
    $paid_tax = $result[1]['paid_tax'];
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
        <div style="margin-bottom: 15px; overflow: hidden; width: 200px; height: 80px;"> 
            <img style="width: 100%; height: 100%; object-fit: contain;"
                 src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
        </div>
    @endif

    <b>{{ 'Organization: '. $organization->name }}</b>
</div>
<h2>Tax By Products Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold; border: 1px solid #333; ">
        <td>Product Name</td>
        <td>SKU</td>
        <td>Tax Name</td>
        <td>Current Rate</td>
        <td style="text-align: right">Expected Tax to Collect</td>
        <td style="text-align: right">Collected Tax</td>
        <td style="text-align: right">Expected Tax to Pay</td>
        <td style="text-align: right">Paid Tax</td>
    </tr>
    </thead>
    @foreach( $itemList as $item )
        @if(count($item->taxes) > 0)
        @foreach($item->taxes as $key=>$tax)
            <tr style="border: 1px solid #333;">
                @if($key == 0 && $key+1 == count($item->taxes))
                    <td>{!! wordwrap($item->name, 12, "<br />", true) !!}</td>
                    <td>{!! wordwrap($item->sku, 12, "<br />", true) !!}</td>
                @elseif($key == 0 && count($item->taxes) > 0)
                        <td style="border-bottom: 1px solid transparent !important">{!! wordwrap($item->name, 12, "<br />", true) !!}</td>
                        <td style="border-bottom: 1px solid transparent !important">{!! wordwrap($item->sku, 12, "<br />", true) !!}</td>
                @elseif($key > 0 && count($item->taxes) != $key+1)
                    <td style="border-bottom: 1px solid transparent !important"></td>
                    <td style="border-bottom: 1px solid transparent !important"></td>
                @else
                    <td></td>
                    <td></td>
                @endif
                    <td>{!! wordwrap($tax['tax_name'], 12, "<br />", true) !!}</td>
                    <td>{!! wordwrap($tax['tax_rate'], 12, "<br />", true) !!}</td>
                    <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($tax['invoice_tax_amount'], 2), 12, "<br />", true) !!}</td>
                    <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($tax['invoice_paid_tax'], 2), 12, "<br />", true) !!}</td>
                    <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($tax['bill_tax_amount'], 2), 12, "<br />", true) !!}</td>
                    <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($tax['bill_paid_tax'], 2), 12, "<br />", true) !!}</td>
            </tr>
        @endforeach
        @else
            <tr style="border: 1px solid #333;">
                <td>{!! wordwrap($item->name, 12, "<br />", true) !!}</td>
                <td>{!! wordwrap($item->sku, 12, "<br />", true) !!}</td>
                <td>-</td>
                <td>-</td>
                <td style="text-align: right">-</td>
                <td style="text-align: right">-</td>
                <td style="text-align: right">-</td>
            </tr>
        @endif
    @endforeach
    <tr>
        <td colspan="3"></td>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($expected_tax_to_collect, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($collected_tax, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($expected_tax_to_pay, 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($paid_tax, 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>