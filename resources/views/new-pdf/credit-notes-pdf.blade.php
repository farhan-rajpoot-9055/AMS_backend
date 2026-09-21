<!DOCTYPE html>
@php
     $billingAddress = $creditNote['billing_address'] ? $creditNote['billing_address'] : null;
     $shippingAddress = ($creditNote['shipping_address']) ? $creditNote['shipping_address'] : null;
     $symbol = $organization['get_currency']['symbol'];
     $statusStyle = GetStatusStyle( $creditNote['creditNote']['status'], 'credit-notes');
     $pdfSettingsPreference = GetPdfSettings( $organization);
     $totalQuantity = 0;
     $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{--<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">--}}
    <title> {{ $creditNote['creditNote']['credit_note_no'] }}</title>
    <style>
        *{
            margin: 5px 0px;

            /* padding-left:50px; */
            /* padding-right:15px; */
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
                margin-top: 2cm;
                margin-bottom: 3.2cm;

                /* margin-left: 1cm; */
                /* margin-right: 0.5cm; */
            }

            /* *{
                padding: 20px;
                margin: 0;
                box-sizing: border-box;
            } */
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
            #table_lsiting tr td:first-child{
                border-left:1px solid transparent;
            }
            #table_lsiting tr td:last-child{
                border-right:1px solid transparent;
            }
            #table_lsiting tr td {
                border-bottom: 1px solid #e9e9e9;
            }

            #table_lsiting tr:nth-child(even) {
                background-color: #fbfbf7;
            }
            #symbol{
            font-family: 'DejaVu Sans', sans-serif;
            }

        }
    </style>
</head>

<body>
<table style="width: 100%;height: 150px;">
    <!-- organization details and logo -->
    <tr style="width: 100%;">
        <td style="width: 50%;vertical-align: top;">
            @if(!empty($organization['logo']))
                @if($organization['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $organization['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$organization['logo'] }}">
                @endif
            @else
                <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
            @endif
        </td>
        <td style="width: 50%;text-align:right;vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width:100%;vertical-align: top;margin-bottom:20px">
                    <tr style="font-weight: bold">
                        <td colspan="2" align="right" valign="top" style="padding:0px;font-size: 10pt;line-height: 10pt;color: #000000;">
                            <b style="text-align: right; width: 100%;line-height: 13pt;">{{$organization['name']}} </b> <br>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="width:170px;padding:0px; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            {!! wordwrap($organization[ 'company_street' ], 30, '<br>', true) !!}
                            @if(isset($organization['company_city']))
                                @php /*{!! wordwrap($organization['company_city'].', '.getStateName($organization['company_province'],'short'). ' ' . $organization['company_postal_code'].(($organization['company_province'] || $organization['company_postal_code']) ? ', ':'')) !!} */@endphp
                                {!! wordwrap($organization['company_city'].', '.$organization['company_province']. ' ' . $organization['company_postal_code']) !!}
                                @if($pdfSettingsPreference['country'])
                                    {{(($organization['company_province'] || $organization['company_postal_code']) ? ', ':'')}}
                                @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($organization['country']['country_name']))
                                    {!! wordwrap($organization['country']['country_name']) !!} <br>
                                @else
                                    {!! wordwrap("United States") !!}<br>
                                @endif
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Office:--}}
                        </td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($organization[ 'phone' ], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $organization['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($organization['license_no']) ? $organization['license_no'] : 'N/A'}}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
    <!-- /-organization details and logo -->
    <!-- credit notes status details -->
</table>
<!-- hr -->
<table style="width: 100%">
    <tr style="width: 100%;">
        <td colspan="2" style="border:1px solid ;position: relative;">
            <p style="{{$statusStyle}};height:33px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: bold">Credit Note
                <span style="font-size: 10pt;line-height:10pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-2px;right: 10px;background-color:#000;color:#FFF;font-weight:bold">{{($creditNote['creditNote']['status'] == 'partially applied') ? 'PRTL Applied' : $creditNote['creditNote']['status'] }}</span>
            </p>
        </td>
    </tr>
</table>
<!-- /-hr -->
<!-- /-credit notes status details -->

<!-- credit note customer details -->
<table style="width: 100%;table-layout:fixed;margin-top: 10px;">
    <tr>
        <td style="font-size: 8pt;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2" style="height:15pt;vertical-align: top;"><b>Bill To</b></td></tr>
                <tr valign="top"><td colspan="2" style="height:30pt;"><b>{{ $creditNote['customer'][ 'company_name' ] ? $creditNote['customer'][ 'company_name' ] : $creditNote['customer'][ 'display_name' ] }}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] :  $creditNote['customer'][ 'display_name' ] }}
                        @else
                            {{ $creditNote['customer'][ 'display_name' ] }}
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress && $billingAddress['street'])
                            @php echo nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)) @endphp
                        @elseif($shippingAddress && $shippingAddress['street'])
                            @php echo nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)) @endphp
                        @else
                            @if($pdfSettingsPreference['country'])
                                {{$organization['country']['country_name']}}
                            @endif
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Office <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if(isset($billingAddress['phone']) && !empty($billingAddress['phone']))
                            {{ $billingAddress['phone'] }}
                        @elseif(isset($shippingAddress['phone']) && !empty($shippingAddress['phone']))
                            {{ $shippingAddress['phone'] }}
                        @elseif(isset($creditNote['customer'][ 'work_phone' ]) && !empty($creditNote['customer'][ 'work_phone' ]))
                            {{ $creditNote['customer'][ 'work_phone' ] }}
                        @elseif(isset($creditNote['customer'][ 'work_phone_secondary' ]) && !empty($creditNote['customer'][ 'work_phone_secondary' ]))
                            {{ $creditNote['customer'][ 'work_phone_secondary' ] }}
                        @elseif(isset($creditNote['customer'][ 'mobile' ]) && !empty($creditNote['customer'][ 'mobile' ]))
                            {{ $creditNote['customer'][ 'mobile' ] }}
                        @elseif(isset($creditNote['customer'][ 'mobile_secondary' ]) && !empty($creditNote['customer'][ 'mobile_secondary' ]))
                            {{ $creditNote['customer'][ 'mobile_secondary' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                {{--<tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="padding:0px 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">{{ $creditNote['customer'][ 'mobile' ] }}</td>
                </tr>--}}
            </table>
        </td>
        <td style="font-size: 8pt;padding: 0 10px 0 10px;">
        </td>
        <td valign="top" style="font-size: 8pt;padding: 0 10px 0 10px;">
            <table>
                <tr><td colspan="2" style="height:15pt">&nbsp;</td></tr>
                <tr valign="top"><td colspan="2" style="height:30pt"><b style="font-size: 8pt;padding-left: 43px;">Details</b></td></tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Credit Note No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $creditNote['creditNote']['credit_note_no'] }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;"> Credit Note Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ App\Helpers\formatDate($creditNote['creditNote']['credit_note_date'], $organization) }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Invoice No. &nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">
                        {{$creditNote['invoice_no']}}
                    </td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;"> Invoice Amount&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($creditNote['total'], 2, '.', '') }} </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- /-credit note customer details -->
<!-- package items details -->
@if(count($creditNote['creditNote']['creditNoteDetails']) > 0)
    <table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 10px;margin-bottom: 0;">
    <thead>
    <tr>
        <!-- <th style="width: 5%;text-align:center;line-height:1;">#</th> -->
        <th style="line-height:13px;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Product</th>
        <th style="line-height:13px;width: 15%;text-align:right;height:20px;font-size:8pt">Quantity</th>
        <th style="line-height:13px;width: 15%;text-align:right;font-size:8pt;">Deduction Policy</th>
        <?php /*<th style="width: 5%;text-align:right;padding-right: 10px;font-size:8pt">Criteria</th>*/?>
        <th style="line-height:13px;width: 15%;padding-right:5px;text-align:right;font-size:8pt;">Deduction</th>
    </tr>
    </thead>
    @foreach( $creditNote['creditNote']['creditNoteDetails'] as $index => $item )

        <tr>
            <!-- <td style="text-align: center;line-height:1;padding:10px 0">1</td> -->
            <td style="word-break:break-word;line-height: 1;padding: 3px 10px 3px 10px;font-size:8pt">{{ $item['items']['name'] }}</td>
            <td style="width: 5%;text-align: right;line-height: 1;font-size:8pt">
                {{ $item[ 'quantity_processed' ] }}<br>
                <span style="font-size:6pt">{{ $item['items' ][ 'unit' ] }}(s)</span>
            </td>
            {{-- <td style="width: 15%;text-align:right;line-height: 1;padding: 3px 0;font-size:8pt">{{ (($item['adjustement_criteria'] && $item['adjustement_criteria'] == "amount") ? htmlentities($symbol): '').$item[ 'adjustment' ].(($item['adjustement_criteria'] && $item['adjustement_criteria'] == "percent") ? '%': '') }}</td> --}}
            <td style="width: 15%;text-align:right;line-height: 1;padding: 3px 0;font-size:8pt">
                {!! (($item['adjustement_criteria'] && $item['adjustement_criteria'] == "amount") ? '<span id="symbol">' . htmlentities($symbol) . '</span>' : '') . $item['adjustment'] . (($item['adjustement_criteria'] && $item['adjustement_criteria'] == "percent") ? '%' : '') !!}
            </td>
            {{-- @php $criteria = ($item['adjustement_criteria'] && $item['adjustement_criteria'] == "percent") ? '%' : htmlentities($symbol); @endphp --}}
            @php $criteria = ($item['adjustement_criteria'] && $item['adjustement_criteria'] == "percent") ? '%' : '<span id="symbol">' . htmlentities($symbol) . '</span>'; @endphp
            <?php /*<td style="width: 15%;text-align:right;line-height: 1;padding: 3px 0;padding-right:10px;font-size:8pt">{{ $criteria }}</td>*/?>
            <td style="width: 15%;text-align:right;line-height: 1;padding: 3px 0;padding-right:5px;font-size:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($item['adjustment_amount'], 2, '.', '') }}</td>
        </tr>
        @php
            $totalQuantity = $item['quantity_processed'] + $totalQuantity;
        @endphp
    @endforeach
</table>
@endif
<!-- /-package item details -->
<!-- total items -->
{{--<table style="width: 100%;border-top:1px solid #000;margin-top: 0px">
    <tr>
        @if(count($creditNote['creditNote']['creditNoteDetails']) > 0)
        <td style="line-height:0.5;padding: 10px 0;font-size:8pt"><b>Total Items: {{count($creditNote['creditNote']['creditNoteDetails'])}}</b></td>
        @endif
        --}}{{--<td style="width: 15%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>Sub Total</b></td>
        <td style="width: 15%;;line-height:0.5;padding: 5px 5px 5px 0;font-size:8pt;text-align:right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format((float)$subTotal, 2, '.', '') }}</td>--}}{{--
    </tr>
</table>--}}
<!-- /-total items -->
<!-- Total calculations  -->
<table style="width: 100%;margin-top: -10px;">
    <tr valign="top">
        <td style="width:50%;line-height:1;padding: 15px 0;font-size:8pt">
            @if(count($creditNote['creditNote']['creditNoteDetails']) > 0)
            <b style="margin-left:7px;">Total Products: {{count($creditNote['creditNote']['creditNoteDetails'])}}</b>
            @endif
        </td>
        <!-- <td style="width:20%;line-height:1;padding: 15px 0;font-size:8pt"></td> -->
        <td style="width:15%;line-height:1;padding: 15px 0;font-size:8pt"><b>Total Quantity:</b></td>
        <td style="width:15%;text-align: right;line-height:1;padding: 15px 0;font-size:8pt"><b>{{$totalQuantity}}</b></td>
        <td valign="top" style="width: 35%;line-height:0;padding: 5px 0;font-size:8pt;">
            <table style="width: 100%;margin-top:0;padding-top: 10px;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:150px;text-align:right"><b>Total Deduction</b></td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($creditNote['creditNote']['deductions'], 2, '.', '') }}</td>
                </tr>
            </table>
            <table style="width: 100%;margin-top:0" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:153px;text-align:right"><b>Total Credits </b></td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($creditNote['creditNote']['issued_credits'], 2, '.', '') }}</td>
                </tr>
            </table>
            @if($creditNote['creditNote']['utilize_credits'] > 0)
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:150px;text-align:right"><b>Paid On Invoice(s)</b></td>
                        <td style="text-align:right;padding: 5px 5px 5px 0;">(-) {{ number_format($creditNote['creditNote']['utilize_credits'], 2, '.', '') }}</td>
                    </tr>
                </table>
            @endif
            @if($creditNote['creditNote']['refundCredits'] > 0)
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:150px;text-align:right"><b>Refund</b></td>
                        <td style="text-align:right;padding: 5px 5px 5px 0;">(-) {{ number_format($creditNote['creditNote']['refundCredits'], 2, '.', '') }}</td>
                    </tr>
                </table>
            @endif
            @php
            $remainingCredits = $creditNote['creditNote']['issued_credits'] - ($creditNote['creditNote']['refundCredits'] + $creditNote['creditNote']['utilize_credits'] );
            @endphp
            @if($remainingCredits !== $creditNote['creditNote']['issued_credits'])
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:150px;text-align:right"><b>Remaining Credits</b></td>
                        <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ formatNumber(number_format($remainingCredits, 2, '.', ''),'price') }}</td>
                    </tr>
                </table>
            @endif
        </td>
    </tr>
</table>
<!-- /-Total calculations  -->
</body>
</html>