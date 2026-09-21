<!DOCTYPE html>
@php
     $vendorAddress = null;
     $billingAddress = null;
     $shippingAddress = null;

     if(count($bill['vendor']['contact_addresses']) > 0){
      $vendorAddress =  $bill['vendor']['contact_addresses'];
      foreach ($vendorAddress as $value) {
          if($value['address_type'] === 'billing'){
                 $billingAddress = $value;
           } elseif ($value['address_type'] === 'shipping'){
                 $shippingAddress = $value;
           }
         }
     }
     //$billingAddress = json_decode($billingAddress, true);
    //$shippingAddress = json_decode($shippingAddress, true);
     $symbol = $bill['symbol'];
     $statusStyle = GetStatusStyle( $bill['status'], 'bill');
     $subTotal = 0.0;
     $totalTax = 0.0;
     $taxSummary = [];
     $totalIndex = 0;
     $totalQuantity = 0;
     $pdfSettingsPreference = GetPdfSettings($bill['organization']);
     $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
     $Adjustment_Amount = number_format($bill[ 'adjustment' ], 2, '.', '');
@endphp
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{--<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">--}}
    <title> {{ $bill[ 'bill_no' ] }}</title>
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
            @if(!empty($bill['organization']['logo']))
                @if($bill['organization']['created_by_platform'] == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $bill['organization']['logo'] }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $bill['organization']['logo'] }}">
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
                            {{--{!! wordwrap($bill['organization'][ 'name' ], 30, '<br>', true) !!}--}}
                            <b style="text-align: right; width: 100%;line-height: 13pt;">{{$bill['organization']['name']}} </b> <br>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="width:170px;padding:0px; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            {!! wordwrap($bill['organization'][ 'company_street' ], 35, '<br>', true) !!}
                            @if(isset($bill['organization']['company_city']))
                                @php /*{!! wordwrap($bill['organization']['company_city'].', '.getStateName($bill['organization']['company_province'],'short'). ' ' . $bill['organization']['company_postal_code'].(($bill['organization']['company_province'] || $bill['organization']['company_postal_code']) ? ', ':'')) !!} */@endphp
                                {!! wordwrap($bill['organization']['company_city'].', '.$bill['organization']['company_province']. ' ' . $bill['organization']['company_postal_code']) !!}
                                @if($pdfSettingsPreference['country'])
                                    {{(($bill['organization']['company_province'] || $bill['organization']['company_postal_code']) ? ', ':'')}}
                                @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($bill['organization']['country']['country_name']))
                                    {!! wordwrap($bill['organization']['country']['country_name']) !!} <br>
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
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($bill['organization'][ 'phone' ], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $bill['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($bill['organization']['license_no']) ? $bill['organization']['license_no'] : 'N/A'}}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
    <!-- /-organization details and logo -->
    <!-- shipping and package details -->
</table>
<!-- hr -->
{{--<table style="width: 100%">--}}
    {{--<tr style="width: 100%;">--}}
    {{--<!-- <p style="{{$statusStyle}};height:33px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:43%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: bold;width:auto;">Bill <span style="font-size: 10pt;line-height:10pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-2px;right: 10px;background-color:#000;color:#FFF;font-weight:bold">{{$bill['status']}}</span></p> -->--}}
    {{--<!-- <span style="width:10px;height:16px;background:#fff;position: absolute;top:-17px;left:auto;right:33.8%"></span> </span> -->--}}
        {{--<td colspan="2"  style="border:1px solid ;position: relative;">--}}
            {{--<p style="{{$statusStyle}};height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: 700">Bill <span style="font-size: 10pt;line-height:14px;display:inline-block;height:14px;padding: 2px 10px 4px 10px;text-transform: capitalize;background-color:#000;color:#FFF;font-weight:bold">{{$bill['status']}} <span style="width:10px;height:16px;background:#fff;margin-left:5%"></span></p>--}}
                      {{----}}
        {{--</td>--}}
    {{--</tr>--}}
{{--</table>--}}
<table style="width: 100%;">
    <tr style="width: 100%;">
        <td colspan="2" style="border:1px solid ;position: relative;">
            <p style="{{$statusStyle}};height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: 700">Bill <span style="font-size: 10pt;line-height:12pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-4px;right: 10px;background-color:#000;color:#FFF;font-weight:700">{{ $bill['status']}}</span></p>
        </td>
    </tr>
</table>

<!-- /-hr -->
<!-- /-shipping and package details -->

<table style="width: 100%;table-layout:fixed;margin-top: 10px;">
    <tr>
        <td style="font-size: 8pt;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2" style="height:15pt;vertical-align: top;"><b>Bill From </b></td></tr>
                <tr valign="top"><td colspan="2" style="height:15pt;"><b>{{ $bill['vendor'][ 'company_name' ] ? $bill['vendor'][ 'company_name' ] : $bill['vendor'][ 'display_name' ] }}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] :  $bill['vendor'][ 'display_name' ] }}
                        @else
                            {{ $bill['vendor'][ 'display_name' ] }}
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress && $billingAddress['street'])
                            @php echo wordwrap(nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)), 35, '<br>', true) @endphp
                        @elseif($shippingAddress && $shippingAddress['street'])
                            @php echo wordwrap(nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)), 35, '<br>', true) @endphp
                        @else
                            @if($pdfSettingsPreference['country'])
                                {{$bill['organization']['country']['country_name']}}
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
                        @elseif(isset($bill['vendor'][ 'work_phone' ]) && !empty($bill['vendor'][ 'work_phone' ]))
                            {{ $bill['vendor'][ 'work_phone' ] }}
                        @elseif(isset($bill['vendor'][ 'work_phone_secondary' ]) && !empty($bill['vendor'][ 'work_phone_secondary' ]))
                            {{ $bill['vendor'][ 'work_phone_secondary' ] }}
                        @elseif(isset($bill['vendor'][ 'mobile' ]) && !empty($bill['vendor'][ 'mobile' ]))
                            {{ $bill['vendor'][ 'mobile' ] }}
                        @elseif(isset($bill['vendor'][ 'mobile_secondary' ]) && !empty($bill['vendor'][ 'mobile_secondary' ]))
                            {{ $bill['vendor'][ 'mobile_secondary' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                {{--<tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="padding:0px 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">{{ $bill['vendor'][ 'mobile' ] }}</td>
                </tr>--}}
            </table>
        </td>
        <td style="font-size: 8pt;padding: 0 10px 0 10px;">
        </td>
        <td valign="top" style="font-size: 8pt;padding: 0 10px 0 10px;">
            <table>
                <tr><td colspan="2" style="height:15pt">&nbsp;</td></tr>
                <tr valign="top"><td colspan="2" style="height:15pt"><b style="font-size: 8pt;padding-left: 43px;">Details</b></td></tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Bill No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $bill[ 'bill_no' ] }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;"> Bill Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ App\Helpers\formatDate($bill['bill_date'], $bill['organization']) }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Due Date &nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">
                        {{(isset($bill['due_date'])) ? App\Helpers\formatDate($bill['due_date'], $bill['organization']) : ''}}
                    </td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;"> Order No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ (isset($bill[ 'order_no' ]) && $bill[ 'order_no' ] != "") ? $bill[ 'order_no' ] : '' }} </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<!-- package items details -->
<table id="table_lsiting" style="width:100%;border-collapse: collapse;border-spacing:0;margin-top: 10px;margin-bottom: 0;">
    <thead>
    <tr>
        <!-- <th style="width: 5%;text-align:center;line-height:1;">#</th> -->
        <th style="line-height:13px;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Product</th>
        <th style="line-height:13px;width: 15%;text-align:right;height:20px;font-size:8pt">Quantity</th>
        <th style="line-height:13px;width: 15%;text-align:right;font-size:8pt;">Price</th>
        <th style="line-height:13px;width: 5%;text-align:right;padding-right: 10px;font-size:8pt">Amount</th>
    </tr>
    </thead>
    @foreach( $bill[ 'bill_item_details' ] as $index => $item )

        <tr>
            <!-- <td style="text-align: center;line-height:1;padding:10px 0">1</td> -->
            <td style="line-height: 1;padding: 3px 10px 3px 10px;font-size:8pt;word-break:break-word;">
                {{ $item[ 'item' ][ 'name' ] }}<br>
                @if($item['extra_description'] !== null)
                <!-- <p>flkajkhdf  {{ $item['extra_description'] }}</p> -->
                    <span style="font-size:7pt; word-break: break-all;word-wrap: break-word;">{{ $item['extra_description'] }}</span>
                @endif
            </td>
            <td style="width: 5%;text-align: right;line-height: 1;font-size:8pt;">
                {{ $item[ 'quantity' ] }}<br>
                <span style="font-size:6pt;word-break:break-all;white-space:break-spaces">{{ $item[ 'item' ][ 'unit' ] }}(s)</span>
            </td>
            <td style="width: 15%;text-align:right;line-height: 1;padding: 3px 0;font-size:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($item[ 'rate' ], 2, '.', '') }}</td>
            <td style="width: 15%;text-align:right;line-height: 1;padding: 3px 0;padding-right:10px;font-size:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($item[ 'quantity' ] * $item[ 'rate' ], 2, '.', '') }}</td>
        </tr>
        @php
            $tax = 0;
            $subTotal += $item['quantity'] * $item['rate'];
            $tax += (($item['quantity'] * $item['rate']) * $item['tax_rate']) / 100;
            $totalTax += $tax;
            if ($item['tax_id']) {
                $taxSummary[$item['tax']['id']]['name'] = $item['tax']['name'];
                $taxSummary[$item['tax']['id']]['rate'] = $item['tax']['rate'];
                $taxSummary[$item['tax']['id']]['total'] = isset($taxSummary[$item['tax']['id']]['total']) ?
                $taxSummary[$item['tax']['id']]['total'] + $tax : $tax;
            }
            $totalQuantity = $item['quantity'] + $totalQuantity;
            $totalIndex = count($bill[ 'bill_item_details' ]);
        @endphp
    @endforeach
</table>


<!-- /-package item details -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0px;border-collapse: collapse;">
    <tr>
        <td style="width:20%;line-height:0.5;padding: 10px 0;font-size:8pt"><b>Total Products: {{$totalIndex}}</b></td>
        <td style="width:12%;line-height:0.5;padding: 10px 0;font-size:8pt"></td>
         <td style="width:32%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:center"><b>Total Quantity: </b></td>
         <td style="width: 16%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>{{$totalQuantity}}</b></td>
         <!-- <th style="width: 4%;font-size:8pt;padding-left: 13px;text-align: right;margin-bottom:0;padding-bottom:0">&nbsp;</th> -->
        <td style="width: 19%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>Sub Total</b></td>
        <td style="width: 15%;;line-height:0.5;padding: 5px 5px 5px 0;font-size:8pt;text-align:right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format((float)$subTotal, 2, '.', '') }}</td>
    </tr>
</table>
<!-- Terms and condition  -->
<table style="width: 100%;margin-top: -10px;border-collapse: collapse;">
    <tr valign="top">
        <td style="line-height:1;padding: 5px 0;font-size:8pt">
                @if(isset($bill[ 'note' ]) && $bill[ 'note' ])
                   <b>NOTES</b> <br>
                    <span>
                       @php echo html_entity_decode(nl2br($bill['note'])) @endphp
                    </span><br><br>
                @endif
                @if(isset($bill['terms_and_condition']) && $bill[ 'terms_and_condition' ])
                        <b>TERMS & CONDITIONS</b> <br>
                        <span>
                            @php echo html_entity_decode(nl2br($bill['terms_and_condition'])) @endphp
                        </span>
                        <br><br>
                @endif
            Thank You for the payment.
        </td>

        <td style="width: 18%;line-height:0.5;padding: 5px 0;font-size:8pt">   </td>
        <td style="width: 35%;line-height:0;padding: 5px 0;font-size:8pt;">
            @foreach( $taxSummary as $taxValue )
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;padding:0 0 5px 0;text-align:right" valign="top">
                        <td style="width:159px;text-align:right;word-break: break-word;vertical-align:top;line-height: 5px;">{{ $taxValue['name']}} ({{ $taxValue['rate']}}%)</td>
                        <td valign="top" style="vertical-align:top;text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($taxValue['total'], 2, '.', '')}}</td>
                    </tr>
                </table>
            @endforeach
            <table style="width: 100%;margin-top:0" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:162px;text-align:right">Discount
                        @if ($bill['discount_type'] == 'amount')
                             <span id="symbol">{!! htmlentities($symbol) !!}</span>
                        @else
                           ({{$bill['discount_transaction_level']}}%)
                        @endif
                    </td>
                    <td style="color: red; text-align:right;padding: 5px 5px 5px 0;">
                        @if ($bill['discount_type'] == 'amount')
                            {!! htmlentities("(-) ") !!}{{ number_format($discount, 2, '.', '') }}
                        @else
                            {!! htmlentities("(-) ") !!}{{ number_format($discount, 2, '.', '') }}
                        @endif
                    </td>
                </tr>
            </table>
            @if ($bill['adjustment'] != 0)
                <table style="width: 100%;margin-top:0" valign="top">
                @if ($bill['adjustment'] >= 0)
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($bill[ 'adjustment' ], 2, '.', '') }}</td>
                    </tr>
                @else
                <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="color: red; text-align:right;padding: 5px 5px 5px 0;">{!! htmlentities("(-) ") !!} {!! htmlentities(substr($Adjustment_Amount, 1)) !!} </td>
                    </tr>
                @endif
                </table>
            @else
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>0.00</td>
                    </tr>
                </table>
            @endif
            <table style="width: 100%;margin-top:0;border-top:1px solid #000;padding-top: 10px;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:159px;text-align:right"><b>Total</b></td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($bill[ 'total' ], 2, '.', '') }}</td>
                </tr>
            </table>
            <table style="width: 100%;margin-top:0;border-collapse: collapse;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Payment Made</td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($bill[ 'total' ] - $bill[ 'balance_due' ], 2, '.', '') }}</td>
                </tr>
            </table>
            <table style="width: 100%;margin-top:0;border-bottom:1px solid #000;border-top:1px solid #000;border-collapse: collapse;" valign="top">
                <tr style="width: 100%;" valign="top">
                    <td style="padding: 5px 0 5px 0;line-height:8pt;width:159px;text-align:right"><b>Balance Due</b></td>
                    <td style="text-align:right;padding: 5px 5px 5px 0;line-height:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($bill[ 'balance_due' ], 2, '.', '') }}</td>
                </tr>
            </table>
        </td>
        <!-- <td style="width: 10%;text-align: right;line-height:1;padding: 10px 10px 10px 0;font-size:10pt"><b>333</b></td> -->
    </tr>
</table>
<!-- Terms and condition  -->


</body>

</html>