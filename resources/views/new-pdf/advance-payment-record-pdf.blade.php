<!DOCTYPE html>
@php
    $symbol = $advancePayment['currency']['symbol']; // get_currency undefined index error
    $billingAddress = !empty($advancePayment['billing_address']) ? $advancePayment['billing_address']: null;
    $shippingAddress = !empty($advancePayment['shipping_address']) ? $advancePayment['shipping_address']: null;
    $subTotal = 0.0;
    $taxSummary = [];
    $totalQuantity = 0;
    $statusStyle = GetStatusStyle( 'received', 'invoice_payment');
    $pdfSettingsPreference = GetPdfSettings($advancePayment['organization']);
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet"> -->
    <title>Payment # {{ $advancePayment['payment_no'] }}</title>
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
                margin-top:0;
                margin-bottom: 3.2cm;
                /*margin-left: 1cm;*/
                /*margin-right: 1cm;*/
            }

            /* *{
                padding: 20px;
                margin: 0;
                box-sizing: border-box;
            } */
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
            #unused_amount tr td{
                border-top: 1px solid #000;
                border-bottom: 1px solid #000;
            }
            #refund tr td{
                border-top: 1px solid #000;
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
            @if(!empty($advancePayment['organization']['logo']))
                @if($advancePayment['organization']['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $advancePayment['organization']['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $advancePayment['organization']['logo'] }}">
                @endif
            @else
                <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
            @endif
        </td>
        <td style="width: 50%;text-align:right;vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width:100%;vertical-align: top;margin-bottom:20px;">
                    <tr style="font-weight: bold">
                        <td colspan="2" align="right" valign="top" style="margin:0;padding:0;font-size: 10pt;line-height: 10pt;color: #000000;">
                            @if(isset($advancePayment['organization'][ 'name' ]) && !empty($advancePayment['organization'][ 'name' ]))
                                <b style="text-align: right; width: 100%;line-height: 13pt;">{{$advancePayment['organization'][ 'name' ]}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            @if(isset($advancePayment['organization'][ 'company_street' ]) && !empty($advancePayment['organization'][ 'company_street' ]))
                                {!! wordwrap($advancePayment['organization']['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($advancePayment['organization']['company_city']) && !empty($advancePayment['organization']['company_city']))
                                {!! wordwrap($advancePayment['organization']['company_city'], 50, '<br>', true) !!}{{(($advancePayment['organization']['company_province'] || $advancePayment['organization']['company_postal_code']) ? ', ':'')}}
                            @endif
                            @if((isset($advancePayment['organization']['company_province']) || isset($advancePayment['organization']['company_postal_code'])) && (!empty($advancePayment['organization']['company_province']) || !empty($advancePayment['organization']['company_postal_code'])))
                                @php /*{!! getStateName($advancePayment['organization']['company_province'],'short') !!} {{$advancePayment['organization']['company_postal_code']}}{{(($advancePayment['organization']['company_province'] || $advancePayment['organization']['company_postal_code']) ? ', ':'')}} */ @endphp
                                {!! $advancePayment['organization']['company_province'] !!} {{$advancePayment['organization']['company_postal_code']}}
                                    @if($pdfSettingsPreference['country'])
                                        {{(($advancePayment['organization']['company_province'] || $advancePayment['organization']['company_postal_code']) ? ', ':'')}}
                                    @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                    @if(isset($advancePayment['organization']['country']) && !empty($advancePayment['organization']['country']['country_name']))
                                    {{$advancePayment['organization']['country']['country_name']}} <br>
                                @else
                                    {{"United States"}}<br>
                                @endif
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Office:--}}
                        </td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($advancePayment['organization']['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $advancePayment['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($advancePayment['organization']['license_no']) ? $advancePayment['organization']['license_no'] : 'N/A'}}</td>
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
            <p style="{{$statusStyle}};height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: bold">PAYMENT<span style="font-size: 10pt;line-height:12pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-4px;right: 10px;background-color:#000;color:#FFF;font-weight:bold">Received</span></p>
        </td>
    </tr>
</table>
<!-- /-hr -->
<table style="margin-top:20px;width: 100%;table-layout:fixed;word-wrap: break-word">
    <tr>
        <td colspan="2" style="font-size: 8pt;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2"><b>Bill To</b></td></tr>
                <tr><td colspan="2"><b>{{ $advancePayment['customer']['company_name'] ? $advancePayment['customer']['company_name'] : $advancePayment['customer']['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] : $advancePayment['customer']['display_name']}}
                        @else
                            {{$advancePayment['customer']['display_name']}}
                        @endif
                    </td>
                </tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress && $billingAddress['street'])
                            @php echo nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)) @endphp
                        @elseif($shippingAddress && $shippingAddress['street'])
                            @php echo nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)) @endphp
                        @else
                            @if($pdfSettingsPreference['country'])
                                United States
                            @endif
                        @endif
                    </td>
                </tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Office <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if(isset($billingAddress['phone']) && !empty($billingAddress['phone']))
                            {{ $billingAddress['phone'] }}
                        @elseif(isset($shippingAddress['phone']) && !empty($shippingAddress['phone']))
                            {{ $shippingAddress['phone'] }}
                        @elseif(isset($advancePayment['customer'][ 'work_phone' ]) && !empty($advancePayment['customer'][ 'work_phone' ]))
                            {{ $advancePayment['customer'][ 'work_phone' ] }}
                        @elseif(isset($advancePayment['customer'][ 'work_phone_secondary' ]) && !empty($advancePayment['customer'][ 'work_phone_secondary' ]))
                            {{ $advancePayment['customer'][ 'work_phone_secondary' ] }}
                        @elseif(isset($advancePayment['customer'][ 'mobile' ]) && !empty($advancePayment['customer'][ 'mobile' ]))
                            {{ $advancePayment['customer'][ 'mobile' ] }}
                        @elseif(isset($advancePayment['customer'][ 'mobile_secondary' ]) && !empty($advancePayment['customer'][ 'mobile_secondary' ]))
                            {{ $advancePayment['customer'][ 'mobile_secondary' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>

                {{-- <tr>
                     <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                     <td valign="top" style="padding:0px 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">+1 (202) 247-0193</td>
                 </tr>--}}
            </table>
        </td>
        {{--<td style="font-size: 8pt;border-right:1px solid #E9E9E9;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2"><b>Ship To</b></td></tr>
                <tr><td colspan="2" style="font-size: 8pt"><b>{{ $advancePayment['customer']['company_name'] ? $advancePayment['customer']['company_name'] : $advancePayment['customer']['display_name']}}</b></td></tr>
                <tr>
                    --}}{{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}{{--
                    @if($shippingAddress)
                        <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;"> {{$shippingAddress['attention'] ? $shippingAddress['attention'] : $advancePayment['customer']['display_name']}}</td>
                    @else
                        <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;"> {{$advancePayment['customer']['display_name']}}</td>
                    @endif
                </tr>

                <tr>
                    --}}{{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}{{--
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($shippingAddress && $shippingAddress['street'])
                            @php echo nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)) @endphp
                        @elseif($billingAddress && $billingAddress['street'])
                            @php echo nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)) @endphp
                        @else
                            @if($pdfSettingsPreference['country'])
                                United States
                            @endif
                        @endif
                    </td>
                </tr>

                <tr>
                    --}}{{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Office <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}{{--
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if (isset($shippingAddress['phone']) && !empty($shippingAddress['phone']))
                            {{ $shippingAddress['phone'] }}
                        @elseif(isset($billingAddress['phone']) && !empty($billingAddress['phone']))
                            {{ $billingAddress['phone'] }}
                        @elseif(isset($advancePayment['customer'][ 'work_phone' ]) && !empty($advancePayment['customer'][ 'work_phone' ]))
                            {{ $advancePayment['customer'][ 'work_phone' ] }}
                        @elseif(isset($advancePayment['customer'][ 'work_phone_secondary' ]) && !empty($advancePayment['customer'][ 'work_phone_secondary' ]))
                            {{ $advancePayment['customer'][ 'work_phone_secondary' ] }}
                        @elseif(isset($advancePayment['customer'][ 'mobile' ]) && !empty($advancePayment['customer'][ 'mobile' ]))
                            {{ $advancePayment['customer'][ 'mobile' ] }}
                        @elseif(isset($advancePayment['customer'][ 'mobile_secondary' ]) && !empty($advancePayment['customer'][ 'mobile_secondary' ]))
                            {{ $advancePayment['customer'][ 'mobile_secondary' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                --}}{{--<tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="padding:0px 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">+1 (202) 247-0193</td>
                </tr>--}}{{--
            </table>
        </td>--}}
        <td valign="top" style="font-size: 10pt;padding: 0 10px 0 10px;">
            <table>
                <tr><td><b style="font-size: 8pt;padding-left: 33px;">Details</b></td></tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    @php
                    $no = ($advancePayment['payment_no']) ? $advancePayment['payment_no'] : $advancePayment['advance_payment']['payment_no'];
                    @endphp
                    <td valign="top" style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment # {{$no}}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ App\Helpers\formatDate($advancePayment[ 'payment_date' ], $advancePayment['organization']) }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:100px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment Mode&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $advancePayment['payment_mode'] }} </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Reference&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $advancePayment['reference'] }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- package items details -->
@if(count($advancePayment['invoice_payments']) > 0)
<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 10px;">
    <thead>
    <tr>
        <th style="line-height:13px;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Invoice No.</th>
        <th style="line-height:13px;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Estimate No.</th>
        <th style="line-height:13px;text-align: left;height:20px;font-size:8pt">Invoice Date</th>
        <th style="line-height:13px;font-size:8pt;padding-left: 13px;text-align: right">Invoice Amount</th>
        <th style="line-height:13px;text-align:right;padding-right: 10px;font-size:8pt">Payment Received</th>
    </tr>
    </thead>
    @foreach( $advancePayment['invoice_payments'] as $index => $item )
        <tr>
            <td style="line-height: 1;padding: 5px 10px 5px 10px;font-size:8pt">{{ $item['invoice']['invoice_no'] }}</td>
            <td style="line-height: 1;padding: 5px 10px 5px 10px;font-size:8pt;">
                @if($item['invoice']['estimate'])
                {{$item['invoice']['estimate']['estimate_no']}}
                @else
                    -
                @endif
            </td>

            <td style="line-height: 1;font-size:8pt;text-align: left;">{{ App\Helpers\formatDate($item['invoice']['invoice_date'], $advancePayment['organization']) }}</td>
            <td style="line-height: 1;font-size:8pt;text-align: right"> <span id="symbol">{!! htmlentities($symbol) !!}</span>{{ formatNumber($item['invoice']['total'], 'price') }}</td>
            <td style="line-height: 1;font-size:8pt;;padding-right: 10px;text-align: right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ formatNumber($item['payment_made'], 'price') }}</td>
        </tr>
        @php
            $totalQuantity++;
            $subTotal = $subTotal + $item['payment_made'];
        @endphp
        @endforeach
</table>
@endif

<!-- Terms and condition  -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0px">
    <tr valign="top">
        <td style="width:50%;line-height:1;padding: 15px 0;font-size:8pt">
            @if($advancePayment['note'])
                <b>Notes</b> <br>
                <span style="margin-top: 5px">{{$advancePayment['note']}}</span><br><br>
            @endif
        </td>
        <td style="line-height:1;padding: 5px 0;font-size:8pt"> &nbsp;</td>
        {{--<td style="width:15%;line-height:1;padding: 15px 0;font-size:8pt"><b>Total Invoices:</b></td>
        <td style="width:15%;text-align: right;line-height:1;padding: 15px 0;font-size:8pt"><b>{{$totalQuantity}}</b></td>--}}
        <td valign="top" style="width: 50%;line-height:0;padding: 5px 0;font-size:8pt;">
            <table style="width: 100%;margin-top:0;padding-top: 10px;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:150px;text-align:right"><b>Total Amount</b></td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($advancePayment['payment'], 2, '.', '') }}</td>
                </tr>
            </table>
            <table style="width: 100%;margin-top:0;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:150px;text-align:right"><b>Used Amount</b></td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($subTotal, 2, '.', '') }}</td>
                </tr>
            </table>
            @if($advancePayment['refund'] > 0)
                <table id="refund" style="width:100%;border-collapse: separate;border-spacing:0;margin-top:0px;" valign="top">
                    <tr>
                        <td style="width:153px;text-align:right;line-height:0.5;padding: 5px 0 5px 0"><b>Refund </b></td>
                        <td style="text-align:right;line-height:0.5;padding: 5px 5px 5px 0"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format(($advancePayment['refund']), 2, '.', '') }}</td>
                    </tr>
                </table>
            @endif
            <table id="unused_amount" style="width:100%;border-collapse: separate;border-spacing:0;margin-top:0px;" valign="top">
                <tr>
                    <td style="width:153px;text-align:right;line-height:0.5;padding: 5px 0 5px 0"><b>Unused Amount </b></td>
                    @php $usedAmount = $advancePayment['payment'] - ($subTotal+$advancePayment['refund'])@endphp
                    <td style="text-align:right;line-height:0.5;padding: 5px 5px 5px 0"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format(($usedAmount), 2, '.', '') }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- Terms and condition  -->
<!-- /-package item details -->



</body>

</html>