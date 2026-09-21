<?php
use Illuminate\Support\Str;
?>
        <!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Aging Summary Report</title>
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
        .currency {
            display: inline-block;
            min-width: 80px; /* Adjust width for consistent alignment */
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
        table{
            border-collapse:collapse;
            font-size: 10px !important;
        }
    </style>
</head>
@php
    $organization = $result[0];
    $headers = $result[1];
    $agingSummary = $result[2];
    $totalSumSummary = $result[3];
    $asOfDate = $result[4];
    $asOfDate = date('Y-m-d', strtotime($asOfDate));
    $currencySymbol = $result[5];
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
<h2>Aging Summary Report</h2>
<h4>As of Date: {{ $asOfDate }}</h4>
{{-- <p>From {{ App\Helpers\formatDate($startingDate, $organization) }}
    To {{ App\Helpers\formatDate($endingDate, $organization) }}</p> --}}
<table cellpadding="10" width="100%">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        @foreach( $headers as $header )
            <th style="text-align: left">{{$header['header']}}</th>
        @endforeach
        <th style="text-align: left">Total</th>
        {{-- <th style="text-align: left">Total (FCY)</th>         --}}
    </tr>
    </thead>
    <tbody>
    @foreach( $agingSummary as $summary )
        <tr>
            <td>{!! wordwrap($summary['customer_name'], 20, "<br />", true) !!}</td>
            @foreach( $summary['intervals'] as $interval )
                @if(isset($interval['interval']) && $interval['interval'] != 'customer_name')
                    <td>
                        @if(isset($interval['amount']))
                            {!! htmlentities($currencySymbol) !!}{!! wordwrap(number_format($interval['amount'], 2), 12, "<br />", true) !!}
                        @else
                            {{ $interval['count'] }}
                        @endif
                    </td>
                @endif
            @endforeach
            @if(isset($interval['amount']))
                <td><span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($summary['total'], 2), 12, "<br />", true)!!}</td>
                {{-- <td><span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($summary['total'], 2), 12, "<br />", true)!!}</td> --}}
            @else
                <td>{{ $summary['total'] }}</td>
                {{-- <td>{{ $summary['total'] }}</td> --}}
            @endif
        </tr>
    @endforeach
    <tr>
        <td style="border-top: 1px solid;font-weight:bold; text-align: right">Total</td>
        @foreach( $totalSumSummary as $sumInterval )
            @if(isset($sumInterval['interval']) && $sumInterval['interval'] != '')
                <td>
                    @if(isset($sumInterval['amount']))
                        <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($sumInterval['amount'], 2), 12, "<br />", true)!!}
                    @else
                        {{ $sumInterval['count'] }}
                    @endif
                </td>
            @endif
        @endforeach

        {{-- @foreach( $totalSumSummary as $sumInterval )
        @if(isset($sumInterval['interval']) && $sumInterval['interval'] != '' && $sumInterval['interval'] == 'total')
        <td>
            @if(isset($sumInterval['amount']))
                <span id="symbol">{!!htmlentities($currencySymbol)!!}</span>{!!wordwrap(number_format($sumInterval['amount'], 2), 12, "<br />", true)!!}
            @else
                {{ $sumInterval['count'] }}
            @endif
        </td>
        @endif
        @endforeach --}}
    </tr>
    </tbody>
</table>
<?php // dd('$'); ?>
</body>
</html>