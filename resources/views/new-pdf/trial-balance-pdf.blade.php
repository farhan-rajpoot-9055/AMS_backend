<!DOCTYPE html>
@php
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{--<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">--}}

    <title> </title>
    <style>
        *{
            margin: 5px 0;
        }
        body{
            font-family: 'Roboto-Bold', sans-serif;
            font-family: 'Roboto-Light', sans-serif;
            font-family: 'Roboto-Regular', sans-serif;
            padding: 0 20px;
            box-sizing: border-box;
            white-space: unset;
        }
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
        @media all {
            @page {
                header: page-header;
                footer: page-footer;
                margin-top:0;
                margin-bottom: 3.2cm
            }

            #table_lsiting{
                margin-bottom: 0;
            }
            #table_lsiting thead tr th{
                border-top: 1px solid #000;
                border-bottom: 1px solid #000;
            }
            #table_lsiting thead tr th:first-child{
                border-left:1px solid #000;
            }
            #table_lsiting thead tr th:last-child{
                border-right:1px solid #000;
            }
            #table_lsiting tr td {
                border-bottom: 1px solid #edf3f7;
            }

            #table_lsiting tr:nth-child(even) {
                background-color: #fcfcf9;
            }
            #total tr:nth-child(even) {
                background-color: transparent !important;
            }
        }

        @page {
            size: A4 landscape; /* Set page size to landscape A4 */
            margin: 20mm; /* Set margins to 20mm */
        }
        #trial_balance_table {
            width: 100%; /* Set table width to 100% */
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 8pt; /* Set font size */
        }
        #trial_balance_table th,
        #trial_balance_table td {
            text-align: right;
            padding: 5px;
            font-size: 8pt; /* Set font size for table cells */
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
            }
    </style>
</head>

<body>
<table style="width: 100%;height: 150px;">

<?php $pdfSettingsPreference = GetPdfSettings( $organization); ?>
<!-- organization details and logo -->
    <tr style="width: 100%;">
        <td style="width: 50%;vertical-align: top;">
            @if(!empty($organization['logo']))
                @if($organization['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $organization['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $organization['logo'] }}">
                @endif
            @else
                <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
            @endif
        </td>
        <td style="width: 50%;text-align:right;vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width:100%;vertical-align: top;margin-bottom:20px;">
                    <tr style="font-weight: 700">
                        <td colspan="2" align="right" valign="top" style="margin:0;padding:0;font-size: 10pt;line-height: 10pt;color: #000000;">
                            @if(isset($organization['name']) && !empty($organization['name']))
                                <b style="text-align: right; width: 100%;line-height: 13pt;">{{$organization['name']}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            @if(isset($organization['company_street']) && !empty($organization['company_street']))
                                {!! wordwrap($organization['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($organization['company_city']) && !empty($organization['company_city']))
                                {!! wordwrap($organization['company_city'], 50, '<br>', true) !!}{{(($organization['company_province'] || $organization['company_postal_code']) ? ', ':'')}}
                            @endif
                            @if((isset($organization['company_province']) || isset($organization['company_postal_code'])) && (!empty($organization['company_province']) || !empty($invoice['organization']['company_postal_code'])))
                                @php /*{!! getStateName($invoice['organization']['company_province'],'short') !!} {{$invoice['organization']['company_postal_code']}}{{(($invoice['organization']['company_province'] || $invoice['organization']['company_postal_code']) ? ', ':'')}} */ @endphp
                                {!! $organization['company_province'] !!} {{$organization['company_postal_code']}}
                                @if($pdfSettingsPreference['country'])
                                    {{(($organization['company_province'] || $organization['company_postal_code']) ? ', ':'')}}
                                @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($organization['country']) && !empty($organization['country']['country_name']))
                                    {{$organization['country']['country_name']}} <br>
                                @else
                                    {{"United States"}}<br>
                                @endif
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Office:--}}
                        </td>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($organization['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    @if($pdfSettingsPreference['license'] && $organization['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">{{($organization['license_no']) ? $organization['license_no'] : 'N/A'}}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
    <!-- /-organization details and logo -->

</table>
<!-- hr -->
<table style="width: 100%;">
    <tr style="width: 100%;">
        <td colspan="2" style="border:1px solid ;position: relative;">
            <p style="height:30px; line-height:17pt; color:#000; font-size:15pt; position: absolute; top:-20px; text-transform: uppercase; left: 50%; transform: translateX(-50%); background-color:#FFF; text-align: center; margin-bottom:10px; padding-left: 10px; font-weight: 700; white-space: nowrap;">Trial Balance</p>
        </td>
    </tr>

    <!-- Trial Balance details -->
    <table id="trial_balance_table" style="width:100%; border-collapse: collapse; margin-top: 10px;">
        <thead>
        <tr>
            <th style="width: 15%; text-align: left;">Account</th>
            <th style="width: 10%; text-align: left;">No</th>
            <th style="width: 15%; text-align: left;">Description</th>
            <th style="width: 10%; text-align: left;">Category</th>
            <th style="width: 15%; text-align: left;">Type</th>
            <th style="width: 10%; text-align: left;">Sub-type</th>
            <th style="width: 15%; text-align: right;">Debit Balance</th>
            <th style="width: 15%; text-align: right;">Credit Balance</th>
        </tr>
        </thead>
        <tbody>
        @foreach($trial_balance as $trialBalance)
            <tr>
                <td style="text-align: left;" >{{ $trialBalance['title']}}</td>
                <td style="text-align: left;" >{{ $trialBalance['account_no']}}</td>
                <td style="text-align: left;" >{{ $trialBalance['description'] }}</td>
                <td style="text-align: left;" >{{$trialBalance['category'] }}</td>
                <td style="text-align: left;" >{{ $trialBalance['type'] }}</td>
                <td style="text-align: left;" >{{ $trialBalance['sub_type'] }}</td>
                {{-- <td style="text-align: right;" >{{ ($trialBalance['debit']) ?  $trialBalance['currency_symbol'].$trialBalance['debit'] : ""}}</td> --}}
                <td style="text-align: right;">{!! ($trialBalance['debit']) ? '<span id="symbol">' . htmlentities($trialBalance['currency_symbol']) . '</span>' . number_format($trialBalance['debit'], 2) : '' !!}</td>
                {{-- <td style="text-align: right;" >{{ ($trialBalance['credit']) ?  $trialBalance['currency_symbol'].$trialBalance['credit'] : "" }}</td> --}}
                <td style="text-align: right;">{!! ($trialBalance['credit']) ? '<span id="symbol">' . htmlentities($trialBalance['currency_symbol']) . '</span>' . number_format($trialBalance['credit'], 2) : '' !!}</td>            
            </tr>
        @endforeach
        <tr style="">

        <tr colspan="4" style="border-bottom: 1px solid #ccc;"></tr>
        <td colspan="6" style="text-align: right; font-weight: bold;">Total</td>
        <td style="text-align: right; font-weight: bold;"><b>{{$totalCredit}}</td>
        <td style="text-align: right; font-weight: bold;">{{$totalDebit}}</td>
        <td></td>

        </tr>
        </tbody>
    </table>
</body>

</html>