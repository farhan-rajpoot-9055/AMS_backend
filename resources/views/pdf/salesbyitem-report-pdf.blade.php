<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Sales by Product Report</title>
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
    $invoiceList = $result[0];
    $totalInvoiceAndDueAmount = $result[1];
    $organization = $result[2];
    $startingDate = $result[3];
    $endingDate = $result[4];
    $currency = $result[5];
    $filter = $result[6];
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
        <div style="margin-bottom: 15px; overflow: hidden; width: 200px; height: 80px;"> 
            <img style="width: 100%; height: 100%; object-fit: contain;"
                 src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
        </div>
    @endif

    <b>{{ 'Organization: '. $organization->name }}</b>
</div>
<?php /*@if($filter)
    @switch($filter["status"])
      @case('all')
      <p>Status: All</p>
      @break
      @default
      <p>Status: @php echo ucwords($filter["status"]); @endphp</p>
    @endswitch
    @if(isset($filter["warehouse"]->id))
        <p>{{'Warehouse: '. $filter["warehouse"]->name}}</p>
    @else
        <p>{{'Warehouse: All'}}</p>
    @endif
@endif*/?>
<h2>Sales by Product Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Product Name</td>
        <td>SKU</td>
        <td style="text-align: right;">Average Price</td>
        <td style="text-align: right;">Quantity Sold</td>
        <td style="text-align: right;">Sales Amount</td>
        <!--<td style="text-align: right">Balance Due</td>
        <td style="text-align: right">Invoice Amount</td>-->
    </tr>
    </thead>
    @foreach( $invoiceList as $invoiceItem )
        <tr>
            <td>{!! wordwrap($invoiceItem->item_name, 12, "<br />", true) !!}</td>
            <td>{!! wordwrap($invoiceItem->item_sku, 12, "<br />", true) !!}</td>
            <td style="text-align: right;"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($invoiceItem->tax_amount === null) ? ($invoiceItem->sales_with_tax/$invoiceItem->sales_quantity) : (($invoiceItem->sales_with_tax - $invoiceItem->tax_amount)/$invoiceItem->sales_quantity), 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right;">{!! wordwrap($invoiceItem->sales_quantity, 12, "<br />", true) !!}</td>
            <td style="text-align: right;"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($invoiceItem->tax_amount === null) ? $invoiceItem->sales_with_tax : ($invoiceItem->sales_with_tax - $invoiceItem->tax_amount), 2), 12, "<br />", true) !!}</td>
            <?php /*<td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($invoiceItem->balance_due, 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($invoiceItem->invoice_amount, 2), 12, "<br />", true) !!}</td>*/?>
        </tr>
    @endforeach
    <tr>
        <td colspan="2"></td>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid">{!! wordwrap($totalInvoiceAndDueAmount['total_quantity'], 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($totalInvoiceAndDueAmount['total_tax_amount'] === null) ? $totalInvoiceAndDueAmount['total_invoiced_amount'] : ($totalInvoiceAndDueAmount['total_invoiced_amount'] - $totalInvoiceAndDueAmount['total_tax_amount']), 2), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>