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
@endphp
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lora:ital,wght@0,400..700;1,400..700&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <title>PDF Document</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&display=swap');
        /* Basic reset styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "IBM Plex Sans", sans-serif !important;
        }

        @font-face {
        * {
            font-family: "IBM Plex Sans", sans-serif !important;
        }
        }
        .header-main {
            padding-bottom: 12px;

        }
        /* General layout styling */
        body {
            font-family: "IBM Plex Sans", sans-serif !important;
            color: #000;
        }
        .symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
        .pdf-container {
            width: 100%;
            margin: 0 auto;

        }
        .word-break{
            word-break: break-word;
            word-wrap: break-word;
            white-space: normal;
        }

        h1 {
            color: black;
            font-family: "IBM Plex Sans", sans-serif;
            font-style: normal;
            font-weight: bold;
            text-decoration: none;
            font-size: 40px;
            line-height:25px;
            margin-bottom:0px !important;
            display: inline-block;
        }

        .header-invoice {
            color: black;
            font-family: "IBM Plex Sans", sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 16px;
            font-weight:600;
            line-height:21px;
            font-style:italic;
            padding-top:0;
            padding-bottom: 10px;
            margin:0 !important;
        }

        .invoice--label {
            padding: 5px 16px;
            font-size: 12px;
            line-height:14px;
            font-weight:bold;
            font-weight:bold;
            border-radius: 5px;
            text-transform: capitalize;
            display: inline-block;
            /* border: 1px solid #000; */
            color: #000;
            text-align:center;
            outline: none;
        }
        .status--confirmed{
            background-color: #d4e7fa;
            color:#303940;
            /* border-color: #d4e7fa */
        }
        .status--draft{
            background-color:#e1e4e5;
            /* border-color:#525d66; */
            color:#525d66;
        }
        .status--overdue{
            background-color:#fce5e1;
            /* border-color:#802e20; */
            color:#802e20;
        }
        .status--partially-paid{
            background-color:#f8e7c9;
            /* border-color: #f8e7c9; */
            color:#916818;
        }
        .status--paid{
            background-color:#e4f0e6;
            /* border-color:#e4f0e6 */
            color:#1f5927;
        }
        .status--sent{
            background-color:#d4e7fa;
            color:#0071C6;
        }
        .w-100 {
            width: 100%;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }

        .header-main-left {
            float: left;
            width: 50%;
            padding:0;
        }

        .header-main-right {
            float: right;
            width: 49%;
            border-radius: 5px;
            padding:8px 15px;
            border: 1px solid #0061DD;
        }

        .header-right-top {
            padding-bottom: 8px;
            /*width: 90px;*/
        }
        .company-logo{
            padding-right: 5px;
            width: 50px !important;
            height: 50px !important;
            overflow: hidden !important;
            max-width: 100% !important;

        }

        /*  .company-logo img {

            width: 100%;
            height: 100%;
            object-fit: contain;

        } */

        .invoice-tbl--data {
            font-family: "IBM Plex Sans", sans-serif;
            font-size: 10px;
            line-height: 16px;
            font-weight:600;
            color: #000000;
            padding-bottom: 2px;
            vertical-align: top;
        }

        .td-width-first {
            width: 17%;
            font-weight: 600;
        }

        .td-width-second {
            width: 5%;
        }

        .td-width-third {
            width: 77%;
            overflow: hidden;
            font-weight:400 !important;

        }
        .text--truncate{
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.5em;
            max-height: 4.6em;
        }
        .td-invoice--first {
            width:60px;
        }

        .td-invoice--second {
            width:30px;
            text-align: center;
        }

        .td-invoice--third {
            width: 60%;
            font-size:10px !important;
            line-height:14px !important;
            font-weight:400 !important;
        }
        .__bills-tbl-right,
        .__bills-tbl-left {
            float: left;
            width:300px;
        }
        .__bills-tbl-center{
            width: 40px;
            float:left;
        }
        .label-cell {
            width:60px !important;
            clear:both;
        }
        
        .colon-cell {
            text-align: center;
            font-size: 10px !important;
            line-height:14px !important;
            text-align: center;
            width: 15px !important;
            font-weight:600;
        }
        .cell{
            font-size: 10px !important;
            line-height:14px !important;
            width: 180px !important;
        }

        .label-cell,.colon-cell{
            font-size: 10px !important;
            line-height:14px !important;

        }
        .header-cell {
            font-size: 12px;
            line-height:17px;
            font-weight:600 !important;
        }

        .invoice--summary-label{
            font-size: 10px !important;
            line-height:20px !important;
            font-weight:600 !important;
            font-family: "IBM Plex Sans", sans-serif;
            width: 50%;
            margin-right: 10px;
        }
        .invoice--summary-value {
            text-align: right;
            font-size: 10px !important;
            line-height:20px !important;
            font-weight:400 !important;
            font-family: "IBM Plex Sans", sans-serif;
            width: 45%;
            max-width: 80px;
            padding-right:10px !important;
            word-break: break-word !important;
            overflow-wrap: break-word !important;
        }
        .invoice--summary-separator {
            width: 10%;
            line-height: 20px !important;
            text-align: center;
        }
        .vertical-bottom{
            vertical-align: middle;
            transform:translateY(1px);



        }
        .vertical-bottom-custom{
            transform:translateY(1px);
            vertical-align: middle;

        }


        .float-left{
            float: left;
        }
        .float-right{
            float: right;
        }
        .w-40{
            width: 40%;
            background-color: purple;
        }
        .w-60{
            width: 60%;
        }
        .draft{
            color: #e1e4e5;
            border-color: #e1e4e5;
        }
        .overdue{
            color: #fce5e1;
            border-color: #fce5e1;
        }
        .paid{
            color: #e4f0e6;
            border-color: #e4f0e6;
        }
        table{
            border-collapse: collapse !important;
        }
        .listing--table {
            border-collapse: collapse !important;

            border-spacing: 0 !important;
        }
        .invoice--summary-label text-right{
            text-align: left;

        }
        .listing--table th ,td{

            border: none !important;
            padding: 0 5px !important;
            margin: 0;
        }
        .summary clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
        .terms--listing {
            padding:0;
            margin:0 0 3px;
            font-size: 10px !important;
            line-height:14px
        }
        @media print {
            th {
                /*background-color: #161616 !important; !* Specify the color you want *!*/
                -webkit-print-color-adjust: exact; /* For Webkit browsers like Chrome and Safari */
                color-adjust: exact; /* For Firefox */
            }
            * {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        }
        .danger--value{
            color:red;
        }
        .listing--table th{
            margin: 0;
            font-size: 10px;
            line-height:14px;
            vertical-align:middle;
            padding:8px 0 !important;
            background-color: gray;
        }
        .listing--table th p{
            line-height:12px !important;
            margin:0 !important;
            padding:0 !important;
        }
        .listing--table th:first-child,
        .listing--table .item--count{
            width:5% !important;;
            padding-left:10px !important;
        }

        .listing--table th:nth-child(2),
        .listing--table .item--name{
            width:52% !important;;
            padding-left:10px !important;
        }
        .listing--table th:nth-child(3),
        .listing--table .item--qty
        {
            width:10% !important;
        }
        .listing--table th:nth-child(4),
        .listing--table .item--discount
        {
            width:10% !important;
        }
        .listing--table .item--rate
        .listing--table th:nth-child(5){

            margin:0 !important;
            width:10% !important;
            padding-right:7px !important;
        }
        .listing--table .item--amount
        {

            white-space: normal; /* Allows line wrapping */
            word-wrap: break-word; /
        text-align:right;
            width:10%;
            padding-right:7px !important;
        }
        .listing--table .item--rate{
            text-align:right !important;
            padding:0 !important;
            margin:0 !important;
        }
        .listing--table .item--rate span{
            vertical-align: bottom !important;
        }
        .discount--tbl td:nth-child(5) span,
        .listing--table td {
            padding-right: 5px;
            vertical-align: top;
            padding-left: 0px !important;
            padding-top: 6px;
            padding-bottom: 6px;
            font-size: 10px;
            line-height:14px;
            border:1px solid #E4E4E4;
            font-weight:400;
            margin:0 !important;
        }
        .listing--table td span{
            font-size:8px;
            margin:0;
            padding:4px 0 !important;
            font-weight:400
        }
        .discount--tbl  th:first-child,
        .discount--tbl .item--count{
            width:5% !important;

        }
        .discount--tbl  th:nth-child(2),
        .discount--tbl .item--name{
            width:55% !important;

        }
        .item--name{
            font-size:10px;
            line-height:14px;
        }
        .item--name p{
            padding:0 !important;
            margin:0  !important;
            line-height:10px;
        }

        .discount--tbl th:nth-child(3),
        .discount--tbl .item--qty{
            width:10% !important;

        }
        .discount--tbl th:nth-child(4),
        .discount--tbl .item--discount{
            width:10% !important;
            padding-right: 7px !important;
        }
        .discount--tbl th:nth-child(5),
        .discount--tbl .item--rate{
            width:10% !important;
        }
        .discount--tbl th:nth-child(6),
        .discount--tbl .item--amount{
            width:10% !important;;
            word-break:break-word;
            padding-right:8px !important;
        }


        .no-discount th:nth-child(4){
            width:23% !important;
        }
        .text-left{
            text-align:left !important;
        }
        .text-right{
            text-align:right !important;
        }
        .text-center{
            text-align:center !important;
        }
        .clr--whie{
            color: #fff !important;
        }
        .vertical--middle{
            vertical-align:middle !important;
        }
        .address-row,
        .vertical--top{
            vertical-align:top !important;
        }
        .p-0{
            padding:0 !important;
        }
        .m-0{
            margin:0 !important;
        }
        .items--total-td{
            float:left;
            width:25%;
        }
        .d-block{
            display:block;
        }
        .items--total-tbl{
            font-size: 10px;
            line-height:20px;
            color: #161616;
        }
        .items--total-tbl td:first-child{
            font-weight:600;
        }
        .items--subtotal-td{
            float:right;
            /* width: 45%; */
            width:235px
        }
        .balance-due--tbl td{
            font-size:12px !important;
            line-height:14px !important;
            vertical-align:middle;
            color:#fff;
        }
        .item--qty-unit{
            line-height:10px
        }
        .invoice--label.bg-green{
            color:#916818;
            background-color: #f8e7c9;
            border-color:#916818;
        }
        /* =============================
       Footer table styles
       ================================*/
        footer {
            position: fixed;
            bottom: -44px;
            left: 0px;
            right: 0px;
            width: 100%;
            height:40px;
            background-color:#E5E5E5;
        }
        .footer-left--bg p,
        .footer-right--bg p {
            font-size: 10px;
            line-height: 14px;
            font-weight: 400;
        }
        .footer-left--bg {

            /* padding: 10px 20px 10px 20px; */
            /* transform: translate(0px,150px); */
        }
        .footer-right--bg {

        }
        .footer-right--bg p {
            /* padding: 30px 60px 15px 0; */
        }
        .footer--terms-main {
            width: 45%;
            position: relative;
            transform: translate(0px,-27px);
        }
        .page--counts-main {
            width: 55%;
            position: relative;
            transform: translate(0px,-27px);
        }
        .text-wrap{
            word-break: break-word;
            word-wrap: break-word;
            white-space: normal;
        }
        .pr-10{
            padding-right: 10px!important;
        }
    </style>
</head>

<body>
<!-- <div class="pdf-container"> -->
<!-- Header section -->
<header>
    <div class="header-main clearfix" >
        <div class="header-main-left" >
            <div class="header-left-top">
                <h1 class="m-0 p-0 text-left">Invoice</h1>
                <p class=" invoice--label status--{{ $invoice['status'] }} {{ $invoice['status'] == 'partially paid' ? 'bg-green' : '' }}" style="margin-bottom: 5px; margin-top: 0px;margin-left:15px;">{{ $invoice['status'] }}</p>
            </div>
            <p class="header-invoice clearfix text-left"
               style="margin-top:0 !important;padding-top:0 !important;font-size: 16px;line-height:14px;margin-bottom:6px!important;padding-bottom:0 !important"
            >
                No. <span>{{ $invoice[ 'invoice_no' ]}} </span></p>
            <!-- header invoice details -->
            <div class="header-invoice-details" style="width:90% !important;" >
                <table class="w-100 p-0 m-0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0 " ><strong>Invoice date</strong></td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0 vertical-bottom" > {{ App\Helpers\formatDate($invoice['invoice_date'], $invoice['organization']) }}</td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0"><strong>Terms</strong> </td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 vertical-bottom-custom"> {{ $invoice['invoice_term_name'] }} </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0"> <strong>Order No.</strong></td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 vertical-bottom" style="word-break:break-word !important;"> {{ $invoice['order_no'] }} </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0"> <strong>Sale Rep</strong></td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 vertical-bottom" > {{ $invoice['sales_person'] ? $invoice['sales_person']['name'] : ''}} </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0"> <strong>Due date</strong></td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 vertical-bottom"> {{ App\Helpers\formatDate($invoice['due_date'], $invoice['organization']) }} </td>
                    </tr>
                </table>
            </div>
        </div>
        <!-- Ending the header main left -->
        <div class="header-main-right ">
            <div class="header-right-top">
                <table class="w-100" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="company-logo ">


                            @if(!empty($invoice['organization']['logo']))
                                <img  style="max-height: 50px;max-width: 50px;" src="{{ config('constants.AWS_S3_URL_IMS') . $invoice['organization']['logo'] }}" alt="Company Logo" >
                            @else
                                <img  style="max-width:110px;height:50px" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF  }}" alt="Company Logo" >
                            @endif

                        </td>
                        <td>
                            <h2 style="text-align: left;font-size: 17px;font-weight: bold;vertical-align: middle;line-height:17px !important">

                                @if(isset($invoice['organization']['name']) && !empty($invoice['organization']['name']))
                                    {{$invoice['organization']['name']}}
                                @endif
                            </h2>
                        </td>
                    </tr>
                </table>


            </div>
            <!-- header invoice details -->
            <div class="header-invoice-details company--location" >
                <table class="w-100" cellspacing="0" cellpadding="0">
                    @if(isset($invoice['organization']['legal_address']) && $invoice['organization']['legal_address'] !=null)
                        <tr>
                            <td class="invoice-tbl--data td-width-first m-0 p-0"><strong>Office</strong></td>
                            <td class="invoice-tbl--data td-width-second m-0 p-0">:</td>
                            <td class="invoice-tbl--data td-width-third m-0 p-0"> {{$invoice['organization']['legal_address']}} </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="invoice-tbl--data td-width-first m-0 p-0" > <strong>Cell</strong></td>
                        <td class="invoice-tbl--data td-width-second m-0 p-0">:</td>
                        <td class="invoice-tbl--data td-width-third m-0 p-0" >  {{$invoice['organization']['phone']}} </td>
                    </tr>
                    @if($pdfSettingsPreference['license'] && $invoice['organization']['license_no'])
                        <tr>
                            <td class="invoice-tbl--data td-width-first m-0 p-0"> <strong>LIC No.</strong></td>
                            <td class="invoice-tbl--data td-width-second m-0 p-0">:</td>
                            <td class="invoice-tbl--data td-width-third m-0 p-0">{{($invoice['organization']['license_no']) ? $invoice['organization']['license_no'] : 'N/A'}} </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="invoice-tbl--data td-width-first m-0 p-0"> <strong>Address.</strong></td>
                        <td class="invoice-tbl--data td-width-second m-0 p-0">:</td>
                        <td class="invoice-tbl--data td-width-third m-0 p-0 ">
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

                </table>
            </div>
        </div>
    </div>
</header>
<footer class="footer">
    <table class="w-100" cellpadding="0" cellspacing="0">
        <tr>
            <td style="height:20px;visibility:hidden">13123123</td>
        </tr>
    </table>
    <table class="w-100" cellpadding="0" cellspacing="0">
        <tr>
            <td class="footer--terms-main">
                <div class="footer-left--bg">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                            <td>
                                <p>* Terms & conditions applied</p>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
            <td class="page--counts-main">
                <div class="footer-right--bg">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="text-right" style="visibility:hidden">
                                <p class="text-right">Page <span>1</span>  of <span>1</span></p>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>
</footer>
<!-- Content section -->
<main>
    <div class="content" >
        <table class="__billing-details--sec clearfix">
            <tr>
                <!-- Bill to Table -->
                <td class="__bills-tbl-left m-0 p-0">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="header-cell m-0 p-0"><strong>Bill to</strong></td>
                        </tr>
                        <tr>
                            <td class="label-cell m-0 p-0 vertical--top" ><strong>Company</strong></td>
                            <td class="colon-cell m-0 p-0  vertical--top" >:</td>
                            <td class="cell vertical--top" >
                                {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}
                            </td>
                        </tr>
                        <tr>
                            <td class="label-cell m-0 p-0 vertical--top"><strong>Name</strong></td>
                            <td class="colon-cell m-0 p-0 vertical--top">:</td>
                            <td class="cell vertical--top">
                                @if($billingAddress)
                                    {{$billingAddress['attention'] ? $billingAddress['attention'] : $invoice['display_name']}}
                                @else
                                    {{$invoice['display_name']}}
                                @endif
                            </td>
                        </tr>
                        <tr class="address-row">
                            <td class="label-cell invoice-tbl--data td-width-first m-0 p-0 vertical--top" ><strong>Address</strong></td>
                            <td class="colon-cell m-0 p-0 vertical--top" >:</td>
                            <td class="cell vertical--top">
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
                            <td class="label-cell m-0 p-0 vertical--top"><strong>Cell</strong></td>
                            <td class="colon-cell m-0 p-0 vertical--top" >:</td>
                            <td class="cell vertical--top">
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
                        <tr>
                            <td style="height: 8px;"></td>
                        </tr>
                    </table>
                </td>
                <td class="__bills-tbl-center">
                </td>
                <!-- Ship to Table -->
                <td class="__bills-tbl-right" >
                    @if($pdfSettingsPreference['showShipTo'])
                        <table class="w-100 table" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="header-cell m-0 p-0">
                                    <strong>
                                        Ship to
                                    </strong>

                                </td>
                                <td></td>
                            </tr>
                            <tr>
                                <td class="label-cell m-0 p-0 vertical--top"> <strong>Company</strong> </td>
                                <td class="colon-cell m-0 p-0 vertical--top" >:</td>
                                <td class="cell vertical--top" >
                                    {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}
                                </td>
                            </tr>
                            <tr>
                                <td class="label-cell vertical--top m-0 p-0 ">
                                    <strong>
                                        Name
                                    </strong>

                                </td>
                                <td class="colon-cell vertical--top m-0 p-0">:</td>
                                @if($shippingAddress)
                                    <td class="cell">{{$shippingAddress['attention'] ? $shippingAddress['attention'] : $invoice['display_name']}}</td>
                                @else
                                    <td class="cell">{{$invoice['display_name']}}</td>
                                @endif
                            </tr>
                            <tr class="address-row">
                                <td class="label-cell vertical--top m-0 p-0">
                                    <strong>
                                        Address
                                    </strong>

                                </td>
                                <td class="colon-cell vertical--top m-0 p-0">:</td>
                                <td class="cell vertical--top">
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
                                <td class="label-cell m-0 p-0">
                                    <strong>
                                        Cell
                                    </strong>

                                </td>
                                <td class="colon-cell m-0 p-0">:</td>
                                <td class="cell">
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
                                <td class="label-cell">
                                    <strong>
                                        LIC No.
                                    </strong>

                                </td>
                                <td class="colon-cell">:</td>
                                <td class="cell">@if(isset($invoice['customer'][ 'license_no' ]) && !empty($invoice['customer'][ 'license_no' ]))
                                        {{ $invoice['customer'][ 'license_no' ] }}
                                    @else
                                        &nbsp;
                                    @endif</td>
                            </tr>--}}
                        </table>
                    @endif

                </td>
            </tr>
            <tr>
                <td style="height: 8px;"></td>
            </tr>


        </table>

        <!--Table section-->
        <table class="w-100 listing--table {{ $invoice['discount_level'] == 'item' ? 'discount--tbl' : 'no-discount' }}" cellpadding="0" cellspacing="0">
            <thead>
            <tr>
                <th class="clr--whie text-center th-item--count">
                    <p class="text-center">#</p>
                </th>
                <th class="clr--whie">
                    <p class="text-left">{{$invoice['item_column_name']}}</p>
                </th>
                <th  class="clr--whie">

                    <p  class="text-left ">Quantity</p>
                </th>
                @if($invoice[ 'discount_level' ] == 'item')
                    <th  class="clr--whie" >
                        <p  class="text-right">Discount</p>
                    </th>
                @endif
                <th style="border: 2px soild red!important;text-align:right;" class="clr--whie">
                    <p class="text-right">Rate</p>
                </th>
                <!-- style="padding-right: 10px;text-indent: 0;text-align: right;color: #fff;margin:0 !important;padding:8px 10px 8px 0;line-height:12px" -->
                <th class="clr--whie" style="padding-right:10px !important">
                    <p class="text-right">Amount
                    </p>
                </th>
            </tr>
            </thead>
            <?php $i=1; ?>   @foreach( $invoice['invoice_details'] as $index => $item )

                <tr>
                    @if($invoice[ 'discount_level' ] == 'item')
                        <td  colspan="6" class="vertical--top p-0 m-0">
                    @else
                        <td  colspan="5" class="vertical--top p-0 m-0">
                            @endif
                            <table style="width: 100%;border-bottom: 1px solid #E4E4E4;" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="height: 5px;"></td>
                                </tr>
                                <tr>
                                    <td class="item--count text-center p-0 m-0  {{ $item['extra_description'] !== null ? 'vertical--top' : 'vertical--top' }}  ">
                                        <p class="text-center p-0 m-0">{{$i}}</p>
                                    </td>

                                    <!-- <td class="item--name vertical--middle p-0 m-0" stlye="word-break: break-word !important;background-color: red!important;  width: 350px !important" >
                                        {{ $item['item_name'] }} <br>
                                        <p class="p-0 m-0" stlye="font-size:8px;line-height:11px;padding:4px 0; word-break: break-word !important; background-color: red !important; width: 350px !important">
                                            @if($item['extra_description'] !== null)
                                                {{ $item['extra_description'] }} @endif
                                        </p>
                                    </td> -->
                                    <td class="item--name vertical--top p-0 m-0"
                                        style="word-break: break-word !important; overflow-wrap: break-word !important;padding-right: 10px !important; max-width: 350px !important;">
                                        {{ $item['item_name'] }} <br>
                                        <p class="p-0 m-0"
                                        style="font-size: 10px; line-height: 14px; padding: 4px 0; word-break: break-word !important; overflow-wrap: break-word !important; width: 350px !important;">
                                            @if($item['extra_description'] !== null)
                                                {{ $item['extra_description'] }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="item--qty text-left vertical--top">
                                        {{ $item['quantity'] }}
                                        <p class="m-0 p-0 item--qty-unit">{{ $item['item']['unit'] }}(s)</p>
                                    </td>
                                    @if($invoice[ 'discount_level' ] == 'item')
                                        <td class="item--discount text-right vertical--top">
                                            @if($item['discount_type']== 'amount')
                                                <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item[ 'discount_item_level' ], 2, '.', '') }}
                                            @else
                                                {{ $item[ 'discount_item_level' ] }}{{ '%' }}
                                            @endif

                                        </td>
                                    @endif
                                    <td class="item--rate vertical--top text-right" >
                                        <span class="symbol" style="font-size:11px;border:0;">{!!htmlentities($symbol)!!}{{ number_format($item[ 'rate' ], 2, '.', '') }}</span>
                                    </td>
                                    <td style="max-width: 70px !important" class="item--amount text-right vertical--top">
                                        <!-- <span> -->
                                    @if( $invoice['discount_level'] != 'item' )
                                        {{--@if(isset($item['amount'])) {{ $item['amount'] }} @endif--}}
                                        <span class="symbol" style="font-size:11px;border:0;">{!!htmlentities($symbol)!!}{{ number_format($item['quantity'] * $item['rate'], 2, '.', '') }}</span>
                                    @else
                                        @php
                                            $total_amount = number_format($item['quantity'] * $item['rate'], 2, '.', '');
                                        @endphp
                                        @if($item['discount_type'])
                                            <span class="symbol" style="font-size:11px;border:0;">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount( $item['discount_type'],$item['discount_item_level'],$total_amount) !!}
                                        @else
                                            <span class="symbol" style="font-size:11px;border:0;">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount( $invoice['discount_type'],$item['discount_item_level'],$total_amount) !!}
                                        @endif
                                    @endif
                                    <!-- </span> -->
                                    </td>
                                </tr>
                                <tr>
                                    @if($invoice[ 'discount_level' ] == 'item')
                                        <td style="height: 6px;" colspan="6"></td>
                                    @else
                                        <td style="height: 6px;" colspan="5"></td>
                                    @endif

                                </tr>

                            </table>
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
                    $i++; @endphp
            @endforeach
        </table>
        <table class="w-100" cellpadding="0" cellspacing="0">
            <tr>
                <td class="vertical--top items--total-td p-0 m-0" >
                    <table class="w-100 p-0 m-0" cellpadding="0" cellspacing="0">
                        <tr class="w-100 p-0 m-0" >
                            <td class="p-0 m-0" style="height:5px;"></td>
                        </tr>
                        <!-- <tr class="w-100 p-0 m-0">
                            <td class="d-block p-0 m-0">
                                <table class="w-100 items--total-tbl"  cellpadding="0" cellspacing="0" >
                                    <tr>
                                        <td class="p-0 m-0" style="width:66px !important;">Items in total </td>
                                        <td class="text-center" style="width:10px !important;">: </td>
                                        <td >{{$totalIndex}}</td>
                                        <td class="p-0 m-0" style="width:66px !important;"><b>Total Quantity </b></td>
                                        <td class="text-center" style="width:10px !important;">: </td>
                                        <td >{{$totalQuantity}}</td>
                                       
                                    </tr>
                                </table>
                            </td>

                        </tr> -->
                        <tr>
                            <td class="d-block p-0 m-0 vertical--top">
                                <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <!-- Left Table -->
                                        <td style="text-align:left;width:45%">
                                            <table class="w-100">
                                                <tr>
                                                    <td class="total-items-label" style="width:65px !important;">Items in total</td>
                                                    <td class="text-center total-items-colon" style="width:10px !important;text-align:center;">:</td>
                                                    <td class="total-items-value">{{$totalIndex}}</td>
                                                </tr>
                                            </table>
                                        </td>

                                        <!-- Spacer -->
                                        <td style="width:165px"></td>

                                        <!-- Right Table -->
                                        <td class="vertical--top" style="width:45%;">
                                            <table class="w-100">
                                                <tr>
                                                    <td class="total-items-label" style="width:70px !important;">Total Quantity</td>
                                                    <td class="text-center total-items-colon" style="width:10px !important;text-align:center;">:</td>
                                                    <td class="total-items-value">{{$totalQuantity}}</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>


                    </table>
                </td>
                <td colspan="1" ></td>
                <td class="vertical--top items--subtotal-td p-0 m-0" >
                    <table class="w-100" cellpadding="0" cellspacing="0" >
                        <tr>
                            <td style="height: 5px;"></td>
                        </tr>
                        <tr>
                            <td class="p-0 m-0">
                                <table  cellpadding="0" cellspacing="0" class="botton-table w-100 p-0 m-0">
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td   class="invoice--summary-label text-right vertical--top p-0 m-0"><strong>Subtotal</strong></td>
                                                    <td  class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                    <td  class="invoice--summary-value vertical--top p-0 m-0 text-wrap pr-10"><span class="symbol">{!!htmlentities($symbol)!!}{{ number_format($subTotal, 2, '.', '') }}</span></td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            @foreach( $taxSummary as $taxValue )
                                                <table class="w-100" cellpadding="0" cellspacing="0">
                                                    <tr>
                                                        <td  class="invoice--summary-label text-right  vertical--top p-0 m-0"><strong>{{ $taxValue['name']}} ({{ $taxValue['rate']}}%)</strong></td>
                                                        <td  class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                        <td  class="invoice--summary-value vertical--top p-0 m-0 text-wrap pr-10"><span class="symbol">{!!htmlentities($symbol)!!}{{ number_format($taxValue['total'], 2, '.', '')}}</span></td>
                                                    </tr>
                                                </table>
                                            @endforeach
                                            @if($invoice['discount_level'] != 'item')
                                                @if($invoice['discount'] > 0)
                                                    <table class="w-100" cellpadding="0" cellspacing="0">
                                                        <tr>
                                                            <td class="invoice--summary-label text-right vertical--top p-0 m-0"><strong>Discount</strong></td>
                                                            <td class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                            <td class="invoice--summary-value vertical--top p-0 m-0 text-wrap pr-10">-{{ number_format($invoice['discount'], 2, '.', '') }}</td>
                                                        </tr>
                                                    </table>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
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
                                        <tr>
                                            <td class="w-100 p-0 m-0">
                                                <?php //dd('gere'); ?>
                                                <table class="w-100" cellpadding="0" cellspacing="0" >
                                                    <tr>
                                                        <td class="invoice--summary-label text-right vertical--top p-0 m-0"><strong>{{$discountLabel}}</strong></td>
                                                        <td class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                        <td class="invoice--summary-value danger--value vertical--top pr-10 m-0 text-wrap">{!! htmlentities("(-) ") !!}{{ number_format($discountAmount, 2, '.', '') }}</td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    @endif
                                    @if( $invoice[ 'adjustment' ] != 0 )
                                        <tr>
                                            <td class="w-100 p-0 m-0">
                                                <table class="w-100" cellpadding="0" cellspacing="0" >
                                                    @if( $invoice[ 'adjustment' ] >= 0 )
                                                        <tr>
                                                            <td class="invoice--summary-label text-right vertical--top p-0 m-0"><strong>Adjustments</strong></td>
                                                            <td class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                            <td class="invoice--summary-value vertical--top pr-10 m-0 text-wrap"><span class="symbol">{!!htmlentities($symbol)!!}{{ number_format($invoice['adjustment'], 2, '.', '') }}</span></td>
                                                        </tr>
                                                    @else
                                                        <tr>
                                                            <td style="text-align: right;" class="invoice--summary-label text-right vertical--top p-0 m-0">Adjustments</td>
                                                            <td class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                            <td class="invoice--summary-value danger--value vertical--top p-0 m-0 text-wrap">{!! htmlentities("(-) ") !!} {!! htmlentities( substr($Adjustment_Amount, 1)) !!}</td>
                                                        </tr>
                                                    @endif
                                                </table>
                                            </td>

                                        </tr>
                                    @endif
                                    @if( $invoice[ 'shipping_charge' ] != 0 )
                                        <tr>
                                            <td class="w-100 p-0 m-0">
                                                <table class="w-100" cellpadding="0" cellspacing="0" >
                                                    <tr>
                                                        <td class="invoice--summary-label text-right vertical--top p-0 m-0"><strong>Shipping & Handling</strong></td>
                                                        <td class="invoice--summary-separator vertical--top p-0 m-0">: </td>
                                                        <td class="invoice--summary-value vertical--top pr-10 m-0 text-wrap"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'shipping_charge' ], 2, '.', '') }}</td>
                                                    </tr>
                                                </table>
                                            </td>

                                        </tr>
                                    @endif
                                    <tr>
                                        <td style="height: 5px;">

                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="background-color:#161616; height: 1px"></td>-
                                    </tr>
                                    {{--<tr>--}}
                                    {{--<table style="width: 100%" cellspacing="0" cellpadding="0">--}}
                                    {{--<tr>--}}
                                    {{--<td style="border-top:2px solid #161616"></td>--}}
                                    {{--</tr>--}}
                                    {{--</table>--}}

                                    {{--</tr>--}}
                                    <tr>
                                        <td style="height: 5px;">

                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td class="invoice--summary-label text-right vertical--top p-0 m-0 "><strong>Total</strong></td>
                                                    <td class="invoice--summary-separator vertical--top p-0 m-0 ">: </td>
                                                    <td class="invoice--summary-value vertical--top pr-10 m-0 text-wrap"><span class="symbol">{!!htmlentities($symbol)!!}{{ number_format($invoice[ 'total' ], 2, '.', '') }}</span></td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
                                    @if($invoice[ 'payment_made' ] > 0)
                                        <tr>
                                            <td class="w-100 p-0 m-0">
                                                <table  class="w-100" cellpadding="0" cellspacing="0">
                                                    <tr>
                                                        <td class="invoice--summary-label text-right p-0 m-0"> <strong>Payment made</strong></td>
                                                        <td class="invoice--summary-separator p-0 m-0">: </td>
                                                        <td  class="invoice--summary-value pr-10 m-0">(-) {{ number_format($invoice[ 'payment_made' ], 2, '.', '') }}</td>
                                                    </tr>
                                                </table>
                                            </td>

                                        </tr>
                                    @endif
                                    @if($invoice[ 'payment_via_credits' ] > 0)
                                        <tr>
                                            <td class="w-100 p-0 m-0">
                                                <table class="w-100" cellpadding="0" cellspacing="0">
                                                    <tr>
                                                        <td class="invoice--summary-label text-right"> <strong>Credit Applied</strong></td>
                                                        <td class="invoice--summary-separator">: </td>
                                                        <td class="invoice--summary-value">(-) {{ number_format($invoice[ 'payment_via_credits' ], 2, '.', '') }}</td>
                                                    </tr>
                                                </table>
                                            </td>
                                    @endif
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td style="height:5px;">

                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="w-100 p-0 m-0 " style="background-color:#0061DD !important;height:39px!important">
                                                        <table class="w-100 balance-due--tbl m-0 p-0" cellpadding="0" cellspacing="0"  >
                                                            <tr >
                                                                <td class="invoice--summary-label text-right vertical--top p-0 m-0 "><strong>Balance Due</strong></td>
                                                                <td class="invoice--summary-separator p-0 m-0 vertical--top" >:</td>
                                                                <td class="invoice--summary-value vertical--top pr-10 m-0 text-wrap" style="margin-right:5px;" ><span class="symbol">{!!htmlentities($symbol)!!}{{ number_format($invoice[ 'payment_due' ], 2, '.', '') }}</span></td>

                                                            </tr>
                                                        </table>
                                                    </td>
                                                </tr>

                                            </table>
                                        </td>

                                    </tr>
                                </table>

                            </td>

                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        @if($invoice['note'])
            <table class="w-100" cellpadding="0" cellspacing="0" >
                <tr>
                    <td class="m-0 p-0" style="font-size: 10px;color: #161616;font-weight:600;"><strong>Notes</strong></td>
                </tr>
                <tr>
                    <td class="m-0 p-0" style="height:5px"></td>
                </tr>
                <tr>
                    <td class="m-0 p-0" style="height:5px"></td>
                </tr>
                <tr>
                    <td class="m-0 p-0" style="font-size: 10px !important; line-height:14px; word-break: break-word !important; overflow-wrap: break-word !important; padding-right: 10px !important; max-width: 350px !important;">
                    @php echo html_entity_decode(nl2br($invoice['note'])) @endphp
                </td>
                </tr>
                <tr>
                    <td class="m-0 p-0" style="height:5px"></td>
                </tr>
            </table>
        @endif
        <table class="w-100" cellpadding="0" cellspacing="0" >
            @if($invoice['terms_and_condition'])
                <tr>
                    <td class="m-0 p-0" style="font-size: 10px;color: #161616;font-weight:600;"><strong>Terms & conditions</strong></td>
                </tr>
                <tr>
                    <td class="m-0 p-0" style="height:5px;"></td>
                </tr>
                <tr>
                    <td class="m-0 p-0 terms--listing word-break" style="word-break: break-word !important; overflow-wrap: break-word !important; padding-right: 10px !important; max-width: 350px !important;">
                        @php echo html_entity_decode(nl2br($invoice['terms_and_condition'])) @endphp

                    </td>
                </tr>
            @endif

            {{-- <tr>
                 <td>
                     <table>
                         <tr>
                             <td style="padding-right: 6px;">
                                 <div style="width: 70px;height: 27px;">
                                     <img src="{{ "http://s3-us-west-2.amazonaws.com/ims-development/static/media/IMS_logo.png" }}" alt="Logo" style="width: 100%;height: 100%;object-fit: contain">
                                 </div>

                             </td>
                             <td style="font-size: 12px;color: #161616;">This invoice was generated with the help of SeeBiz Books Payments. Learn more, and create your own free account by visiting
                                 <a style="color: #0061DD;text-decoration: none;" href="https://inventory.seebiz">inventory.seebiz.com</a></td>
                         </tr>
                     </table>
                 </td>
             </tr>--}}
        </table>

    </div>
</main>
<script type="text/php">
        if ( isset($pdf) ) {
            $h = $pdf->get_height();
            $font_bold = $fontMetrics->getFont("IBM Plex Sans", "400");
            $size = 8;
            $text_height = $fontMetrics->getFontHeight($font_bold, $size);
            $y = $h - $text_height -11;
            $pdf->page_text(500, $y, "Page {PAGE_NUM} of {PAGE_COUNT}", $font_bold, $size, [0, 0, 0]);
        }
    </script>
</body>
</html>