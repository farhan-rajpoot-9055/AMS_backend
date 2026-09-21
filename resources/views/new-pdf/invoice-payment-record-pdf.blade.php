<!DOCTYPE html>
@php
    $symbol = $invoicePaymentRecord['organization']['get_currency']['symbol'];
    $billingAddress = !empty($invoicePaymentRecord['invoice']['billing_address']) ? $invoicePaymentRecord['invoice']['billing_address']: null;
    $shippingAddress = !empty($invoicePaymentRecord['invoice']['shipping_address']) ? $invoicePaymentRecord['invoice']['shipping_address']: null;
    $billingAddress = $billingAddress ? json_decode($billingAddress, true) : null;
    $shippingAddress = $shippingAddress ? json_decode($shippingAddress, true) : null;
    $subTotal = 0.0;
    $taxSummary = [];
    $totalQuantity = 0;
    $statusStyle = GetStatusStyle( 'received', 'invoice_payment');
    $pdfSettingsPreference = GetPdfSettings($invoicePaymentRecord['organization']);
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet"> -->
    <title>Payment # {{ $invoicePaymentRecord['payment_no'] }}</title>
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

            @if(!empty($invoicePaymentRecord['organization']['logo']))
                @if($invoicePaymentRecord['organization']['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $invoicePaymentRecord['organization']['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $invoicePaymentRecord['organization']['logo'] }}">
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
                            @if(isset($invoicePaymentRecord['organization'][ 'name' ]) && !empty($invoicePaymentRecord['organization'][ 'name' ]))
                                <b style="text-align: right; width: 100%;line-height: 13pt;">{{$invoicePaymentRecord['organization'][ 'name' ]}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            @if(isset($invoicePaymentRecord['organization'][ 'company_street' ]) && !empty($invoicePaymentRecord['organization'][ 'company_street' ]))
                                {!! wordwrap($invoicePaymentRecord['organization']['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($invoicePaymentRecord['organization']['company_city']) && !empty($invoicePaymentRecord['organization']['company_city']))
                                {!! wordwrap($invoicePaymentRecord['organization']['company_city'], 50, '<br>', true) !!}{{(($invoicePaymentRecord['organization']['company_province'] || $invoicePaymentRecord['organization']['company_postal_code']) ? ', ':'')}}
                            @endif
                            @if((isset($invoicePaymentRecord['organization']['company_province']) || isset($invoicePaymentRecord['organization']['company_postal_code'])) && (!empty($invoicePaymentRecord['organization']['company_province']) || !empty($invoicePaymentRecord['organization']['company_postal_code'])))
                                @php /*{!! getStateName($invoicePaymentRecord['organization']['company_province'],'short') !!} {{$invoicePaymentRecord['organization']['company_postal_code']}}{{(($invoicePaymentRecord['organization']['company_province'] || $invoicePaymentRecord['organization']['company_postal_code']) ? ', ':'')}} */ @endphp
                                {!! $invoicePaymentRecord['organization']['company_province'] !!} {{$invoicePaymentRecord['organization']['company_postal_code']}}
                                    @if($pdfSettingsPreference['country'])
                                        {{(($invoicePaymentRecord['organization']['company_province'] || $invoicePaymentRecord['organization']['company_postal_code']) ? ', ':'')}}
                                    @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                    @if(isset($invoicePaymentRecord['organization']['country']) && !empty($invoicePaymentRecord['organization']['country']['country_name']))
                                    {{$invoicePaymentRecord['organization']['country']['country_name']}} <br>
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
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($invoicePaymentRecord['organization']['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $invoicePaymentRecord['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($invoicePaymentRecord['organization']['license_no']) ? $invoicePaymentRecord['organization']['license_no'] : 'N/A'}}</td>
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
        <td style="font-size: 8pt;border-right:1px solid #E9E9E9;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2"><b>Bill To</b></td></tr>
                <tr><td colspan="2"><b>{{ $invoicePaymentRecord['invoice']['customer']['company_name'] ? $invoicePaymentRecord['invoice']['customer']['company_name'] : $invoicePaymentRecord['invoice']['customer']['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] : $invoicePaymentRecord['invoice']['customer']['display_name']}}
                        @else
                            {{$invoicePaymentRecord['invoice']['customer']['display_name']}}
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
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'work_phone' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'work_phone' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'work_phone' ] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'work_phone_secondary' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'work_phone_secondary' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'work_phone_secondary' ] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'mobile' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'mobile' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'mobile' ] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'mobile_secondary' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'mobile_secondary' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'mobile_secondary' ] }}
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
        <td style="font-size: 8pt;border-right:1px solid #E9E9E9;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2"><b>Ship To</b></td></tr>
                <tr><td colspan="2" style="font-size: 8pt"><b>{{ $invoicePaymentRecord['invoice']['customer']['company_name'] ? $invoicePaymentRecord['invoice']['customer']['company_name'] : $invoicePaymentRecord['invoice']['customer']['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    @if($shippingAddress)
                        <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;"> {{$shippingAddress['attention'] ? $shippingAddress['attention'] : $invoicePaymentRecord['invoice']['customer']['display_name']}}</td>
                    @else
                        <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;"> {{$invoicePaymentRecord['invoice']['customer']['display_name']}}</td>
                    @endif
                </tr>

                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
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
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Office <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if (isset($shippingAddress['phone']) && !empty($shippingAddress['phone']))
                            {{ $shippingAddress['phone'] }}
                        @elseif(isset($billingAddress['phone']) && !empty($billingAddress['phone']))
                            {{ $billingAddress['phone'] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'work_phone' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'work_phone' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'work_phone' ] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'work_phone_secondary' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'work_phone_secondary' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'work_phone_secondary' ] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'mobile' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'mobile' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'mobile' ] }}
                        @elseif(isset($invoicePaymentRecord['invoice']['customer'][ 'mobile_secondary' ]) && !empty($invoicePaymentRecord['invoice']['customer'][ 'mobile_secondary' ]))
                            {{ $invoicePaymentRecord['invoice']['customer'][ 'mobile_secondary' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                {{--<tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="padding:0px 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">+1 (202) 247-0193</td>
                </tr>--}}
            </table>
        </td>
        <td valign="top" style="font-size: 10pt;padding: 0 10px 0 10px;">
            <table>
                <tr><td><b style="font-size: 8pt;padding-left: 33px;">Details</b></td></tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    @php
                    $no = ($invoicePaymentRecord['payment_no']) ? $invoicePaymentRecord['payment_no'] : $invoicePaymentRecord['advance_payment']['payment_no'];
                    @endphp
                    <td valign="top" style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $no }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ App\Helpers\formatDate($invoicePaymentRecord[ 'payment_date' ], $invoicePaymentRecord['organization']) }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:100px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment Mode&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $invoicePaymentRecord['payment_mode'] }} </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Reference&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td style="width: 120px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $invoicePaymentRecord['reference'] }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- package items details -->
<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 10px;">
    <thead>
    <tr>
        <th style="line-height:0.5;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Invoice No.</th>
        @if($invoicePaymentRecord['sales_order'])
            <th style="line-height:0.5;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Sale Order No.</th>
        @endif
        <th style="line-height:0.5;text-align: left;height:20px;font-size:8pt">Invoice Date</th>
        <th style="line-height:0.5;font-size:8pt;padding-left: 13px;text-align: right">Invoice Amount</th>
        <th style="line-height:0.5;text-align:right;padding-right: 10px;font-size:8pt">Payment Received</th>
    </tr>
    </thead>
        <tr>
            <td style="line-height: 1;padding: 5px 10px 5px 10px;font-size:8pt">{{ $invoicePaymentRecord['invoice']['invoice_no'] }}</td>
            @if($invoicePaymentRecord['sales_order'])
                <td style="line-height: 1;padding: 5px 10px 5px 10px;font-size:8pt;">{{$invoicePaymentRecord['sales_order']['sales_order_no']}}</td>
            @endif
            <td style="line-height: 1;font-size:8pt;text-align: left;">{{ App\Helpers\formatDate($invoicePaymentRecord['invoice']['invoice_date'], $invoicePaymentRecord['organization']) }}</td>
            <td style="line-height: 1;font-size:8pt;text-align: right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($invoicePaymentRecord['invoice']['total'], 2, '.', '') }}</td>
            <td style="line-height: 1;font-size:8pt;;padding-right: 10px;text-align: right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($invoicePaymentRecord['payment_made'], 2, '.', '') }}</td>
        </tr>
</table>


<!-- Terms and condition  -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0px">
    <tr valign="top">
    @if($invoicePaymentRecord['note']) <td style="line-height:1;padding: 5px 0;font-size:8pt">
            <b>Notes</b> <br>
            <span  style="margin-top: 5px">

                    {{$invoicePaymentRecord['note']}}
            </span><br><br>
                 </td>
                 @endif
        <td style="line-height:1;padding: 5px 0;font-size:8pt"> &nbsp;</td>
    </tr>
</table>
<!-- Terms and condition  -->
<!-- /-package item details -->



</body>

</html>