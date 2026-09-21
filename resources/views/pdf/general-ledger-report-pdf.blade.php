<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>General Ledger Report</title>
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
        /* Basic styling for table */
        /* table {
            width: 100%;
            border-collapse: collapse;
            font-family: Arial, sans-serif;
        } */
        /* th, td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
            word-wrap: break-word;
        } */
        /* Styling for table headers */
        /* th {
            background-color: #333;
            color: #fff;
            font-weight: bold;
        } */
        /* Styling for even rows */
        /* tr:nth-child(even) {
            background-color: #f2f2f2;
        } */
        /* Styling for row hover effect */
        /* tr:hover {
            background-color: #ddd;
        } */
        /* Aligning text to the right */
        /* .right-align {
            text-align: right;
        } */
        /* Styling for bold text */
        /* .bold {
            font-weight: bold;
        } */
        /* Styling for footer row */
        /* .footer {
            border-top: 2px solid #333;
            font-weight: bold;
        } */
        /* Consistent width for currency values */
        .currency {
            display: inline-block;
            min-width: 80px; /* Adjust width for consistent alignment */
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
    </style>
</head>
@php
    $inventoryList = $result[0];
    $organization = $result[1];
    $startingDate = $result[2];
    $endingDate = $result[3];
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
{{-- @if($filter)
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
@endif --}}
<h2>General Ledger Report</h2>
<p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p>
<table cellpadding="10" width="100%">
    <thead>
        <tr style="background-color: #333; color: #fff; font-weight: bold;">
                <th style="text-align: left">Account</th>
                <th style="text-align: right">Debit</th>
                <th style="text-align: right">Credit</th>
                <th style="text-align: right">Balance</th>
        </tr>
    </thead>
    <tbody>
        @foreach( $inventoryList as $inventory )
            <tr>
                <td>{!! wordwrap($inventory['title'], 100, "<br />", true) !!}</td>
                <td style="text-align: right"><span id="symbol">{!!htmlentities($inventory['currency_symbol'])!!}</span>{!! wordwrap(number_format($inventory['debit'], 2), 12, "<br />", true) !!}</td>
                <td style="text-align: right"><span id="symbol">{!!htmlentities($inventory['currency_symbol'])!!}</span>{!! wordwrap(number_format($inventory['credit'], 2), 12, "<br />", true) !!}</td>
                <td style="text-align: right"><span id="symbol">{!!htmlentities($inventory['currency_symbol'])!!}</span>{!! wordwrap(number_format($inventory['total_balance'], 2), 12, "<br />", true) !!}</td>
            </tr>
            @endforeach
    </tbody>
</table>
</body>
</html>