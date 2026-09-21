<!DOCTYPE html>
@php
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ledger</title>
    <style>
        * {
            margin: 5px 0;
        }
        body {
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
                margin-top: 0;
                margin-bottom: 3.2cm;
            }

            #table_listing {
                margin-bottom: 0;
            }
            #table_listing thead tr th {
                border-top: 1px solid #000;
                border-bottom: 1px solid #000;
            }
            #table_listing thead tr th:first-child {
                border-left: 1px solid #000;
            }
            #table_listing thead tr th:last-child {
                border-right: 1px solid #000;
            }
            #table_listing tr td {
                border-bottom: 1px solid #edf3f7;
            }
            #table_listing tr:nth-child(even) {
                background-color: #fcfcf9;
            }
            #total tr:nth-child(even) {
                background-color: transparent !important;
            }
        }
        @page {
            size: A4 landscape;
            margin: 20mm;
        }
        #ledger_table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 8pt;
        }
        #ledger_table th,
        #ledger_table td {
            text-align: right;
            padding: 5px;
            font-size: 8pt;
        }
        .balance_type_badge_credit {
            display: inline-block;
            padding: 2px 5px;
            background-color: white;
            color: black;
            font-size: 8pt;
            border: #ffcccc 1px solid;
            border-radius: 3px;
            margin-left: 6.7rem;
        }
        .balance_type_badge_debit {
            padding: 2px 5px;
            background-color: white;
            color: black;
            font-size: 8pt;
            border: #77fab7 1px solid;
            border-radius: 3px;
            margin-left: 6.7rem;
            display: inline-block;
        }
        .balance_type_badge_Nill{
            display: inline-block;
            padding: 2px 5px;
            background-color: white;
            color: black;
            font-size: 8pt;
            border: #d9d9d9 1px solid;
            border-radius: 3px;
            margin-left: 6.7rem;
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
            }
        #ledger_table th{
            border: 1px solid #ccc;
        }
    </style>
</head>
<body>
<table style="width: 100%; height: 150px;">
    <?php $pdfSettingsPreference = GetPdfSettings($organization); ?>
    <tr style="width: 100%;">
        <td style="width: 50%; vertical-align: top;">
            @if(!empty($organization['logo']))
                @if($organization['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;object-fit: cover;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $organization['logo'] }}">
                @else
                    <img style="max-height: 70px;object-fit: cover;" src="{{ config('constants.AWS_S3_URL_IMS') . $organization['logo'] }}">
                @endif
            @else
                <img style="max-height: 70px;object-fit: cover;" src="{{ config('constants.AWS_S3_URL_IMS') . $defaultLogoPDF }}">
            @endif
        </td>
        <td style="width: 50%; text-align: right; vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width: 100%; vertical-align: top; margin-bottom: 20px;">
                    <tr style="font-weight: 700">
                        <td colspan="2" align="right" valign="top" style="margin: 0; padding: 0; font-size: 10pt; line-height: 10pt; color: #000000;">
                            @if(isset($organization['name']) && !empty($organization['name']))
                                <b style="text-align: right; width: 100%; line-height: 13pt;">{{$organization['name']}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align: right; padding: 0; font-size: 8pt; line-height: 8pt; color: #000000;"></td>
                        <td align="right" valign="top" style="margin: 0; width: 170px; padding: 0; font-size: 8pt; line-height: 8pt; text-align: right; color: #000000;">
                            @if(isset($organization['company_street']) && !empty($organization['company_street']))
                                {!! wordwrap($organization['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($organization['company_city']) && !empty($organization['company_city']))
                                {!! wordwrap($organization['company_city'], 50, '<br>', true) !!}{{(($organization['company_province'] || $organization['company_postal_code']) ? ', ' : '')}}
                            @endif
                            @if((isset($organization['company_province']) || isset($organization['company_postal_code'])) && (!empty($organization['company_province']) || !empty($invoice['organization']['company_postal_code'])))
                                {!! $organization['company_province'] !!} {{$organization['company_postal_code']}}
                                @if($pdfSettingsPreference['country'])
                                    {{(($organization['company_province'] || $organization['company_postal_code']) ? ', ' : '')}}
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
                        <td align="right" valign="top" style="padding: 0; font-size: 8pt; line-height: 8pt; color: #000000;"></td>
                        <td align="right" valign="top" style="padding: 0; font-size: 8pt; line-height: 8pt; color: #000000;">{!! wordwrap($organization['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    @if($pdfSettingsPreference['license'] && $organization['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding: 0; font-size: 8pt; line-height: 8pt; color: #000000;"></td>
                            <td align="right" valign="top" style="padding: 0; font-size: 8pt; line-height: 8pt; color: #000000;">{{($organization['license_no']) ? $organization['license_no'] : 'N/A'}}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
</table>
<table>
    <tr>
        <td>
            From {{ App\Helpers\formatDate($dateRange['start'],$organization) }}
            To {{ App\Helpers\formatDate($dateRange['end'],$organization) }}
        </td>
    </tr>
</table>
<table style="width: 100%;">
    <tr style="width: 100%;">
        <td colspan="2" style="border: 1px solid; position: relative;">
            <p style="height: 30px; line-height: 17pt; color: #000; font-size: 15pt; position: absolute; top: -20px; text-transform: uppercase; left: 50%; transform: translateX(-50%); background-color: #FFF; text-align: center; margin-bottom: 10px; padding-left: 10px; padding-right: 10px; font-weight: 700; white-space: nowrap;">Ledger</p>
        </td>
    </tr>
</table>
<table id="ledger_table" style="width: 100%; border-collapse: collapse; margin-top: 10px;">
    <thead>
    <tr>
        <th style="text-align: left;">Account</th>
        <th style="width: 15%; text-align: left;">Transaction</th>
        <th style="width: 10%; text-align: left;">Transaction No.</th>
        {{--<th style="width: 5%; text-align: left;">Split</th>--}}
        <th style="width: 10%; text-align: left;">Date</th>
        <th style="width: 10%; text-align: right;">Debit</th>
        <th style="width: 10%; text-align: right;">Credit</th>
        <th colspan="2" style="text-align: right;width: 15%;">Running Balance</th>
    </tr>
    </thead>
    <tbody>
    @foreach($ledger as $ledg)
        @php
            $totalDebit = 0;
            $totalCredit = 0;
            $symbol = '';
        @endphp
        @foreach($ledg['transactions'] as $key => $transaction)
            <?php $symbol = $transaction['symbol']; ?>
            <tr>
                @if($key == 0 && $key+1 == count($ledg['transactions']))
                    <td style="text-align: left;vertical-align: top" >{{ $ledg['title'] }}</td>
                @elseif($key == 0 && count($ledg['transactions']) > 0)
                    <td style="text-align: left;vertical-align: top">{{ $ledg['title'] }}</td>
                @elseif($key > 0 && count($ledg['transactions']) != $key+1)
                    <td style="vertical-align: top;border-bottom: 1px solid transparent !important"></td>
                @else
                    <td></td>
                @endif
                @if ($key > 0)
                @endif
                <td style="text-align: left;">{{ $transaction['transaction'] }}</td>
                <td style="text-align: left;">{{ $transaction['transaction_no'] ?? '' }}</td>
                {{--<td style="text-align: left;">{{ $transaction['split'] ?? '' }}</td>--}}
                <td style="text-align: left;">{{ App\Helpers\formatDate($transaction['date'], $organization) }}</td>
                {{-- <td style="text-align: right;">{{ ($transaction['debit'] !== null) ?  $transaction['symbol']. number_format($transaction['debit'], 2) : '' }}</td> --}}
                <td style="text-align: right;">{!! ($transaction['debit'] !== null) ? '<span id="symbol">' . htmlentities($transaction['symbol']) . '</span>' . number_format($transaction['debit'], 2) : '' !!}</td>
                {{-- <td style="text-align: right;">{{ ($transaction['credit'] !== null)  ?  $transaction['symbol']. number_format($transaction['credit'], 2) : '' }}</td> --}}
                <td style="text-align: right;">{!! ($transaction['credit'] !== null) ? '<span id="symbol">' . htmlentities($transaction['symbol']) . '</span>' . number_format($transaction['credit'], 2) : '' !!}</td>
                @if(($transaction['balance'] !== null))
                    @if(number_format($transaction['balance'], 2) == 0.00 )
                        <td class="balance_type_badge_Nill" style="text-align: center;">Nil</td>
                    @elseif($transaction['balance_type'] == 'debit')
                        <td class="balance_type_badge_debit" style="text-align: center;">Debit</td>
                    @else
                        <td class="balance_type_badge_credit" style="text-align: center;">Credit</td>
                    @endif
                @else
                    <td style="text-align: right;"></td>
                @endif
                {{-- <td style="text-align: right;">{{ ($transaction['balance'] !== null)  ?  $transaction['symbol']. number_format($transaction['balance'], 2) : '' }}</td> --}}
                <td style="text-align: right;">{!! ($transaction['balance'] !== null) ? '<span id="symbol">' . htmlentities($transaction['symbol']) . '</span>' . number_format($transaction['balance'], 2) : '' !!}</td>                
                @endforeach

            <tr style="">
                <td colspan="4" style="text-align: right; font-weight: bold; border-top: 1px solid #ccc">Total</td>
                <td style="text-align: right; font-weight: bold; border-top: 1px solid #ccc"><span id="symbol">{!! htmlentities($currency_symbol) !!}</span>{{ number_format($ledg['debit'], 2) }}</td>
                <td style="text-align: right; font-weight: bold; border-top: 1px solid #ccc"><span id="symbol">{!! htmlentities($currency_symbol) !!}</span>{{ number_format($ledg['credit'], 2) }}</td>
                <td colspan="2" style="text-align: right; font-weight: bold; border-top: 1px solid #ccc"></td>
            </tr>
            <tr>
                <td style="border-top: 1px solid #ccc" colspan="8"></td>
            </tr>
            {{--<tr colspan="9" style="border-bottom: 1px solid #ccc;"></tr>--}}
        @endforeach
    </tbody>
</table>
</body>
</html>
