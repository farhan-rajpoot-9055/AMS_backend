<!DOCTYPE html>
@php
    $vendorAddress = null;
    $billingAddress = null;
    $shippingAddress = null;

    if(count($billPaymentRecord['bill']['vendor']['contact_addresses']) > 0){
     $vendorAddress =  $billPaymentRecord['bill']['vendor']['contact_addresses'];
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
    $symbol = $billPaymentRecord['organization']['get_currency']['symbol'];
    $statusStyle = GetStatusStyle( 'paid', 'bill-payment');
    $subTotal = 0.0;
    $totalTax = 0.0;
    $taxSummary = [];
    $totalIndex = 0;
    $totalQuantity = 0;
    $pdfSettingsPreference = GetPdfSettings($billPaymentRecord['organization']);
    $defaultLogoPDF='media/default_pdf_logo.png';

@endphp
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{--<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">--}}
    <title> {{ $billPaymentRecord[ 'id' ] }}</title>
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
                @if(!empty($billPaymentRecord['organization']['logo']))
                    @if($billPaymentRecord['organization']['created_by_platform'] == config('app.platformtype_name'))
                        <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $billPaymentRecord['organization']['logo'] }}">
                    @else
                        <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $billPaymentRecord['organization']['logo'] }}">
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
                            {{--{!! wordwrap($billPaymentRecord['organization'][ 'name' ], 30, '<br>', true) !!}--}}
                            <b style="text-align: right; width: 100%;line-height: 13pt;">{{$billPaymentRecord['organization']['name']}} </b> <br>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                            {{--Address:--}}
                        </td>
                        <td align="right" valign="top" style="width:170px;padding:0px; font-size: 8pt;line-height: 8pt;text-align: right;color: #000000;">
                            {!! wordwrap($billPaymentRecord['organization'][ 'company_street' ], 30, '<br>', true) !!}
                            @if(isset($billPaymentRecord['organization']['company_city']))
                                @php /*{!! wordwrap($billPaymentRecord['organization']['company_city'].', '.getStateName($billPaymentRecord['organization']['company_province'],'short'). ' ' . $billPaymentRecord['organization']['company_postal_code'].(($billPaymentRecord['organization']['company_province'] || $billPaymentRecord['organization']['company_postal_code']) ? ', ':'')) !!} */ @endphp
                                {!! wordwrap($billPaymentRecord['organization']['company_city'].', '.$billPaymentRecord['organization']['company_province']. ' ' . $billPaymentRecord['organization']['company_postal_code']) !!}
                                @if($pdfSettingsPreference['country'])
                                    {{(($billPaymentRecord['organization']['company_province'] || $billPaymentRecord['organization']['company_postal_code']) ? ', ':'')}}
                                @endif
                            @endif
                            @if($pdfSettingsPreference['country'])
                                @if(isset($billPaymentRecord['organization']['country']['country_name']))
                                    {!! wordwrap($billPaymentRecord['organization']['country']['country_name']) !!} <br>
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
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{!! wordwrap($billPaymentRecord['organization'][ 'phone' ], 30, '<br>', true) !!}</td>
                    </tr>
                    {{--<tr>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">Cell:</td>
                        <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">+12025550193</td>
                    </tr>--}}
                    @if($pdfSettingsPreference['license'] && $billPaymentRecord['organization']['license_no'])
                        <tr>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">
                                {{--LIC No:--}}
                            </td>
                            <td align="right" valign="top" style="padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;">{{($billPaymentRecord['organization']['license_no']) ? $billPaymentRecord['organization']['license_no'] : 'N/A'}}</td>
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
<table style="width: 100%">
    <tr style="width: 100%;">
        <td colspan="2" style="border:1px solid ;position: relative;">
            <p style="{{$statusStyle}};height:33px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: bold">Payment <span style="font-size: 10pt;line-height:10pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-2px;right: 10px;background-color:#000;color:#FFF;font-weight:bold">Paid</span></p>
        </td>
    </tr>
</table>
<!-- /-hr -->
<!-- /-shipping and package details -->

<table style="width: 100%;table-layout:fixed;margin-top: 10px;">
    <tr>
        <td style="font-size: 8pt;padding: 0 10px 0 0px;">
            <table>
                <tr><td colspan="2" style="height:15pt;vertical-align: top;"><b>Bill From</b></td></tr>
                <tr valign="top"><td colspan="2" style="height:30pt;"><b>{{ $billPaymentRecord['bill']['vendor'][ 'company_name' ] ? $billPaymentRecord['bill']['vendor'][ 'company_name' ] : $billPaymentRecord['bill']['vendor'][ 'display_name' ] }}</b></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Contact Name <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress)
                            {{$billingAddress['attention'] ? $billingAddress['attention'] :  $billPaymentRecord['bill']['vendor'][ 'display_name' ] }}
                        @else
                            {{ $billPaymentRecord['bill']['vendor'][ 'display_name' ] }}
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                <tr>
                    {{--<td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Address<p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>--}}
                    <td valign="top" style="padding:0px 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">
                        @if($billingAddress && $billingAddress['street'])
                            @php echo wordwrap(nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)), 35, '<br>', true) @endphp
                        @elseif($shippingAddress && $shippingAddress['street'])
                            @php echo wordwrap(nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)), 35, '<br>', true) @endphp
                        @else
                            @if($pdfSettingsPreference['country'])
                                United States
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
                        @elseif(isset($billPaymentRecord['bill']['vendor'][ 'work_phone' ]) && !empty($billPaymentRecord['bill']['vendor'][ 'work_phone' ]))
                            {{ $billPaymentRecord['bill']['vendor'][ 'work_phone' ] }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
                <tr><td></td></tr>
                {{--<tr>
                    <td valign="top" style="width:80px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">Cell <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="padding:0px 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;">{{ $billPaymentRecord['bill']['vendor'][ 'mobile' ] }}</td>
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
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Payment No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $billPaymentRecord['id'] }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ App\Helpers\formatDate($billPaymentRecord[ 'payment_date' ], $billPaymentRecord['organization']) }}</td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Paid &nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">
                        <span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($billPaymentRecord['payment_made'], 2, '.', '') }}
                    </td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Mode &nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">
                        {{ $billPaymentRecord['payment_mode'] }}
                    </td>
                </tr>
                <tr>
                    <td valign="top" style="width:90px;padding:0px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">Reference&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 113px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0px;text-align: right;">{{ $billPaymentRecord['reference'] }}</td>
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
        <th style="line-height:13px;text-align: left;padding: 5px 10px 5px 10px;font-size:8pt">Bill No.</th>
        <th style="line-height:13px;text-align:left;height:20px;font-size:8pt">Purchase Order No.</th>
        <th style="line-height:13px;text-align:left;font-size:8pt;">Bill Date</th>
        <th style="line-height:13px;text-align:right;font-size:8pt;">Bill Amount</th>
        <th style="line-height:13px;text-align:right;padding-right: 10px;font-size:8pt">Amount Paid</th>
    </tr>
    </thead>
    <tr>
        <!-- <td style="text-align: center;line-height:1;padding:10px 0">1</td> -->
        <td style="line-height: 1;padding: 3px 10px 3px 10px;font-size:8pt">{{ $billPaymentRecord['bill']['bill_no']  }}</td>
        <td style="text-align:left;line-height: 1;font-size:8pt">
            {{$billPaymentRecord['bill']['order_no'] ? $billPaymentRecord['bill']['order_no'] : ''}}
        </td>
        <td style="text-align:left;line-height: 1;padding: 3px 0;font-size:8pt">{{ App\Helpers\formatDate($billPaymentRecord['bill']['bill_date'], $billPaymentRecord['organization']) }}</td>
        <td style="text-align:right;line-height: 1;padding: 3px 0;font-size:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($billPaymentRecord['bill']['total'], 2, '.', '') }}</td>
        <td style="text-align:right;line-height: 1;padding: 3px 0;padding-right:10px;font-size:8pt"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ number_format($billPaymentRecord['payment_made'], 2, '.', '') }}</td>
    </tr>
</table>


<!-- /-package item details -->
<!-- Terms and condition  -->
<table style="width: 100%;border-top:1px solid #000;margin-top: 0px;">
    <tr valign="top">
        <td style="line-height:1;padding: 5px 0;font-size:8pt">
            <span>
                @if(isset($billPaymentRecord[ 'note' ]) && $billPaymentRecord[ 'note' ])
                    <b>NOTES</b> <br>
                    {{ $billPaymentRecord['note'] }}
                    <br><br>
                @endif
                Thank You for the payment.
            </span>
        </td>
    </tr>
</table>
<!-- Terms and condition  -->


</body>

</html>