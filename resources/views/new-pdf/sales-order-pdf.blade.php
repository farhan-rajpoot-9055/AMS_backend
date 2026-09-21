<!DOCTYPE html>
@php
    $billingAddress = !empty($salesOrder['billing_address']) ? $salesOrder['billing_address']: null;
    $shippingAddress = !empty($salesOrder['shipping_address']) ? $salesOrder['shipping_address']: null;
    $billingAddress = json_decode($billingAddress, true);
    $shippingAddress = json_decode($shippingAddress, true);
    $symbol = $salesOrder['organization']['get_currency']['symbol'];
    $subTotal = 0.0;
    $taxSummary = [];
    $totalIndex = 0;
    $totalQuantity = 0;
    $statusStyle = GetStatusStyle( $salesOrder['status'], 'sale-order');
    $pdfSettingsPreference = GetPdfSettings($salesOrder['organization']);
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
    $Adjustment_Amount =  number_format($salesOrder['adjustment'], 2, '.', '');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet"> -->
    <title> {{ $salesOrder['sales_order_no'] }}</title>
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
    </style>
</head>

<body>
<table style="width: 100%;height: 150px;">
    <!-- organization details and logo -->
    <tr style="width: 100%;">
        <td style="width: 50%;vertical-align: top;">
            @if(!empty($salesOrder['organization']['logo']))
                @if($salesOrder['organization']['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $salesOrder['organization']['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $salesOrder['organization']['logo'] }}">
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
                            @if(isset($salesOrder['organization']['name']) && !empty($salesOrder['organization']['name']))
                                <b style="text-align: right; width: 100%;line-height: 13pt">{{$salesOrder['organization']['name']}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            @if(isset($salesOrder['organization']['company_street']) && !empty($salesOrder['organization']['company_street']))
                                {!! wordwrap($salesOrder['organization']['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($salesOrder['organization']['company_city']) && !empty($salesOrder['organization']['company_city']))
                                {!! wordwrap($salesOrder['organization']['company_city'], 50, '<br>', true) !!}
                                    {{(($salesOrder['organization']['company_province'] || $salesOrder['organization']['company_postal_code']) ? ', ':'')}}
                            @endif
                            @if((isset($salesOrder['organization']['company_province']) || isset($salesOrder['organization']['company_postal_code'])) && (!empty($salesOrder['organization']['company_province']) || !empty($salesOrder['organization']['company_postal_code'])))
                                @php /*{!! getStateName($salesOrder['organization']['company_province'],'short') !!} {{$salesOrder['organization']['company_postal_code']}}{{(($salesOrder['organization']['company_province'] || $salesOrder['organization']['company_postal_code']) ? ', ':'')}} */ @endphp
                                {!! $salesOrder['organization']['company_province'] !!} {{$salesOrder['organization']['company_postal_code']}}
                                    @if($pdfSettingsPreference['country'])
                                        {{(($salesOrder['organization']['company_province'] || $salesOrder['organization']['company_postal_code']) ? ', ':'')}}
                                    @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($salesOrder['organization']['country']) && !empty($salesOrder['organization']['country']['country_name']))
                                    {{$salesOrder['organization']['country']['country_name']}} <br>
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
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($salesOrder['organization']['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $salesOrder['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($salesOrder['organization']['license_no']) ? $salesOrder['organization']['license_no'] : 'N/A'}}</td>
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
            <p style="{{$statusStyle}};height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: bold">Sales Order <span style="font-size: 10pt;line-height:12pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-5px;right: 10px;background-color:#000;color:#FFF;font-weight:bold">{{ $salesOrder['status']}}</span></p>
        </td>
    </tr>
</table>
<!-- /-hr -->
<table style="margin-top:20px;width: 100%;table-layout:fixed;word-wrap: break-word">
    <tr>
        <td style="font-size: 8pt;border-right:1px solid #E9E9E9;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2"><b>Bill To </b></td></tr>
                <tr><td colspan="2"><b>{{ $salesOrder['contact']['company_name'] ? $salesOrder['contact']['company_name'] : $salesOrder['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] : $salesOrder['display_name']}}
                        @else
                            {{$salesOrder['display_name']}}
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
                                {{$salesOrder['organization']['country']['country_name']}}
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
                        @elseif(isset($salesOrder['contact'][ 'work_phone' ]) && !empty($salesOrder['contact'][ 'work_phone' ]))
                            {{ $salesOrder['contact'][ 'work_phone' ] }}
                        @elseif(isset($salesOrder['contact'][ 'work_phone_secondary' ]) && !empty($salesOrder['contact'][ 'work_phone_secondary' ]))
                            {{ $salesOrder['contact'][ 'work_phone_secondary' ] }}
                        @elseif(isset($salesOrder['contact'][ 'mobile' ]) && !empty($salesOrder['contact'][ 'mobile' ]))
                            {{ $salesOrder['contact'][ 'mobile' ] }}
                        @elseif(isset($salesOrder['contact'][ 'mobile_secondary' ]) && !empty($salesOrder['contact'][ 'mobile_secondary' ]))
                            {{ $salesOrder['contact'][ 'mobile_secondary' ] }}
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
                <tr><td colspan="2" style="font-size: 8pt"><b>{{ $salesOrder['contact']['company_name'] ? $salesOrder['contact']['company_name'] : $salesOrder['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    @if($shippingAddress)
                        <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;"> {{$shippingAddress['attention'] ? $shippingAddress['attention'] : $salesOrder['display_name']}}</td>
                    @else
                        <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;"> {{$salesOrder['display_name']}}</td>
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
                        @elseif(isset($salesOrder['contact'][ 'work_phone' ]) && !empty($salesOrder['contact'][ 'work_phone' ]))
                            {{ $salesOrder['contact'][ 'work_phone' ] }}
                        @elseif(isset($salesOrder['contact'][ 'work_phone_secondary' ]) && !empty($salesOrder['contact'][ 'work_phone_secondary' ]))
                            {{ $salesOrder['contact'][ 'work_phone_secondary' ] }}
                        @elseif(isset($salesOrder['contact'][ 'mobile' ]) && !empty($salesOrder['contact'][ 'mobile' ]))
                            {{ $salesOrder['contact'][ 'mobile' ] }}
                        @elseif(isset($salesOrder['contact'][ 'mobile_secondary' ]) && !empty($salesOrder['contact'][ 'mobile_secondary' ]))
                            {{ $salesOrder['contact'][ 'mobile_secondary' ] }}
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
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Order No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $salesOrder[ 'sales_order_no' ]}}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Order Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">
                        @if(isset($salesOrder['order_date']))
                            {{ App\Helpers\formatDate($salesOrder['order_date'], $salesOrder['organization']) }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Reference&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">
                        @if(isset($salesOrder['reference']) && $salesOrder['reference'] != "")
                            {{ $salesOrder['reference'] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Sales Rep&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    {{--<td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $salesOrder['sales_person'] ? $salesOrder['sales_person']['name'] : ''}}</td>--}}
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{(count($salesOrder['sales_person']) > 0) ? $salesOrder['sales_person'][0]['users']['name'] : ''}}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- package items details -->
<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0; margin-top: 20px; margin-bottom: 0mm;">
    <thead>
    <tr>
        <!-- <th style="width: 5%;text-align:center;line-height:1;">#</th> -->
        <th style="line-height:0.5;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Item</th>
        <th style="width: 9%;text-align:right;height:20px;font-size:8pt">Quantity</th>
        <th style="width: 15%;font-size:8pt;padding-left: 13px;text-align: right">Price</th>
        @if($salesOrder['discount_level'] == 'item')
            <th style="width: 9%;font-size:8pt;text-align: right">Discount</th>
        @else
            <th style="width: 9%;font-size:8pt;text-align: right">Tax(%)</th>
        @endif
        <th style="width: 15%;text-align:right;padding-right: 10px;font-size:8pt">Amount</th>
    </tr>
    </thead>
    @if(isset($salesOrder['sales_order_details']))
        @foreach( $salesOrder['sales_order_details'] as $index => $item )
            <tr>
            @php /*<td style="text-align: center;line-height:1;padding:10px 0">{{$index}}</td> */ @endphp
            <td style="line-height: 1;padding: 3px 10px 3px 10px;font-size:8pt">
                {{ $item['items']['name'] }}<br>
                @if($item['extra_description'] !== null)
                    <span style="font-size: 7pt;">{{ $item['extra_description'] }}</span>
                @endif
            </td>
            <td style="line-height: 1;padding: 3px 0 3px 0;font-size:8pt;text-align: right">
                {{ $item['quantity'] }}<br>
                <span style="font-size: 6pt;">{{ $item['items']['unit'] }}(s)</span>
            </td>
            <td style="line-height: 1;padding: 3px 0 3px 0;font-size:8pt;text-align: right">@if(isset($item['rate'])) {!! htmlentities($symbol) !!}{{ number_format($item['rate'], 2, '.', '') }} @endif</td>
            @if( $salesOrder['discount_level'] == 'item' )
                <td style="line-height: 1;padding: 3px 0 3px 0;font-size:8pt;text-align: right">
                    @if( $item['discount_type'] == 'percent' )
                        {{ $item['discount_item_level']  }}%
                    @elseif( $item['discount_type'] == 'amount' )
                        <span>{!! htmlentities($symbol) !!}{{ number_format($item['discount_item_level'], 2, '.', '')  }}</span>
                    @else
                        -
                    @endif
                </td>
            @else
                    <td style="line-height: 1;padding: 3px 0 3px 0;font-size:8pt;text-align: right">@if(isset($item['tax']['rate'])) {{ $item['tax']['rate'] ? number_format($item['tax']['rate'], 2, '.', '')."%" : "-" }}@else - @endif</td>
            @endif
            <td style="text-align: right;line-height: 1;padding: 3px 5px 3px 0;font-size:8pt">
                @if( $salesOrder['discount_level'] != 'item' )
                    {!! htmlentities($symbol) !!}{{ number_format($item['quantity'] * $item['rate'], 2, '.', '') }}
                @else
                    @php
                        $total_amount = number_format($item['quantity'] * $item['rate'], 2, '.', '');
                    @endphp
                    @if($item['discount_type'])
                        {!! htmlentities($symbol) !!}{!! getItemTotalAmount($item['discount_type'],$item['discount_item_level'],$total_amount) !!}
                    @else
                        {!! htmlentities($symbol) !!}{!! getItemTotalAmount($salesOrder['discount_type'],$item['discount_item_level'],$total_amount) !!}
                    @endif
                @endif
            </td>
        </tr>
        @php
            if ($index == 18 ){
                echo "</table>";
                echo '<div style="page-break-before:always;"> </div>';
                echo '<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 20px;">';
                echo '<thead>';
                echo '<tr>';
                    echo '<!-- <th style="width: 5%;text-align:center;line-height:1;">#</th> -->';
                    echo '<th style="line-height:0.5;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Item</th>';
                    echo '<th style="width: 9%;text-align:right;height:20px;font-size:8pt">Quantity</th>';
                    echo '<th style="width: 15%;font-size:8pt;padding-left: 13px;text-align: right">Price</th>';
                    if($salesOrder['discount_level'] == 'item'){
                        echo '<th style="width: 9%;font-size:8pt;text-align: right">Discount</th>';
                    }else{
                        echo '<th style="width: 9%;font-size:8pt;text-align: right">Tax(%)</th>';
                    }
                    echo '<th style="width: 15%;text-align:right;padding-right: 10px;font-size:8pt">Amount</th>';
                echo '</tr>';
                echo '</thead>';
            }

        @endphp

        @php
            $totalIndex = count($salesOrder['sales_order_details']);
            $totalQuantity = $item['quantity'] + $totalQuantity;
            $amount = 0;
            if(isset($item['quantity'])){
                $amount = 0;
                if($item['discount_type']){
                    if($item['discount_type'] === 'percent'){
                        $totalDiscount = ((($item['quantity'] * $item['rate']) * $item['discount_item_level']) / 100);
                        $amount = ($item['quantity'] * $item['rate']) - $totalDiscount;
                    }else{
                        $amount = ($item['quantity'] * $item['rate']) - $item['discount_item_level'];
                    }
                }else if ($salesOrder['discount_type'] === 'percent') {
                    $totalDiscount = ((($item['quantity'] * $item['rate']) * $item['discount_item_level']) / 100);
                    $amount = ($item['quantity'] * $item['rate']) - $totalDiscount;
                }
                else if ($salesOrder['discount_type'] === 'amount') {
                    $amount = ($item['quantity'] * $item['rate']) - $item['discount_item_level'];
                }

                $subTotal += ($salesOrder['discount_level'] == 'item') ? $amount : $item['quantity'] * $item['rate'];
                //$subTotal += $item['quantity'] * $item['rate'];

                if ($item['tax_id']) {
                    $taxSummary[$item['tax']['id']]['name'] = $item['tax']['name'];
                    $taxSummary[$item['tax']['id']]['rate'] = $item['tax']['rate'];
                    //$amount = ($item['quantity'] * $item['rate']) - $item['discount_item_level'];
                    $amount = ($item['quantity'] * $item['rate']);
                    $taxSummary[$item['tax']['id']]['total'] = isset($taxSummary[$item['tax']['id']]['total']) ?
                    $taxSummary[$item['tax']['id']]['total'] + $item['tax_amount'] : $item['tax_amount'];
                }
            }
        @endphp
    @endforeach
        @php
            echo "<br />";
        @endphp
    @endif
</table>
<!-- Tfoot -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0">
    <tr>
    <td style="width: 28%;line-height:0.5;padding: 10px 0;font-size:8pt"><b>Total Items: {{$totalIndex}}</b></td>
-        <td style="width: 30%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:center"><b>Total Quantity </b></td>
-        <td style="width: 9%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>{{$totalQuantity}}</b></td>
-        <td style="width: 11%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> &nbsp;</td>
-        <td style="width: 18%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>Sub Total</b></td>
        <td style="width: 15%;;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right">{!! htmlentities($symbol) !!}{{ number_format($subTotal, 2, '.', '') }}</td>
    </tr>
</table>
<!-- Tfoot -->

<!-- Terms and condition  -->
<table style="width: 100%;margin-top: -10px;">
    <tr valign="top" style="margin-top:10px">
        <td style="line-height:1;padding: 5px 0;font-size:8pt">

                @if($salesOrder['customer_note'])
                <b>NOTES</b> <br>
                <span>
                    @php echo html_entity_decode(nl2br($salesOrder['customer_note'])) @endphp
                </span> <br><br>
                @endif

                @if($salesOrder['terms_and_condition'])
                        <b>TERMS & CONDITIONS</b> <br>
                        <span>
                    @php echo html_entity_decode(nl2br($salesOrder['terms_and_condition'])) @endphp
                        </span>
                @endif

        </td>

        <td style="width: 18%;line-height:0.5;padding: 5px 0;font-size:8pt">   </td>
        <td valign="top" style="width: 35%;line-height:0;padding: 5px 0;font-size:8pt;">
            @foreach( $taxSummary as $taxValue )
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;padding: 5px 0;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">{{ $taxValue['name']}} ({{ $taxValue['rate']}}%)</td>
                        <td style="text-align:right;padding: 5px 0 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($taxValue['total'], 2, '.', '')}}</td>
                    </tr>
                </table>
            @endforeach
            @if($salesOrder['discount_transaction_level'] != 0)
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Discount
                            @if( $salesOrder['discount_type'] == 'percent' )
                                ({{ $salesOrder['discount_transaction_level'] }}%)
                            @elseif( $salesOrder['discount_type'] == 'amount' )
                                ({!! htmlentities($symbol) !!})
                            @endif
                        </td>
                        <td style="color: red; text-align:right;padding: 5px 0 5px 0;">
                            @if( $salesOrder['discount_type'] == 'percent' )
                                {!! htmlentities("(-) ") !!}{{ number_format(($subTotal*$salesOrder['discount_transaction_level'])/100, 2, '.', '') }}
                            @elseif( $salesOrder['discount_type'] == 'amount' )
                                {!! htmlentities("(-) ") !!}{{ number_format($salesOrder['discount_transaction_level'], 2, '.', '') }}
                            @endif
                        </td>
                    </tr>
                </table>
            @endif
            @if( $salesOrder['adjustment'] != 0 )
                <table style="width: 100%;margin-top:0" valign="top">
                @if( $salesOrder['adjustment'] >= 0 )
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($salesOrder['adjustment'], 2, '.', '') }}</td>
                    </tr>
                @else 
                <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="color: red; text-align:right;padding: 5px 0px 5px 0;">{!! htmlentities("(-) ") !!}  {!! htmlentities( substr($Adjustment_Amount, 1)) !!} </td>
                    </tr>
                @endif
                </table>
            @else
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;">{!! htmlentities($symbol) !!}0.00</td>
                    </tr>
                </table>
            @endif
            @if(  $salesOrder['shipping_charge'] != 0 )
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Shipping Charges</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($salesOrder['shipping_charge'], 2, '.', '') }}</td>
                    </tr>
                </table>
            @endif
            <table style="width: 100%;margin-top:0;border-bottom:1px solid #000;border-top:1px solid #000;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;line-height:8pt;width:159px;text-align:right"><b>Total</b></td>
                    <td style="text-align:right;padding: 5px 0px 5px 0;line-height:8pt">{!! htmlentities($symbol) !!}{{ number_format($salesOrder['total'], 2, '.', '') }}</td>
                </tr>
            </table>
        </td>
        <!-- <td style="width: 10%;text-align: right;line-height:1;padding: 10px 10px 10px 0;font-size:10pt"><b>333</b></td> -->
    </tr>
</table>
<!-- Terms and condition  -->
<!-- /-package item details -->
</body>

</html>