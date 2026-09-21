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
        #journal_table {
            width: 100%; /* Set table width to 100% */
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 8pt; /* Set font size */
        }
        #journal_table th{
            border: 1px solid #ccc;
        }
        #journal_table th,
        #journal_table td {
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
<table>
    <tr>
        <td>
            From {{ App\Helpers\formatDate($dateRange['start'],$organization) }}
            To {{ App\Helpers\formatDate($dateRange['end'],$organization) }}
        </td>
    </tr>
</table>
<!-- hr -->
<table style="width: 100%;">
    <tr style="width: 100%;">
        <td colspan="2" style="border:1px solid ;position: relative;">
            <p style=";height:30px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-20px;text-transform: uppercase;left:45%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;padding-right:10px;font-weight: 700">Journal</p>
        </td>
    </tr>
</table>

<!-- Journal details -->
<table id="journal_table" style="width:100%; border-collapse: collapse; margin-top: 10px;">
    <thead>
    <tr>
        <th style="width: 10%; text-align: left; padding: 5px; font-size: 8pt;">Date</th>
        <th style="width: 15%; text-align: right; padding: 5px; font-size: 8pt;">Transaction Type</th>
        <th style="width: 10%; text-align: center; padding: 5px; font-size: 8pt;">Num</th>
        <th style="text-align: left; padding: 5px; font-size: 8pt;">Name</th>
        <th style="text-align: left; padding: 5px; font-size: 8pt;">Narration</th>
        <th style="text-align: left; padding: 5px; font-size: 8pt;">Account</th>
        <th style="width: 10%; text-align: right; padding: 5px; font-size: 8pt;">Debit</th>
        <th style="width: 10%; text-align: right; padding: 5px; font-size: 8pt;">Credit</th>
    </tr>
    </thead>
    <tbody>
    @foreach($journal as $joura)
        @php
            $totalDebit = 0; // Initialize total debit amount
            $totalCredit = 0; // Initialize total credit amount
        @endphp
        @foreach($joura->journalEntry as $key=>$entry)
            <tr>
                @if($key == 0 && $key+1 == count($joura->journalEntry))
                    <td style="text-align: left; padding: 5px; font-size: 8pt;">{{ App\Helpers\formatDate($joura->transaction_date, $organization) }}</td>
                    <td style="text-align: right; padding: 5px; font-size: 8pt;">{{ $joura->transaction_type }}</td>
                    <td style="text-align: center; padding: 5px; font-size: 8pt;">{{ $joura->subject }}</td>
                    <td style="text-align: left; padding: 5px; font-size: 8pt;">{{ $joura->display_name }}</td>
                    <td style="text-align: left; padding: 5px; font-size: 8pt;">{{ $joura->notes }}</td>
                @elseif($key == 0 && count($joura->journalEntry) > 0)
                    <td style="text-align: left; padding: 5px; font-size: 8pt;">{{ App\Helpers\formatDate($joura->transaction_date, $organization) }}</td>
                    <td style="text-align: right; padding: 5px; font-size: 8pt;">{{ $joura->transaction_type }}</td>
                    <td style="text-align: center; padding: 5px; font-size: 8pt;">{{ $joura->subject }}</td>
                    <td style="text-align: left; padding: 5px; font-size: 8pt;">{{ $joura->display_name }}</td>
                    <td style="text-align: left; padding: 5px; font-size: 8pt;">{{ $joura->notes }}</td>
                @elseif($key > 0 && count($joura->journalEntry) != $key+1)
                    <td style="border-bottom: 1px solid transparent !important"></td>
                    <td style="border-bottom: 1px solid transparent !important"></td>
                    <td style="border-bottom: 1px solid transparent !important"></td>
                    <td style="border-bottom: 1px solid transparent !important"></td>
                    <td style="border-bottom: 1px solid transparent !important"></td>
                @else
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                @endif
                @if ($key > 0)
                @endif
                <td style="text-align: left; padding: 5px; font-size: 8pt;">@if(isset($entry->account)){{ $entry->account->title }}@else - @endif</td>
                <td style="text-align: right; padding: 5px; font-size: 8pt;">
                    @if($entry->type === 'debit')
                        <span id="symbol">{!! htmlentities($joura->symbol) !!}</span>{{ $entry->amount }}
                        @php
                            $totalDebit += $entry->amount; // Add debit amount to total debit
                        @endphp
                    @endif
                </td>
                <td style="text-align: right; padding: 5px; font-size: 8pt;">
                    @if($entry->type === 'credit')
                        {{ $joura->symbol.$entry->amount }}
                        @php
                            $totalCredit += $entry->amount; // Add credit amount to total credit
                        @endphp
                    @endif
                </td>
            </tr>
        @endforeach
        <!-- Display total debit and credit -->
        <tr>
            <td style=" border-top: 1px solid #ccc;" colspan="6" ></td> <!-- Empty cells to align with Account column -->
            <td style=" border-top: 1px solid #ccc;text-align: right; padding: 5px; font-size: 8pt;"><b><span id="symbol">{!! htmlentities($joura->symbol) !!}</span>{{ $totalDebit }}</b></td>
            <td style=" border-top: 1px solid #ccc;text-align: right; padding: 5px; font-size: 8pt;"><b><span id="symbol">{!! htmlentities($joura->symbol) !!}</span>{{ $totalCredit }}</b></td>
        </tr>
        <tr>
            <td colspan="6"></td>
            <td style=" border-top: 1px solid #ccc;" colspan="2"></td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>

</html>