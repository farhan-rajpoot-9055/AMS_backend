<!DOCTYPE html>
@php
    $billingAddress = !empty($invoice['billing_address']) ? $invoice['billing_address']: null;
    $shippingAddress = !empty($invoice['shipping_address']) ? $invoice['shipping_address']: null;
    $symbol = $invoice['organization']['get_currency']['symbol'];
    $billingAddress = $billingAddress ? json_decode($billingAddress, true) : null;
    $shippingAddress = $shippingAddress ? json_decode($shippingAddress, true) : null;
    $subTotal = 0.0;
    $taxSummary = [];
    $totalIndex = 0;
    $totalQuantity = 0;
    $statusStyle = GetStatusStyle( $invoice['status'],'invoice');
    $pdfSettingsPreference = GetPdfSettings( $invoice['organization']);
    $defaultLogoPDF='media/default_pdf_logo.png';
    $Adjustment_Amount =  number_format($invoice['adjustment'], 2, '.', '');
    $bucketUrl = ($invoice['organization']['created_by_platform'] == config('app.platformtype_name')) ? config('constants.AWS_S3_BUCKET_URL') : config('constants.AWS_S3_URL_IMS');
@endphp
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{--<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">--}}
    <title> {{ $invoice['invoice_no'] }}</title>
    <style>
        *{
            /*font-family: "Roboto";*/
            margin: 5px 0;

            /* padding-left:50px; */
            /* padding-right:15px; */
        }
        body{1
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
        }
    </style>
</head>

<body>
<table style="width: 100%;height: 150px;">
    <!-- organization details and logo -->
    <tr style="width: 100%;">
        <td style="width: 50%;vertical-align: top;">
            @if(!empty($invoice['organization']['logo']))
                <img style="max-height: 70px;" src="{{ $bucketUrl . $invoice['organization']['logo'] }}">
            @else
                <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
            @endif
        </td>
        <td style="width: 50%;text-align:right;vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width:100%;vertical-align: top;margin-bottom:20px;">
                    <tr style="font-weight: 700">
                        <td colspan="2" align="right" valign="top" style="margin:0;padding:0;font-size: 10pt;line-height: 10pt0pt;color: #000000;">
                            @if(isset($invoice['organization']['name']) && !empty($invoice['organization']['name']))
                                <b style="text-align: right; width: 100%;line-height: 10pt3pt;">{{$invoice['organization']['name']}} </b> <br>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 10pt0pt;text-align: right;color: #000000;">
                            @if(isset($invoice['organization']['company_street']) && !empty($invoice['organization']['company_street']))
                                {!! wordwrap($invoice['organization']['company_street'], 30, '<br>', true) !!}<br>
                            @endif
                            @if(isset($invoice['organization']['company_city']) && !empty($invoice['organization']['company_city']))
                                {!! wordwrap($invoice['organization']['company_city'], 50, '<br>', true) !!}{{(($invoice['organization']['company_province'] || $invoice['organization']['company_postal_code']) ? ', ':'')}}
                            @endif
                            @if((isset($invoice['organization']['company_province']) || isset($invoice['organization']['company_postal_code'])) && (!empty($invoice['organization']['company_province']) || !empty($invoice['organization']['company_postal_code'])))
                                @php /*{!! getStateName($invoice['organization']['company_province'],'short') !!} {{$invoice['organization']['company_postal_code']}}{{(($invoice['organization']['company_province'] || $invoice['organization']['company_postal_code']) ? ', ':'')}} */ @endphp
                                {!! $invoice['organization']['company_province'] !!} {{$invoice['organization']['company_postal_code']}}
                                @if($pdfSettingsPreference['country'])
                                    {{(($invoice['organization']['company_province'] || $invoice['organization']['company_postal_code']) ? ', ':'')}}
                                @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($invoice['organization']['country']) && !empty($invoice['organization']['country']['country_name']))
                                    {{$invoice['organization']['country']['country_name']}} <br>
                                @else
                                    {{"United States"}}<br>
                                @endif
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">
                            {{--Office:--}}
                        </td>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">{!! wordwrap($invoice['organization']['phone'], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $invoice['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;">{{($invoice['organization']['license_no']) ? $invoice['organization']['license_no'] : 'N/A'}}</td>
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
            <p style="{{$statusStyle}};height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: 700">Invoice <span style="font-size: 10pt;line-height:12pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-4px;right: 10px;background-color:#000;color:#FFF;font-weight:700">{{ $invoice['status']}}</span></p>
        </td>
    </tr>
</table>
<!-- /-hr -->
<table style="margin-top:20px;width: 100%;table-layout:fixed;word-wrap: break-word">
    <tr>
        <td style="font-size: 8pt; vertical-align:top; border-right:1px solid #E9E9E9;padding: 0 10px 0 0;">
            <table>
                <tr><td colspan="2"><b>Bill To</b></td></tr>
                <tr><td style="line-height: 10pt0pt;" colspan="2"><b>{{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] : $invoice['display_name']}}
                        @else
                            {{$invoice['display_name']}}
                        @endif
                    </td>
                </tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">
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
                    {{--<td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Office <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">
                        @if(isset($billingAddress['phone']) && !empty($billingAddress['phone']))
                            {{ $billingAddress['phone'] }}
                        @elseif(isset($shippingAddress['phone']) && !empty($shippingAddress['phone']))
                            {{ $shippingAddress['phone'] }}
                        @elseif(isset($invoice['customer'][ 'work_phone' ]) && !empty($invoice['customer'][ 'work_phone' ]))
                            {{ $invoice['customer'][ 'work_phone' ] }}
                        @elseif(isset($invoice['customer'][ 'work_phone_secondary' ]) && !empty($invoice['customer'][ 'work_phone_secondary' ]))
                            {{ $invoice['customer'][ 'work_phone_secondary' ] }}
                        @elseif(isset($invoice['customer'][ 'mobile' ]) && !empty($invoice['customer'][ 'mobile' ]))
                            {{ $invoice['customer'][ 'mobile' ] }}
                        @elseif(isset($invoice['customer'][ 'mobile_secondary' ]) && !empty($invoice['customer'][ 'mobile_secondary' ]))
                            {{ $invoice['customer'][ 'mobile_secondary' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>

                {{-- <tr>
                     <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                     <td valign="top" style="padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">+1 (202) 247-0193</td>
                 </tr>--}}
            </table>
        </td>
        <td style="font-size: 8pt; vertical-align: top; border-right:1px solid #E9E9E9;padding: 0 10px 0 0;">
            @if($pdfSettingsPreference['showShipTo'])
                <table>
                    <tr><td colspan="2"><b>Ship To</b></td></tr>
                    <tr><td colspan="2" style="line-height: 10pt0pt; font-size: 8pt"><b>{{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}</b></td></tr>
                    <tr>
                        {{--<td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                        @if($shippingAddress)
                            <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;"> {{$shippingAddress['attention'] ? $shippingAddress['attention'] : $invoice['display_name']}}</td>
                        @else
                            <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;"> {{$invoice['display_name']}}</td>
                        @endif
                    </tr>

                    <tr>
                        {{--<td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Address <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                        <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">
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
                        {{--<td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Office <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                        <td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">
                            @if (isset($shippingAddress['phone']) && !empty($shippingAddress['phone']))
                                {{ $shippingAddress['phone'] }}
                            @elseif(isset($billingAddress['phone']) && !empty($billingAddress['phone']))
                                {{ $billingAddress['phone'] }}
                            @elseif(isset($invoice['customer'][ 'work_phone' ]) && !empty($invoice['customer'][ 'work_phone' ]))
                                {{ $invoice['customer'][ 'work_phone' ] }}
                            @elseif(isset($invoice['customer'][ 'work_phone_secondary' ]) && !empty($invoice['customer'][ 'work_phone_secondary' ]))
                                {{ $invoice['customer'][ 'work_phone_secondary' ] }}
                            @elseif(isset($invoice['customer'][ 'mobile' ]) && !empty($invoice['customer'][ 'mobile' ]))
                                {{ $invoice['customer'][ 'mobile' ] }}
                            @elseif(isset($invoice['customer'][ 'mobile_secondary' ]) && !empty($invoice['customer'][ 'mobile_secondary' ]))
                                {{ $invoice['customer'][ 'mobile_secondary' ] }}
                            @else
                                &nbsp;
                            @endif
                        </td>
                    </tr>
                    {{--<tr>
                        <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                        <td valign="top" style="padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;">+1 (202) 247-0193</td>
                    </tr>--}}
                </table>
            @endif
        </td>
        <td valign="top" style="font-size: 10pt;padding: 0 10px 0 10px;">
            <table>
                <tr><td><b style="font-size: 8pt;padding-left: 33px;">Details</b></td></tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt; line-height: 10pt;color: #000000;margin-top:0;text-align: right;">Invoice No.  &nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 10pt;color: #000000;margin-top:0;text-align: right;">{{ $invoice[ 'invoice_no']}}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">Invoice Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;"> {{ App\Helpers\formatDate($invoice['invoice_date'], $invoice['organization']) }} </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;"> Order No&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">{{ $invoice['order_no'] }} </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">Due Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">{{ App\Helpers\formatDate($invoice['due_date'], $invoice['organization']) }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">Sales Rep&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">{{ $invoice['sales_person'] ? $invoice['sales_person']['name'] : ''}}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">Terms&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 10pt0pt;color: #000000;margin-top:0;text-align: right;">{{ $invoice['invoice_term_name'] }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<!-- package items details -->
<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 10px;">
    <thead>
    <tr>
        <!-- <th style="width: 5%;text-align:center;line-height:1;">#</th> -->
        <th style="width: 59%;line-height:0.5;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">{{$invoice['item_column_name']}}</th>
        <th style="width: 9%;text-align:right;height:20px;font-size:8pt">Quantity</th>
        <th style="width: 15%;font-size:8pt;padding-left: 13px;text-align: right">Price</th>
        @if($invoice[ 'discount_level' ] == 'item')
            <th style="width: 9%;text-align: right;font-size:8pt;">Discount</th>
        @endif
        <th style="width: 15%;text-align:right;padding-right: 10px;font-size:8pt">Amount</th>
    </tr>
    </thead>
    @foreach( $invoice['invoice_details'] as $index => $item )
        <tr>
            @php /*<td style="text-align: center;line-height:1;padding:10px 0">{{$index}}</td> */ @endphp
            <td style="width: 59%;line-height: 10pt;padding: 3px 10px 3px 10px;font-size:8pt">
                {{ $item['item_name'] }}<br>
                @if($item['extra_description'] !== null)
                    <span style="font-size: 7pt;">{{ $item['extra_description'] }}</span>
                @endif
            </td>
            <td style="line-height: 10pt;padding: 3px 0 3px 0;font-size:8pt;text-align: right">
                {{ $item['quantity'] }}<br>
                <span style="font-size: 6pt;">{{ $item['item']['unit'] }}(s)</span>
            </td>
            <td style="line-height: 10pt;padding: 3px 0 3px 0;font-size:8pt;text-align: right">{!! htmlentities($symbol) !!}{{ number_format($item[ 'rate' ], 2, '.', '') }}</td>
            @if($invoice[ 'discount_level' ] == 'item')
                <td style="text-align: right;font-size:8pt;">
                    @if($item['discount_type']== 'amount')
                        {!! htmlentities($symbol) !!}{{ number_format($item[ 'discount_item_level' ], 2, '.', '') }}
                    @else
                        {{ $item[ 'discount_item_level' ] }}{{ '%' }}
                    @endif

                </td>
            @endif
            <td style="text-align: right;line-height: 10pt;padding: 3px 5px 3px 0;font-size:8pt">
                @if( $invoice['discount_level'] != 'item' )
                    {{--@if(isset($item['amount'])) {{ $item['amount'] }} @endif--}}
                    {!! htmlentities($symbol) !!}{{ number_format($item['quantity'] * $item['rate'], 2, '.', '') }}
                @else
                    @php
                        $total_amount = number_format($item['quantity'] * $item['rate'], 2, '.', '');
                    @endphp
                    @if($item['discount_type'])
                        {!! htmlentities($symbol) !!}{!! getItemTotalAmount( $item['discount_type'],$item['discount_item_level'],$total_amount) !!}
                    @else
                        {!! htmlentities($symbol) !!}{!! getItemTotalAmount( $invoice['discount_type'],$item['discount_item_level'],$total_amount) !!}
                    @endif
                @endif
            </td>
        </tr>
        @php
            $totalIndex = count($invoice['invoice_details']);
            $totalQuantity = $item['quantity'] + $totalQuantity;
            $amount = 0;
            if($item['discount_type']){
                if($item['discount_type'] === 'percent'){
                    $totalDiscount = ((($item['quantity'] * $item['rate']) * $item['discount_item_level']) / 100);
                    $amount = ($item['quantity'] * $item['rate']) - $totalDiscount;
                }else{
                    $amount = ($item['quantity'] * $item['rate']) - $item['discount_item_level'];
                }
            }else if ($invoice['discount_type'] === 'percent') {
                $totalDiscount = ((($item['quantity'] * $item['rate']) * $item['discount_item_level']) / 100);
                $amount = ($item['quantity'] * $item['rate']) - $totalDiscount;
            }
            else if ($invoice['discount_type'] === 'amount') {
                $amount = ($item['quantity'] * $item['rate']) - $item['discount_item_level'];
            }
            $subTotal += ($invoice['discount_level'] == 'item') ? $amount : $item['quantity'] * $item['rate'];

            if ($item['tax_id']) {
                $taxSummary[$item['tax']['id']]['name'] = $item['tax']['name'];
                $taxSummary[$item['tax']['id']]['rate'] = $item['tax']['rate'];
                $taxSummary[$item['tax']['id']]['total'] = isset($taxSummary[$item['tax']['id']]['total']) ?
                $taxSummary[$item['tax']['id']]['total'] + $item['tax_amount'] : $item['tax_amount'];
            }
        @endphp
    @endforeach
</table>
<!-- Tfoot -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0;">
    <tr>
        <td>
            <table style="width: 100%;margin-top: 0;">
                <tr>
                    <td style="width:20%;line-height:0.5;padding: 10px 0;font-size:8pt;margin-bottom:0;padding-bottom:0"><b>Total Items: {{$totalIndex}}</b></td>
                    <td style="width:7%;line-height:0.5;padding: 10px 0;font-size:8pt;margin-bottom:0;padding-bottom:0"></td>
                    <td style="width:49%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:center;margin-bottom:0;padding-bottom:0"><b>Total Quantity: </b></td>
                    <td style="width: 6%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>{{$totalQuantity}}</b></td>
                    @if($invoice[ 'discount_level' ] == 'item')
                        <th style="width: 9%;font-size:8pt;padding-left: 13px;text-align: right;margin-bottom:0;padding-bottom:0">&nbsp;</th>
                    @endif
                    <td style="width:20%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right;margin-bottom:0;padding-bottom:0"> <b>Sub Total</b></td>
                    <td style="width: 15%;;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right;margin-bottom:0;padding-bottom:0">{!! htmlentities($symbol) !!}{{ number_format($subTotal, 2, '.', '') }}</td>
            </table>
    </tr>
    </td>
    </tr>
</table>
<!-- Tfoot -->

<!-- Terms and condition  -->
<table style="width: 100%;">
    <tr valign="top">
        <table style="width: 100%;">
            <td style="line-height:1;padding: 5px 0;font-size:8pt;width:65%;">
                @if($invoice['note'])
                    <b>Notes</b> <br>
                    <span style="line-height:10pt; padding: 5px 0;font-size:8pt;width:10%;word-break:break-all;">
                    @php echo html_entity_decode(nl2br($invoice['note'])) @endphp
                </span><br><br>
                @endif

                @if($invoice['terms_and_condition'])
                    <b>TERMS & CONDITIONS</b> <br>
                    <span style="line-height:10pt; padding: 5px 0;font-size:8pt;width:10%;word-break:break-all;">
                    @php echo html_entity_decode(nl2br($invoice['terms_and_condition'])) @endphp
                     </span>
                @endif
            </td>


            <!-- <td style="width: 18%;line-height:0.5;padding: 5px 0;font-size:8pt">   </td> -->
            <td valign="top" style="width: 35%;line-height:0;padding: 5px 0;font-size:8pt;">
                @foreach( $taxSummary as $taxValue )
                    <table style="width: 100%;margin-top:0" valign="top">
                        <tr style="width: 100%;padding: 5px 0;" valign="top">
                            <td style="padding: 5px 0 5px 0;width:159px;text-align:right">{{ $taxValue['name']}} ({{ $taxValue['rate']}}%)</td>
                            <td style="text-align:right;padding: 5px 0 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($taxValue['total'], 2, '.', '')}}</td>
                        </tr>
                    </table>
                @endforeach
                @if($invoice['discount_level'] != 'item')
                    @if($invoice['discount'] > 0)
                        <table style="width: 100%;margin-top:0" valign="top">
                            <tr style="width: 100%;" valign="top">
                                <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Discount</td>
                                <td style="text-align:right;padding: 5px 0 5px 0;">-{{ number_format($invoice['discount'], 2, '.', '') }}</td>
                            </tr>
                        </table>
                    @endif
                @endif
                @if($invoice[ 'discount_transaction_level' ] != 0)
                    @php
                        $discountLabel = $discountAmount = null;
                        $discountLabel = $invoice['discount_type'] == 'amount' ? 'Discount' : 'Discount ('.$invoice['discount_transaction_level'].'%)';
                        if($invoice['discount_type'] == 'amount'){
                            $discountLabel = 'Discount';
                            $discountAmount = $invoice[ 'discount_transaction_level' ];
                        }else {
                            $discountLabel = 'Discount ('.$invoice['discount_transaction_level'].'%)';
                            $discountAmount = ($subTotal / 100) * $invoice['discount_transaction_level'];
                        }
                    @endphp
                    <table style="width: 100%;margin-top:0" valign="top">
                        <tr style="width: 100%;" valign="top">
                            <td style="padding: 5px 0 5px 0;width:159px;text-align:right">{{$discountLabel}}</td>
                            <td style="color: red; text-align:right;padding: 5px 0 5px 0;">{!! htmlentities("(-) ") !!}{{ number_format($discountAmount, 2, '.', '') }}</td>
                        </tr>
                    </table>
                @endif
                @if( $invoice[ 'adjustment' ] != 0 )
                    <table style="width: 100%;margin-top:0" valign="top">
                        @if( $invoice[ 'adjustment' ] >= 0 )
                            <tr style="width: 100%;" valign="top">
                                <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                                <td style="text-align:right;padding: 5px 0 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($invoice['adjustment'], 2, '.', '') }}</td>
                            </tr>
                        @else
                            <tr style="width: 100%;" valign="top">
                                <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                                <td style="color: red; text-align:right;padding: 5px 0 5px 0;">{!! htmlentities("(-) ") !!} {!! htmlentities( substr($Adjustment_Amount, 1)) !!}</td>
                            </tr>
                        @endif
                    </table>
                @endif
                @if( $invoice[ 'shipping_charge' ] != 0 )
                    <table style="width: 100%;margin-top:0" valign="top">
                        <tr style="width: 100%;" valign="top">
                            <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Shipping & Handling</td>
                            <td style="text-align:right;padding: 5px 0 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($invoice[ 'shipping_charge' ], 2, '.', '') }}</td>
                        </tr>
                    </table>
                @endif
                <table style="width: 100%;margin-top:0;border-top:1px solid #000;padding-top: 10px;" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right"><b>Total</b></td>
                        <td style="text-align:right;padding: 5px 0 5px 0;">{!! htmlentities($symbol) !!}{{ number_format($invoice[ 'total' ], 2, '.', '') }}</td>
                    </tr>
                </table>
                @if($invoice[ 'payment_made' ] > 0)
                    <table style="width: 100%;margin-top:0" valign="top">
                        <tr style="width: 100%;" valign="top">
                            <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Payment Made</td>
                            <td style="text-align:right;padding: 5px 0px 5px 0;">(-) {{ number_format($invoice[ 'payment_made' ], 2, '.', '') }}</td>
                        </tr>
                    </table>
                @endif
                @if($invoice[ 'payment_via_credits' ] > 0)
                    <table style="width: 100%;margin-top:0" valign="top">
                        <tr style="width: 100%;" valign="top">
                            <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Credits Applied</td>
                            <td style="text-align:right;padding: 5px 0px 5px 0;">(-) {{ number_format($invoice[ 'payment_via_credits' ], 2, '.', '') }}</td>
                        </tr>
                    </table>
                @endif
                <table style="width: 100%;margin-top:0;border-bottom:1px solid #000;border-top:1px solid #000;" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;line-height:8pt;width:159px;text-align:right"><b>Balance Due</b></td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;line-height:8pt">{!! htmlentities($symbol) !!}{{ number_format($invoice[ 'payment_due' ], 2, '.', '') }}</td>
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