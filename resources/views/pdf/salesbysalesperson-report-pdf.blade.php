<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Sales by Sales Person Report</title>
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
    $invoiceReport = $result[0];
    $totals = $result[1];
    $organization = $result[2];
    $startingDate = $result[3];
    $endingDate = $result[4];
    $currency = $result[5];
    $filter = $result[6];
    $symbol = $currency->symbol;
    $defaultLogoPDF= config('constants.DEFAULT_LOGO_PDF');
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
<h2>Sales by Sales Person Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Name</td>
        <td>Invoice Count</td>
        <td>Invoice Sales</td>
        <td>Invoice Sales With Tax</td>
        <td>CN Count</td>
        <td>CN Sales</td>
        <td>CN Sales With Tax</td>
        <td>Total Sales</td>
        <td>Total Sales With Tax</td>
    </tr>
    </thead>
    @foreach( $invoiceReport as $r )
        <tr>
            <td>{!! wordwrap($r['sales_person_name'], 12, "<br />", true) !!}</td>
            <td style="text-align: right">{!! wordwrap($r['countTotal'], 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($r['tax_amount'] === null) ? $r['sales_with_tax'] : ($r['sales_with_tax'] - $r['tax_amount']), 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap($r['sales_with_tax'], 12, "<br />", true) !!}</td>
            <td style="text-align: right">{!! wordwrap($r['CreditTotal'], 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($r['issuedCredits'], 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format($r['issuedCredits'], 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($r['tax_amount'] === null) ? ($r['sales_with_tax'] - $r['issuedCredits']) : ($r['sales_with_tax'] - $r['issuedCredits'] - $r['tax_amount']), 2), 12, "<br />", true) !!}</td>
            <td style="text-align: right"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($r['sales_with_tax']-$r['issuedCredits']), 2), 12, "<br />", true) !!}</td>
        </tr>
    @endforeach
    <tr>
        <td style="font-weight:bold; text-align: right; border-top: 1px solid">Total</td>
        <td style="text-align: right; border-top: 1px solid">{!! wordwrap($totals['final_count_total'], 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(number_format(($totals['total_invoiced_amount'] - $totals['total_tax_amount']), 2), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap($totals['total_invoiced_amount'], 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid">{!! wordwrap($totals['final_credit_total'], 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap($totals['total_issued_credits'], 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap($totals['total_issued_credits'], 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(($totals['total_invoiced_amount'] - $totals['total_issued_credits'] - $totals['total_tax_amount']), 12, "<br />", true) !!}</td>
        <td style="text-align: right; border-top: 1px solid"><span id="symbol">{!!htmlentities($symbol)!!}</span>{!! wordwrap(($totals['total_invoiced_amount'] - $totals['total_issued_credits']), 12, "<br />", true) !!}</td>
    </tr>
</table>
</body>
</html>