<!DOCTYPE html>
@php
    $billingAddress = !empty($estimate['billing_address']) ? $estimate['billing_address']: null;
    $shippingAddress = !empty($estimate['shipping_address']) ? $estimate['shipping_address']: null;
    $billingAddress = json_decode($billingAddress, true);
    $shippingAddress = json_decode($shippingAddress, true);
    $symbol = $estimate['organization']['get_currency']['symbol'];
    $final_sub_total = 0;
    $taxSummary = [];
    $totalIndex = 0;
    $totalQuantity = 0;
    $statusStyle = GetStatusStyle( $estimate['status'], 'estimate');
    $pdfSettingsPreference = GetPdfSettings($estimate['organization']);
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
    $Adjustment_Amount =  number_format($estimate['adjustment'], 2, '.', '');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title> {{ $estimate['estimate_no'] }}</title>
    <style>
        *{
            margin: 5px 0px;

            /* padding-left:50px; */
            /* padding-right:15px; */
        }
        body{
            font-family: 'Roboto-Bold', sans-serif;
            font-family: 'Roboto-Light',  sans-serif;
            font-family: 'Roboto-Regular', sans-serif;
            /*font-family: 'Roboto', sans-serif;*/
            padding: 0 20px;
            box-sizing: border-box;
            white-space: unset;
            margin-top: 0.5cm;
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
        }
        #details td {
            width: 50%;
            vertical-align: top;
        }
        #details {
            width: 100%;
        }
        .details-description-rows {
            width: 280px;
            margin-left: auto;
        }
        .details-description-rows > td {
            width: 100%;
        }
        .details-description-row > td {
            width: 50%;
            float: left;
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
    </style>
</head>

<body>
<table style="width: 100%;height: 150px;">
    <!-- organization details and logo -->
    <tr style="width: 100%;">
        <td style="width: 50%;vertical-align: top;">


            @if(!empty($estimate['organization']['logo']))
                @if($estimate['organization']['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $estimate['organization']['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $estimate['organization']['logo'] }}">
                @endif
            @else
                <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
            @endif
        </td>
        <td style="width: 50%;text-align:right;vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width:100%;vertical-align: top;margin-bottom:20px;">
                    <tr style="font-weight: bold">
                        <td colspan="2" align="right" valign="top" style="margin:0;padding:0;font-size: 10pt;line-height: 10pt0pt;color: #000000;">
                            @if(isset($estimate['organization']['name']) && !empty($estimate['organization']['name']))
                                <b style="text-align: right; width: 100%;line-height: 10pt3pt">{{$estimate['organization']['name']}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            @if(isset($estimate['organization']['company_street']) && !empty($estimate['organization']['company_street']))
                                {!! wordwrap($estimate['organization']['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($estimate['organization']['company_city']) && !empty($estimate['organization']['company_city']))
                                {!! wordwrap($estimate['organization']['company_city'], 50, '<br>', true) !!}
                                {{(($estimate['organization']['company_province'] || $estimate['organization']['company_postal_code']) ? ', ':'')}}
                            @endif
                            @if((isset($estimate['organization']['company_province']) || isset($estimate['organization']['company_postal_code'])) && (!empty($estimate['organization']['company_province']) || !empty($estimate['organization']['company_postal_code'])))
                                @php /*{!! getStateName($estimate['organization']['company_province'],'short') !!} {{$estimate['organization']['company_postal_code']}}{{(($estimate['organization']['company_province'] || $estimate['organization']['company_postal_code']) ? ', ':'')}} */ @endphp
                                {!! $estimate['organization']['company_province'] !!} {{$estimate['organization']['company_postal_code']}}
                                @if($pdfSettingsPreference['country'])
                                    {{(($estimate['organization']['company_province'] || $estimate['organization']['company_postal_code']) ? ', ':'')}}
                                @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($estimate['organization']['country']) && !empty($estimate['organization']['country']['country_name']))
                                    {{$estimate['organization']['country']['country_name']}} <br>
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
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($estimate['organization']['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $estimate['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($estimate['organization']['license_no']) ? $estimate['organization']['license_no'] : 'N/A'}}</td>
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
            <p style="{{$statusStyle}};height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: bold">Estimate  <span style="font-size: 10pt;line-height:12pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-5px;right: 5px;background-color:#000;color:#FFF;font-weight:bold">{{ $estimate['status']}}</span></p>
        </td>
    </tr>
</table>
<!-- /-hr -->
<table id="details">
    <tr>
        <td style="font-size: 8pt;">
            <table>
                <tr><td colspan="2"><b>Bill To </b></td></tr>
                <tr><td colspan="2"><b>{{ $estimate['contact']['company_name'] ? $estimate['contact']['company_name'] : $estimate['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] : $estimate['display_name']}}
                        @else
                            {{$estimate['display_name']}}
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
                                {{$estimate['organization']['country']['country_name']}}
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
                        @elseif(isset($estimate['contact'][ 'work_phone' ]) && !empty($estimate['contact'][ 'work_phone' ]))
                            {{ $estimate['contact'][ 'work_phone' ] }}
                        @elseif(isset($estimate['contact'][ 'work_phone_secondary' ]) && !empty($estimate['contact'][ 'work_phone_secondary' ]))
                            {{ $estimate['contact'][ 'work_phone_secondary' ] }}
                        @elseif(isset($estimate['contact'][ 'mobile' ]) && !empty($estimate['contact'][ 'mobile' ]))
                            {{ $estimate['contact'][ 'mobile' ] }}
                        @elseif(isset($estimate['contact'][ 'mobile_secondary' ]) && !empty($estimate['contact'][ 'mobile_secondary' ]))
                            {{ $estimate['contact'][ 'mobile_secondary' ] }}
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
        <td style="font-size: 8pt;">
            <table class="details-description-rows">
                <tr><td><b style="font-size: 8pt;">Details</b></td></tr>
                <tr class="details-description-row">
                    <td>Estimate No.</td>
                    <td>{{ $estimate[ 'estimate_no' ] }}</td>
                </tr>
                <tr class="details-description-row">
                    <td>Issue Date</td>
                    <td>{{ App\Helpers\formatDate($estimate['estimate_date'], $estimate['organization']) }}</td>
                </tr>
                <tr class="details-description-row">
                    <td>Expiry Date</td>
                    <td>{{ App\Helpers\formatDate($estimate['expiry_date'], $estimate['organization']) }}</td>
                </tr>
                @if(isset($estimate['payment_term_name']))
                    <tr class="details-description-row">
                        <td>Payment Terms</td>
                        <td>{{ $estimate['payment_term_name'] }}</td>
                    </tr>
                @endif
                @if(isset($estimate['reference']) && $estimate['reference'] != "")
                    <tr class="details-description-row">
                        <td>Reference</td>
                        <td style="word-break: break-word;white-space: pre-wrap">{{ $estimate['reference'] }}</td>
                    </tr>
                @endif
                @if(count($estimate['sales_person']) > 0)
                    <tr class="details-description-row">
                        <td>Sales Rep</td>
                        <td>
                            <span>{{(count($estimate['sales_person']) > 0) ? $estimate['sales_person'][0]['users']['name'] : ''}}</span>
                        </td>
                    </tr>
                    @endif
                </table>
        </td>
    </tr>
</table>
<!-- estimate items details -->
<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0; margin-top: 20px; margin-bottom: 0mm;">
    <thead>
    <tr>
        <!-- <th style="width: 5%;text-align:center;line-height:1;">#</th> -->
        <th style="line-height:13px;text-align: left;font-size:8pt;padding: 5px 10px 5px 10px;">Product</th>
        <th style="line-height:13px;width: 7%;text-align:right;font-size:8pt;padding: 0px 0px 0px 0px;">Quantity</th>
        <th style="line-height:13px;width: 10%;text-align: right;font-size:8pt;padding: 0px 0px 0px 0px;">Rate</th>
        <th style="line-height:13px;width: 10%;text-align: right;font-size:8pt;padding: 0px 0px 0px 0px;">Amount</th>
        @if($estimate['discount_level'] == 'item')
            <th style="width: 10%;text-align: right;font-size:8pt;padding: 0px 0px 0px 0px;">Discount</th>
        @endif
        <th style="width: 10%;text-align: right;font-size:8pt;padding: 0px 0px 0px 0px;">Tax</th>
        <th style="width: 10%;text-align:right;font-size:8pt;padding: 0px 5px 0px 0px;">Sub Total</th>
    </tr>
    </thead>
    @if(isset($estimate['estimates_details']))
        @foreach( $estimate['estimates_details'] as $index => $item )
            @php
                $total_amount = number_format($item['quantity'] * $item['rate'], 2, '.', '');
                $discount = ($estimate['discount_level'] == 'item') ? getItemDiscount($item['discount_type'],$item['discount_item_level'],$total_amount) : 0;
                $final_amount = $total_amount - $discount + $item['tax_amount'];
                $final_sub_total += $final_amount;
                $totalQuantity = $item['quantity'] + $totalQuantity;
            @endphp
            <tr>
                @php /*<td style="text-align: center;line-height:1;padding:10px 0">{{$index}}</td> */ @endphp
                <td style="line-height: 10pt;padding: 3px 10px 3px 10px;font-size:8pt;word-break:break-word">
                    {{ $item['item']['name'] }}<br>
                    @if($item['extra_description'] !== null)
                        <span style="font-size: 7pt;">{{ $item['extra_description'] }}</span>
                    @endif
                </td>
                <td style="line-height: 10pt;padding: 3px 0 3px 0;font-size:8pt;text-align: right">
                    {{ $item['quantity'] }}<br>
                    <span style="font-size: 6pt;">{{ $item['item']['unit'] }}(s)</span>
                </td>
                <td style="line-height: 10pt;padding: 1px 0 1px 0;font-size:8pt;text-align: right">@if(isset($item['rate'])) <span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($item['rate'], 2, '.', '') }} @endif</td>
                <td style="line-height: 10pt;padding: 1px 0 1px 0;font-size:8pt;text-align: right">@if(isset($item['rate'])) <span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($total_amount, 2, '.', '') }} @endif</td>
                @if( $estimate['discount_level'] == 'item' )
                    <td style="line-height: 10pt;padding: 3px 0 3px 0;font-size:8pt;text-align: right">
                        <span id="symbol">{!! htmlentities($symbol) !!}</span>{!! $discount !!}
                    </td>
                @endif
                <td style="line-height: 10pt;padding: 3px 0 3px 0;font-size:8pt;text-align: right">
                    @if(isset($item['tax_amount']))
                        <span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($item['tax_amount'], 2, '.', '') }}
                    @else <span id="symbol">{!! htmlentities($symbol) !!}</span>0.00 @endif
                </td>
                <td style="text-align: right;line-height: 10pt;padding: 3px 5px 3px 0;font-size:8pt">
                    <span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($final_amount, 2, '.', '') }}
                </td>
            </tr>
            <!-- @php
                if ($index == 18 ){
                    echo "</table>";
                    echo '<div style="page-break-before:always;"> </div>';
                    echo '<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 20px;">';
                    echo '<thead>';
                    echo '<tr>';
                        echo '<th style="width: 5%;text-align:center;line-height:1;">#</th>';
                        echo '<th style="line-height:0.5;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Item</th>';
                        echo '<th style="width: 9%;text-align:right;height:20px;font-size:8pt">Quantity</th>';
                        echo '<th style="width: 15%;font-size:8pt;padding-left: 13px;text-align: right">Price</th>';
                        if($estimate['discount_level'] == 'item'){
                            echo '<th style="width: 9%;font-size:8pt;text-align: right">Discount</th>';
                        }else{
                            echo '<th style="width: 9%;font-size:8pt;text-align: right">Tax(%)</th>';
                        }
                        echo '<th style="width: 15%;text-align:right;padding-right: 10px;font-size:8pt">Amount</th>';
                    echo '</tr>';
                    echo '</thead>';
                }

            @endphp -->
        @endforeach
        @php
            echo "<br />";
        @endphp
    @endif
</table>
<!-- Tfoot -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0">
    @if($estimate['discount_level'] == 'item')
        <tr>
            <td style="width: 20%;line-height:0.5;padding: 10px 0;font-size:8pt"><b>Total Products: {{count($estimate['estimates_details'])}}</b></td>
            <td style="width: 20%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:center"><b>Total Quantity: </b></td>
            <td style="width: 13%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>{{$totalQuantity}}</b></td>
            <td style="width: 11%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> &nbsp;</td>
            <td style="width: 11%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> &nbsp;</td>
            <td style="width: 18%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>Sub Total</b></td>
            <td style="line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right;width:14.1%"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($final_sub_total, 2, '.', '') }}</td>
        </tr>
    @else
        <tr>
            <td style="width: 20%;line-height:0.5;padding: 10px 0;font-size:8pt"><b>Total Products: {{count($estimate['estimates_details'])}}</b></td>
            <td style="width: 30%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:center"><b>Total Quantity: </b></td>
            <td style="width: 13%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>{{$totalQuantity}}</b></td>
            <td style="width: 11%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> &nbsp;</td>
            <td style="width:94px;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>Sub Total</b></td>
            <td style="line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($final_sub_total, 2, '.', '') }}</td>
        </tr>
    @endif
</table>
<!-- Tfoot -->

<!-- Terms and condition  -->
<table style="width: 100%;margin-top: -10px;">
    <tr valign="top" style="margin-top:10px">
        <td style="line-height:10pt ;padding: 5px 0; font-size:8pt">

            @if($estimate['customer_note'])
                <b>MEMO</b> <br>
                <span style="word-break: break-word">
                    @php echo html_entity_decode(nl2br($estimate['customer_note'])) @endphp
                </span> <br><br>
            @endif

            @if($estimate['terms_and_condition'])
                <b>TERMS & CONDITIONS</b> <br>
                <span>
                    @php echo html_entity_decode(nl2br($estimate['terms_and_condition'])) @endphp
                        </span>
            @endif

        </td>

        <td style="width: 18%;line-height:0.5;padding: 5px 0;font-size:8pt">   </td>
        <td valign="top" style="width: 35%;line-height:0;padding: 5px 0;font-size:8pt;">
            @if($estimate['discount_transaction_level'] != 0)
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Discount
                            @if( $estimate['discount_type'] == 'percent' )
                                ({{ $estimate['discount_transaction_level'] }}%)
                            @elseif( $estimate['discount_type'] == 'amount' )
                                <span id="symbol">{!! htmlentities($symbol) !!}</span>
                            @endif
                        </td>
                        <td style="color: red; text-align:right;padding: 5px 0 5px 0;">
                            @if( $estimate['discount_type'] == 'percent' )
                                {!! htmlentities("(-) ") !!}{{ number_format(($final_sub_total*$estimate['discount_transaction_level'])/100, 2, '.', '') }}
                            @elseif( $estimate['discount_type'] == 'amount' )
                                {!! htmlentities("(-) ") !!}{{ number_format($estimate['discount_transaction_level'], 2, '.', '') }}
                            @endif
                        </td>
                    </tr>
                </table>
            @endif
            @if(  $estimate['shipping_charge'] != 0 )
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Shipping Charges</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($estimate['shipping_charge'], 2, '.', '') }}</td>
                    </tr>
                </table>
            @endif
            <table style="width: 100%;margin-top:0;border-bottom:1px solid #000;border-top:1px solid #000;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;line-height:8pt;width:159px;text-align:right"><b>Total</b></td>
                    <td style="text-align:right;padding: 5px 0px 5px 0;line-height:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($estimate['total'], 2, '.', '') }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- Terms and condition  -->
<!-- /-estimate item details -->
</body>

</html>