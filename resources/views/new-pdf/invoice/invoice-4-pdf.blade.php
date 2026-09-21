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
    $Adjustment_Amount = number_format($invoice['adjustment'], 2, '.', '');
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
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        @page{
            margin:33px 0 !important;

        }


        @font-face {
        * {
            font-family: "IBM Plex Sans", sans-serif;
        }
        }
        footer {
            position: fixed;
            bottom: 0cm;
            left: 0cm;
            right: 0cm;
            height: 2cm;
        }
        .header-main {
            background-color: #EEF5FF;
            margin-bottom: 20px;
            transform:translateY(-33px)
        }

        /* General layout styling */
        body {
            font-family: "IBM Plex Sans", sans-serif !important;
            color: #000;
            isolation: isolate;
        }
        .symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
        .header-left-top {
            padding-bottom: 5px;
        }

        .shape-1 {
            background-color: #CFE2FF;
            position: fixed;
            top: 0;
            left: 0;
            width: 45%;
            height: 40px;
            transform:translateY(-33px)
        }
        .shape-1::after {
            content: "";
            display: block;
            border-left: 25px solid transparent;
            border-right: 25px solid transparent;
            border-top: 40px solid #BED8FF;
            position:relative;
            width: 0;
            left: 333px;
            top: 0;
        }
        .shape-2{
            /* background-color: #CFE2FF; */
            width: 45%;
            float:right;
            position: relative;
            top:0;
            border-bottom: 40px solid #CFE2FF;
            border-left: 40px solid transparent;
            margin-top: -33px;
            transform:translateY(-33px)
        }
        .shape-2::after {
            content: "";
            display: inline-block;
            border-left: 19px solid transparent;
            border-right: 27px solid transparent;
            border-top: 27px solid #BED8FF;
            position:relative;
            float:left;
            margin-left:-59px;
            margin-top: 13px;

        }
        .pdf-container {
            width: 100%;
            /* width: 816px; */
            margin: 0 auto;
            background-color: #fff;
            page-break-inside: auto;
        }

        .invoice-heading {
            font-family: "Roboto", sans-serif !important;
            color: #000000;
            font-weight: bold;
            text-transform:uppercase;
            text-decoration: none;
            font-size: 20px;
            line-height: 26px;
            width: 40%;
            display: inline-block;

        }

        .header-invoice {
            color: black;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 20px;
            font-weight: 600;
            font-style: italic;
            padding-top: 0;
            padding-bottom: 10px;
            margin: 0;

        }
        .status{
            width: 50%;
            /* float: right; */
            /* text-align: right; */
            background-color: green;
        }
        .invoice--label {
            padding: 0 16px ;
            height: 18px;
            line-height:11px !important;
            font-size: 10px;
            font-weight:bold;
            border-radius: 5px;
            display: inline-block;
            text-transform: capitalize;
            outline: none;
            margin-top: 8px;
        }
        .invoice--label.bg-green{
            color:#916818;
            background-color: #f8e7c9;
            border-color:#916818;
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
            padding: 50px 30px 20px ;
        }


        .header-main-right {
            float: right;
            width: 35%;
            padding: 50px 50px 37px 0;
        }
        .header-main-right.w-40{
            width: 40%;
        }
        .invoice-info{
            overflow: hidden;
        }
        .invoice-info,td{
            border:1px solid #000 !important;
        }
        .header-right-top {
            padding: 0 !important;
            padding-bottom: 10px;
            /*width: 90px;*/
        }

        .company-logo {
            /* background-color: red; */
            width:90px;
            /* margin-right: 5px; */
        }
        /*
            .company-logo img {
              width: 100%;
              height: 100%;
              object-fit: contain;

            } */
        .company-name{
            text-align: left;
            font-size: 22px;
            font-weight: bold;
            vertical-align: middle;
            padding-left:10px !important;
            text-transform: uppercase;
        }

        .invoice-tbl--data {
            line-height: 13px;
            color: #000000;
            padding-bottom: 5px;
            vertical-align: top;

        }


        .td-width-first {
            width: 17%;
        }

        .td-width-second {
            width: 20px;
            text-align:center;
        }

        .td-width-third {
            width: 77%;
            overflow: hidden;
            max-height: 4.6em;
        }

        .text--truncate {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.5em;
            max-height: 4.6em;
        }

        .td-invoice--first {
            width: 40%;
            text-align: left;
        }

        .td-invoice--second {
            width: 10%;
            text-align: center;
        }

        .td-invoice--third {
            width: 60%;
            text-align: right;
        }

        .__billing-details--sec {
            max-width: 700px;
            padding: 0 30px 0 30px;
            transform:translateY(-22px)

        }

        .__bills-tbl-left {
            width: 50%;
            padding-right: 10px;
            vertical-align: top;
        }
        .__bills-tbl-left.w-33{
            width: 33.33%;
        }
        .__bills-tbl-left.w-33 .cell,
        .__bills-tbl-center.w-33 .cell{
            width: 125px;
        }
        .__bills-tbl-center{
            width: 33.33%;
            padding-right: 10px;
            vertical-align: top;
        }
        .__bills-tbl-center.w-50{
            width: 50%;
        }
        .__bills-tbl-left table td,
        .__bills-tbl-center table td{
            line-height: 14px !important;
        }
        .address-row {
            vertical-align: top;
        }

        .__bills-tbl-right {
            width: 50%;
        }
        .__bills-tbl-right.w-33{
            width: 33.33%;
        }
        .__bills-tbl-right.w-0{
            width: 0;
            display: none;
        }
        .label-cell {
            line-height: 13px;
            text-align: left;
            width: 30px;
        }

        .empty-td {
            width: 30px !important;
        }

        .font-md {
            font-size: 12px !important;
        }

        .font-sm {
            font-size: 10px !important;
        }

        .font-xs {
            font-size: 8px !important;
        }

        .colon-cell {
            width: 14px;
            font-size: 10px;
            text-align: center;
            color:#000;
            padding: 0 10px 0 0;
        }

        .header-cell {
            font-size: 12px;
            line-height: 17px !important;
            color:#0D54BF;

        }

        .cell {
            text-overflow: ellipsis;
            width: 200px ;
            line-height: 13px !important;
            word-break: break-word;
            word-wrap: break-word;
            white-space: normal;
        }
        .word-break{
            word-break: break-word;
            word-wrap: break-word;
            white-space: normal;
        }
        .invoice--summary-label {
            font-size: 10px;
            width: 50%;
            margin-right: 10px;
            line-height: 14px;
            color:#161616;
            vertical-align:top;
        }

        .invoice--summary-value {
            text-align: right;
            font-size: 10px !important;
            line-height: 14px;
            width: 45%;
            padding-right: 10px !important;
            color:#161616;
            vertical-align:top;
        }

        .invoice--summary-separator {
            width: 10%;
            text-align: center;
            font-size: 10px;
            color:#161616;
            line-height: 14px;
            vertical-align:top !important;
        }

        .text-style {
            font-size: 10px;
            line-height: 14px !important;
            color: #161616;
            padding: 0 !important;
            margin: 0 !important;
            margin-bottom: 2px;
        }

        .fw-600 {
            font-weight: 600 !important;
        }

        .fw-400 {
            font-weight: 400 !important;
        }

        .float-left {
            float: left;
        }

        .float-right {
            float: right;
        }

        .w-40 {
            width: 40%;
        }

        .w-60 {
            width: 60%;
        }

        .mb-5 {
            margin-bottom: 5px;
        }

        .draft {
            color: #e1e4e5;
            border-color: #e1e4e5;
        }

        .overdue {
            color: #fce5e1;
            border-color: #fce5e1;
        }

        .paid {
            color: #e4f0e6;
            border-color: #e4f0e6;
        }

        table {
            border-collapse: collapse !important;
        }

        .listing--table {
            border-collapse: collapse !important;
            border-spacing: 0 !important;
            padding: 0 30px !important;
        }
        /* .listing--table thead::before{
            content: '';
            display: block;
            border-bottom: 25px solid #32557f;
            border-right: 25px solid transparent;
            width: 40%;
            height: 29px;
            transform:translate(0,-10px)
        } */
        .listing--table tbody tr:nth-child(even) td {
            background-color: #f2f2f2 !important; /* Off-white background for even rows */
        }
        .listing--table tbody tr:nth-child(odd)   td {
            background-color: #fff !important; /* White background for odd rows */
        }
        .listing--table tbody tr:nth-child(even) td table tr td {
            background-color: #f2f2f2 !important; /* Off-white background for even rows */
        }
        .listing--table tbody tr:nth-child(odd)   td table tr td  {
            background-color: #fff !important; /* White background for odd rows */
        }
        .listing--table th,
        td {

            border: none !important;
            padding: 0 10px 0 0 !important;
            margin: 0;
        }

        .listing--table td {

            vertical-align: top !important;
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
        .notes--table,
        .notes--table td {
            font-size: 12px;

        }

        @media print {
            th {
                /*background-color: #161616 !important; !* Specify the color you want *!*/
                -webkit-print-color-adjust: exact;
                /* For Webkit browsers like Chrome and Safari */
                color-adjust: exact;
                /* For Firefox */
            }

            * {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        }

        .danger--value {
            color: red;
        }

        .listing--table th {
            margin: 0;
            font-size: 12px;
            vertical-align: middle;
            background-color: #0D54BF !important;
        }

        .listing--table th p {
            line-height: 12px !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .listing--table th:nth-child(1),
        .listing--table td:nth-child(1) {
            width: 5%;

        }
        .listing--table th:nth-child(2),
        .listing--table .item--name {
            width: 50%;

        }

        .listing--table th:nth-child(3),
        .listing--table .item--qty {
            width: 10%;
        }

        .listing--table th:nth-child(4),
        .listing--table .item--rate {
            width: 10%;
        }


        .listing--table th:nth-child(5),
        .listing--table .item--amount {
            width: 25%;
            white-space: normal;
            word-wrap: break-word;
            text-align: right;
        }

        .listing--table .item--rate {
            text-align: right !important;
        }

        .discount--tbl td:nth-child(5) span,
        .listing--table td {
            padding-right: 5px;
            vertical-align: top;
            padding-left: 0px !important;
            padding-top: 6px;
            padding-bottom: 6px;
            font-size: 12px;
            border-bottom-style: solid;
            border-bottom-width: 1px;
            border-bottom-color: #E4E4E4;
            font-weight: 500;
            margin: 0 !important;
        }

        .listing--table td span {
            font-size: 10px;
            margin: 0;
            padding: 4px 0 !important;
            font-weight: 400
        }
        .discount--tbl th:nth-child(1),
        .discount--tbl td:nth-child(1){
            width: 5% !important;
        }
        .discount--tbl th:nth-child(2),
        .discount--tbl .item--name {
            width: 41% !important;
        }

        .discount--tbl th:nth-child(3),
        .discount--tbl .item--qty {
            width: 10% !important;
        }

        .discount--tbl th:nth-child(4),
        .discount--tbl .item--discount {
            width: 9% !important;
        }

        .discount--tbl th:nth-child(5),
        .discount--tbl .item--rate {
            width: 13% !important;
        }

        .discount--tbl th:nth-child(6),
        .discount--tbl .item--amount {
            width: 22% !important;
            word-break: break-word;
        }



        .text-left {
            text-align: left !important;
        }

        .text-right {
            text-align: right !important;
        }

        .text-center {
            text-align: center !important;
        }

        .clr-white {
            color: #fff !important;
        }

        .vertical--middle {
            vertical-align: middle !important;
        }

        .vertical--top {
            vertical-align: top !important;
        }

        .p-0 {
            padding: 0 !important;
        }

        .m-0 {
            margin: 0 !important;
        }
        .lh-10{
            line-height: 10px !important;
        }

        .items--total-td {
            float: left;
            width: 40%;
        }

        .d-block {
            display: block;
        }

        .items--total-tbl td {
            font-size: 12px;
            color: #161616;
            padding-left: 0 !important;
        }

        .items--total-tbl td:first-child {
            font-weight: 600;
        }

        .items--subtotal-td {
            width: 37%;
            padding-right: 30px !important;
        }

        .balance-due--tbl {
            background-color: #0D54BF;
            height: 33px;
            padding-right: 20px;
        }
        .balance-due--tbl td{
            font-size:12px !important;
            line-height:12px !important;
            vertical-align:middle;
            height: 33px;
            color: #fff;
        }
        .pr-20{
            padding-right: 20px !important;
        }
        .text-wrap{
            word-break: break-word; /* Break long words */
            word-wrap: break-word; /* Legacy compatibility */
            white-space: normal;
        }
        /* Conditional classes */
        .status--confirmed{
            background-color: #d4e7fa;
            color:#303940;
            /* border-color: #d4e7fa */
        }
        .status--draft{
            background-color:#e1e4e5;
            color:#525d66;
        }
        .status--overdue{
            background-color:#fce5e1;
            color:#802e20;
        }
        .status--partially-paid{
            background-color:#f8e7c9;
            color:#916818;
        }
        .status--paid{
            background-color:#e4f0e6;
            color:#1f5927;
        }
        .status--sent{
            background-color:#d4e7fa;
            color:#0071C6;
        }
        .invoice--footer1{
            position: fixed;
            top: 60px;
            left: 0;
            width: 432px;
            height: 48px;
            background-color: #CFE2FF;
        }
        .invoice--footer1::after{
            content:"";
            display: inline-block;
            border-top: 50px solid #fff;
            border-left: 50px solid transparent;
            float: right;
            transform:  translateX(2px);
            /* transform: translateY(50px);  */
        }
        .invoice--footer2{
            position: fixed;
            top: 80px;
            right: 0;
            background-color: #EEF5FF;
            width: 506px;
            height: 33px;
        }
        .invoice--footer2::before{
            content:"";
            display: inline-block;
            border-top: 34px solid #CFE2FF;
            border-right: 34px solid transparent;
            transform: translateY(0) , translateX(-2px);
        }
        .footer-heading{
            font-size: 10px;
            line-height: 14px;
            text-align: right;
            color: #161616;
        }
        .page-no{
            position:absolute;
            bottom: 0;
            right: 50px;
        }
        .term-condition{
            position:absolute;
            bottom: 0;
            left:40px;
            /* z-index: 10; */
        }
        .terms--tbl{
            transform:translateY(50px)
        }
        .discount--tbl th,
        .listing--table th{
            padding-top: 7px !important;
            padding-bottom: 7px !important;
            line-height: 10px !important;
        }
        .info-tbl,.info-tbl td{
            /* border:1px solid #000 !important; */
        }
    </style>
</head>

<body class="pdf-container">
<header>
    <div class="shape-1"></div>
    <!-- Header section -->
    <div class="header-main clearfix">

        <!-- Ending the header main left -->
        <div class="header-main-left  clearfix">
            <div class="header-right-top" >
                <table class="w-100 info-tbl" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="company-logo p-0 ">

                            @if(!empty($invoice['organization']['logo']))
                                <img class="p-0 m-0" style="width:80px;object-fit:contain;"  src="{{config('constants.AWS_S3_URL_IMS'). $invoice['organization']['logo'] }}" alt="Company Logo">
                            @else
                                <img style="width:100px;max-width:100px;object-fit:contain;" class="p-0 m-0" src="{{config('constants.AWS_S3_URL_IMS'). $defaultLogoPDF  }}" alt="Company Logo">
                            @endif

                        </td>
                        <td>
                            <h1 class="company-name text-wrap" style="word-break: break-word;">

                                @if(isset($invoice['organization']['name']) && !empty($invoice['organization']['name']))
                                    {{$invoice['organization']['name']}}
                                @endif
                            </h1>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- header invoice details -->
            <div class="header-invoice-details" style="clear:both !important">
                <table class="w-100" cellspacing="0" cellpadding="0">
                    @if(isset($invoice['organization']['legal_address']) && $invoice['organization']['legal_address'] !=null)
                        <tr>
                            <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Office</td>
                            <td class="invoice-tbl--data td-width-second  fw-600 font-md ">:</td>
                            <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md " style="word-break: break-word;"> {{$invoice['organization']['legal_address']}} </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Cell</td>
                        <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                        <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md" style="word-break: break-word;"> {{$invoice['organization']['phone']}} </td>
                    </tr>
                    @if($pdfSettingsPreference['license'] && $invoice['organization']['license_no'])
                        <tr>
                            <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">LIC No.</td>
                            <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                            <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md" style="word-break: break-word;">{{($invoice['organization']['license_no']) ? $invoice['organization']['license_no'] : 'N/A'}} </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Address</td>
                        <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                        <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md" style="word-break: break-word;">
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

        <table class=" w-100 header-main-right {{ $invoice['status'] == 'partially paid' ? 'w-40' : '' }}" cellspacing="0" cellpadding="0" >
            <tr>
                <td class="p-0 m-0"  colspan="3" >
                    <table class="w-100 info-tbl" cellpadding="0" cellspacing="0" >
                        <tr>
                            <td class="p-0 m-0 invoice-heading" style="padding-bottom:7px !important"> INVOICE</td>
                            <td class="p-0 m-0" >

                                <div class="float-right">
                                    <p class=" invoice--label status--{{ $invoice['status'] }} {{ $invoice['status'] == 'partially paid' ? 'bg-green' : '' }}">{{ $invoice['status'] }}</p>
                                </div>
                            </td>
                        </tr>

                    </table>
                </td>

            </tr>
            <!-- header invoice details -->
            <tr>
                <td colspan="3" class="header-invoice-details  w-100 p-0 m-0">
                    <table class="w-100 p-0 m-0" cellspacing="0" cellpadding="0">
                        <tr>
                            <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm">Invoice No.</td>
                            <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                            <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm" style="word-break: break-word;"> {{ $invoice[ 'invoice_no' ]}} </td>
                        </tr>
                        <tr>
                            <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm">Invoice date</td>
                            <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                            <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm"> {{ App\Helpers\formatDate($invoice['invoice_date'], $invoice['organization']) }} </td>
                        </tr>
                        <tr>
                            <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Terms </td>
                            <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                            <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm" style="word-break: break-word;"> {{ $invoice['invoice_term_name'] }} </td>
                        </tr>
                        <tr>
                            <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Order No. </td>
                            <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                            <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm" style="word-break: break-word;"> {{ $invoice['order_no'] }} </td>
                        </tr>
                        <tr>
                            <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Sale Rep </td>
                            <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                            <td class="invoice-tbl--data text-wrap td-invoice--third m-0 p-0 fw-400 font-sm" style="word-break: break-word;"> {{ $invoice['sales_person'] ? $invoice['sales_person']['name'] : ''}} </td>
                        </tr>
                        <tr>
                            <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm"> Due date</td>
                            <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                            <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm"> {{ App\Helpers\formatDate($invoice['due_date'], $invoice['organization']) }} </td>
                        </tr>
                    </table>
                </td>

            </tr>
        </table>

    </div>
    <!-- Shape 2 section -->
    <div class="shape-2"></div>
    <!-- Content section -->
    <table cellspacing="0" cellpadding="0" class="__billing-details--sec  w-100  m-0 info-tbl" >
        <tr>
            <td style="height: 7px;"></td>
        </tr>
        <tr>
            <!-- Bill to Table -->
            <td class="__bills-tbl-left {{ ($pdfSettingsPreference['showShipTo']) &&  ($invoice['note']) ? 'w-33' : ''}}">
                <table class="w-100 table" cellpadding="0" cellspacing="0">
                    <tr>
                        <!-- <td class="empty-td p-0 m-0">&nbsp;</td> -->
                        <td colspan="3" class="header-cell m-0 p-0 font-md fw-600 vertical--top">Bill to</td>
                    </tr>
                    <tr>
                        <!-- <td class="empty-td p-0 m-0">&nbsp;</td> -->
                        <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Company</td>
                        <td class="colon-cell m-0 p-0  vertical--top font-sm fw-600">:</td>
                        <td class="cell m-0 p-0 vertical--top font-sm fw-400 " style="word-break: break-word;">
                            {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}
                        </td>
                    </tr>

                    <tr >
                        <!-- <td class="empty-td p-0 m-0">&nbsp;</td> -->
                        <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Name</td>
                        <td class="colon-cell m-0 p-0  vertical--top font-sm fw-600">:</td>
                        <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="word-break: break-word;">
                            @if($billingAddress)
                                {{$billingAddress['attention'] ? $billingAddress['attention'] : $invoice['display_name']}}
                            @else
                                {{$invoice['display_name']}}
                            @endif
                        </td>
                    </tr>
                    <tr class="address-row">
                        <!-- <td class="empty-td p-0 m-0">&nbsp;</td> -->
                        <td class="label-cell invoice-tbl--data td-width-first m-0 p-0 vertical--top font-sm fw-600" style="padding-bottom: 0;">Address</td>
                        <td class="colon-cell p-0 m-0 vertical--top font-sm fw-600">:</td>
                        <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="line-height: 12px;word-break: break-word;">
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
                        <!-- <td class="empty-td p-0 m-0">&nbsp;</td> -->
                        <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Cell</td>
                        <td class="colon-cell m-0 p-0  vertical--top font-sm fw-600">:</td>
                        <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="word-break: break-word;">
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
                       <!-- <td class="empty-td p-0 m-0" >&nbsp;</td> -->
                       <td class="label-cell vertical--top font-sm fw-600 p-0 m-0" >LIC No.</td>
                       <td class="colon-cell p-0 vertical--top font-sm fw-600  m-0">:</td>
                       <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="word-break: break-word;">@if(isset($invoice['customer'][ 'license_no' ]) && !empty($invoice['customer'][ 'license_no' ]))
                         {{ $invoice['customer'][ 'license_no' ] }}
                         @else
                         &nbsp;
                         @endif
                       </td>
                     </tr>--}}


                    <tr>
                        <!-- <td class="empty-td p-0 m-0">&nbsp;</td> -->
                        <td style="height: 5px;"></td>
                    </tr>
                </table>
            </td>
            @if($pdfSettingsPreference['showShipTo'])
                <td class="__bills-tbl-center  {{!($invoice['note']) ? 'w-50' : 'w-33' }}" >
                    <table class="w-100 table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="empty-td  p-0 m-0">&nbsp;</td>
                            <td colspan="3" class="header-cell m-0 p-0 font-md fw-600 vertical--top">
                                Ship to
                            </td>
                        </tr>
                        <tr>
                            <td class="empty-td  p-0 m-0">&nbsp;</td>
                            <td class="label-cell vertical--top font-sm fw-600 p-0 m-0"> Company</td>
                            <td class="colon-cell m-0 p-0 vertical--top font-sm fw-600" >:</td>
                            <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="word-break: break-word;" >
                                {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}
                            </td>

                        </tr>
                        <tr>
                            <td class="empty-td  p-0 m-0">&nbsp;</td>
                            <td class="label-cell vertical--top m-0 p-0 font-sm fw-600">
                                Name

                            </td>
                            <td class="colon-cell vertical--top m-0 p-0 font-sm fw-600">:</td>
                            @if($shippingAddress)
                                <td class="cell font-sm fw-400 vertical--top p-0 m-0 " style="word-break: break-word;">{{$shippingAddress['attention'] ? $shippingAddress['attention'] : $invoice['display_name']}}</td>
                            @else
                                <td class="cell font-sm fw-400 vertical--top p-0 m-0" style="word-break: break-word;">{{$invoice['display_name']}}</td>
                            @endif
                        </tr>
                        <tr class="address-row">
                            <td class="empty-td  p-0 m-0">&nbsp;</td>
                            <td class="label-cell vertical--top m-0 p-0 font-sm fw-600">
                                Address

                            </td>
                            <td class="colon-cell vertical--top m-0 p-0 font-sm fw-600">:</td>
                            <td class="cell vertical--top font-sm fw-400 vertical--top p-0 m-0" style="word-break: break-word;">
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
                            <td class="empty-td  p-0 m-0">&nbsp;</td>
                            <td class="label-cell m-0 p-0 font-sm fw-600 vertical--top ">
                                Cell

                            </td>
                            <td class="colon-cell m-0 p-0 font-sm fw-600 vertical--top ">:</td>
                            <td class="cell font-sm fw-400 vertical--top p-0 m-0" style="word-break: break-word;">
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
                        </tr>
                        {{--<tr>
                            <td class=" label-cell vertical--top font-sm fw-600 p-0 m-0">
                                    LIC No.

                            </td>
                            <td class="colon-cell font-sm fw-600 vertical--top p-0 m-0">:</td>
                            <td class="cell font-sm fw-400 vertical--top p-0 m-0" style="word-break: break-word;">@if(isset($invoice['customer'][ 'license_no' ]) && !empty($invoice['customer'][ 'license_no' ]))
                                    {{ $invoice['customer'][ 'license_no' ] }}
                                @else
                                    &nbsp;
                                @endif</td>
                        </tr>--}}
                    </table>
                </td>
            <!-- @else
            <td class="__bills-tbl-center"></td> -->
            @endif
        <!-- <td style="width: 50px !important;background-color:#161616">&nbsp;</td> -->
            <!-- Ship to Table -->
            @if($invoice['note'])
                <td class="__bills-tbl-right vertical--top {{($pdfSettingsPreference['showShipTo']) ? 'w-33' : ''}}" style=" padding-right:10px !important">

                    <table class="w-100 border-collapse"  cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="height: 15px;"></td>
                        </tr>
                        <tr>
                            <td  >
                                <table class="w-100"  cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td style="width: 15px;">&nbsp;</td>
                                        <td class="text-style fw-600 p-0 m-0">Dear Client,</td>
                                    </tr>
                                </table>

                            </td>
                        </tr>
                        <tr>
                            <td>
                                <table class="w-100"  cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td style="width: 15px;">&nbsp;</td>
                                        <td class="text-style fw-400 lh-10 p-0 m-0 word-break" style="word-break: break-word;">
                                            @php echo html_entity_decode(nl2br($invoice['note'])) @endphp
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <table class="w-100"  cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td style="width: 15px;">&nbsp;</td>
                                        <td class="text-style fw-400 p-0 m-0">Thanks!</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <!-- <tr>
                          <td style="height: 10px"></td>
                        </tr> -->
                    </table>
                </td>
            @else
                <td class=" p-0 m-0 __bills-tbl-right w-0"></td>
            @endif

        </tr>
    </table>
</header>
<footer>
    <div  class="invoice--footer1">
        <p class="footer-heading term-condition" >* Terms & conditions applied</p>
    </div>
    <div class="invoice--footer2"></div>
    <p style="visibility:hidden" class="footer-heading page-no">Page <span>1</span>  of <span>1</span> </p>
</footer>

<!--Table section-->
<main>
    <table class="w-100 listing--table {{ $invoice['discount_level'] == 'item' ? 'discount--tbl' : '' }}" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
        <thead  style="background-color: #0D54BF">
        <tr>
            <th class="clr-white p-0 m-0 font-sm fw-600"  style="padding-left:10px !important; text-align:left !important">#</th>
            <th class="clr-white p-0  m-0  text-left font-sm fw-600" style="padding-right:10px ;">Service
            </th>
            <th class="clr-white m-0 p-0  font-sm fw-600 item--qty"  style="text-align:left !important;">Quantity
            </th>
            @if($invoice[ 'discount_level' ] == 'item')
                <th class="clr-white m-0 p-0 text-right font-sm fw-600"  style="">
                    Discount
                </th>
            @endif
            <th class="clr-white text-right p-0 m-0 text-right font-sm fw-600"  style="">
                Rate
            </th>
            <!-- style="padding-right: 10px;text-indent: 0;text-align: right;color: #fff;margin:0 !important;padding:8px 10px 8px 0;line-height:12px" -->
            <th class="clr-white p-0 m-0 text-right font-sm fw-600 item--amount"  style="padding-right:20px !important;">
                Amount
            </th>
        </tr>
        </thead>
        <tbody>
        <?php $i=1; ?>
        @foreach( $invoice['invoice_details'] as $index => $item )
            <tr>

                @if($invoice[ 'discount_level' ] == 'item')
                    <td colspan="6" class=" p-0 m-0">
                @else
                    <td colspan="5" class="p-0 m-0">
                        @endif
                        <table style="width: 100%;border-bottom:1px solid #e5e5e5" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="p-0 m-0" style="height: 5px;"></td>
                            </tr>
                            <tr>
                                <td class=" font-sm fw-400  p-0 text-left m-0" style="padding-left:10px !important;" >{{$i}}</td>
                                <td class="item--name font-sm  m-0"  style="">
                                    {{ $item['item_name'] }}<br>
                                    @if($item['extra_description'] !== null)
                                        <span class="font-xs p-0 m-0" style="word-break: break-word;">{{ $item['extra_description'] }}</span>
                                    @endif
                                </td>
                                <td class="item--qty text-left  m-0 font-sm fw-400"  style="">
                                    {{ $item['quantity'] }}<br>
                                    <span class="font-xs m-0 p-0" style="word-break: break-word">{{ $item['item']['unit'] }}(s)</span>
                                </td>
                                @if($invoice[ 'discount_level' ] == 'item')
                                    <td class="item--discount text-right   m-0 font-sm fw-400"  style="padding-right:5px">
                                        @if($item['discount_type']== 'amount')
                                            <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item[ 'discount_item_level' ], 2, '.', '') }}
                                        @else
                                            {{ $item[ 'discount_item_level' ] }}{{ '%' }}
                                        @endif

                                    </td>
                                @endif
                                <td class="item--rate  m-0 text-right font-sm fw-400"  style="">
                                    <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item[ 'rate' ], 2, '.', '') }}
                                </td>
                                <td class="item--amount text-right    m-0 font-sm fw-400"  style="padding-right:20px !important;">
                                    <!-- <span> -->
                                @if( $invoice['discount_level'] != 'item' )
                                    {{--@if(isset($item['amount'])) {{ $item['amount'] }} @endif--}}
                                    <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item['quantity'] * $item['rate'], 2, '.', '') }}
                                @else
                                    @php
                                        $total_amount = number_format($item['quantity'] * $item['rate'], 2, '.', '');
                                    @endphp
                                    @if($item['discount_type'])
                                        <span class="symbol">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount( $item['discount_type'],$item['discount_item_level'],$total_amount) !!}
                                    @else
                                        <span class="symbol">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount( $invoice['discount_type'],$item['discount_item_level'],$total_amount) !!}
                                    @endif
                                @endif
                                <!-- </span> -->
                                </td>
                            </tr>
                            <tr>
                                @if($invoice[ 'discount_level' ] == 'item')
                                    <td class="p-0 m-0" style="height: 6px;" colspan="6"></td>
                                @else
                                    <td class="p-0 m-0" style="height: 6px;" colspan="5"></td>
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
                $i++;
            @endphp

        @endforeach

        </tbody>
    </table>
    <table class="w-100" cellpadding="0" cellspacing="0" style="padding: 0 0 0 58px !important;">
        <tr>
            <td class="vertical--top items--total-td">
                <table class="w-100 info-tbl" cellpadding="0" cellspacing="0" >
                    <tr>
                        <td style="height: 7px;"></td>
                    </tr>
                    <tr>
                        <td class="d-block p-0 m-0">
                            <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="font-sm fw-600" style="width:78px !important;">Items in total </td>
                                    <td class="text-center font-sm fw-600" style="width:20px !important;">: </td>
                                    <td class="font-sm fw-400">{{$totalIndex}}</td>
                                </tr>
                            </table>
                        </td>

                        <td class="p-0 m-0">
                                        <table class="w-100" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td class="font-sm fw-600 p-0 m-0" >Total Quantity: </td>
                                                <td class="font-sm fw-400 p-0 m-0 text-wrap">{{$totalQuantity}}</td>
                                            </tr>
                                        </table>
                                    </td>

                    </tr>

                </table>
            </td>
            <td colspan="1"></td>
            <td class="vertical--top items--subtotal-td p-0 m-0">
                <table class="w-100" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="height: 7px;"></td>
                    </tr>
                    <tr>
                        <td class="p-0 m-0">
                            <table cellpadding="0" cellspacing="0" class="botton-table w-100 p-0 m-0">
                                <tr>
                                    <td class="w-100 p-0 m-0">
                                        <table class="w-100" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td class="invoice--summary-label text-right fw-600  p-0 m-0">Subtotal</td>
                                                <td class="invoice--summary-separator fw-600  p-0 m-0">: </td>
                                                <td class="invoice--summary-value f fw-400 pr-20 text-wrap p-0 m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($subTotal, 2, '.', '') }}</td>
                                            </tr>
                                        </table>
                                    </td>

                                </tr>
                                <tr>
                                    <td class="w-100 p-0 m-0">
                                        @foreach( $taxSummary as $taxValue )
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td class="invoice--summary-label text-right fw-600 p-0 m-0">{{ $taxValue['name']}} ({{ $taxValue['rate']}}%)</td>
                                                    <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                                                    <td class="invoice--summary-value fw-400 pr-20 text-wrap p-0 m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($taxValue['total'], 2, '.', '')}}</td>
                                                </tr>
                                            </table>
                                        @endforeach
                                        @if($invoice['discount_level'] != 'item')
                                            @if($invoice['discount'] > 0)
                                                <table class="w-100" cellpadding="0" cellspacing="0">
                                                    <tr>
                                                        <td class="invoice--summary-label text-right fw-600 p-0 m-0">Discount</td>
                                                        <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                                                        <td class="invoice--summary-value fw-400 pr-20 text-wrap p-0 m-0 p-0 m-0">-{{ number_format($invoice['discount'], 2, '.', '') }}</td>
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
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td class="invoice--summary-label text-right fw-600 p-0 m-0">{{$discountLabel}}</td>
                                                    <td class="invoice--summary-separator font-sm fw-600 p-0 m-0">: </td>
                                                    <td class="invoice--summary-value danger--value fw-400 pr-20 text-wrap p-0 m-0">{!! htmlentities("(-) ") !!}{{ number_format($discountAmount, 2, '.', '') }}</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                @endif
                                @if( $invoice[ 'adjustment' ] != 0 )
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                @if( $invoice[ 'adjustment' ] >= 0 )
                                                    <tr>
                                                        <td class="invoice--summary-label text-right fw-600 p-0 m-0">Adjustments</td>
                                                        <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                                                        <td class="invoice--summary-value fw-400 pr-20 text-wrap p-0 m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice['adjustment'], 2, '.', '') }}</td>
                                                    </tr>
                                                @else
                                                    <tr>
                                                        <td style="text-align: right;" class="invoice--summary-label text-right fw-600">Adjustments</td>
                                                        <td class="invoice--summary-separator  fw-600">: </td>
                                                        <td class="invoice--summary-value fw-400 pr-20 text-wrap">{!! htmlentities("(-) ") !!} {!! htmlentities( substr($Adjustment_Amount, 1)) !!}</td>
                                                    </tr>
                                                @endif
                                            </table>
                                        </td>

                                    </tr>
                                @endif
                                @if( $invoice[ 'shipping_charge' ] != 0 )
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td class="invoice--summary-label text-right fw-600 p-0 m-0">Shipping & Handling</td>
                                                    <td class="invoice--summary-separator  fw-600  p-0 m-0">: </td>
                                                    <td class="invoice--summary-value fw-400  p-0 m-0 pr-20 text-wrap"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'shipping_charge' ], 2, '.', '') }}</td>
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
                            <!-- <tr>
                    <td style="height: 7px;"></td>
                  </tr> -->
                                <tr>
                                    <td class="w-100 p-0 m-0">
                                        <table class="w-100" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td class="invoice--summary-label text-right fw-600 p-0 m-0">Total</td>
                                                <td class="invoice--summary-separator fw-600 p-0 m-0">: </td>
                                                <td class="invoice--summary-value fw-400 pr-20 text-wrap p-0 m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'total' ], 2, '.', '') }}</td>
                                            </tr>
                                        </table>
                                    </td>

                                </tr>

                                @if($invoice[ 'payment_made' ] > 0)
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td class="invoice--summary-label text-right fw-600 p-0 m-0"> Payment made</td>
                                                    <td class="invoice--summary-separator fw-600 p-0 m-0">: </td>
                                                    <td class="invoice--summary-value fw-400 pr-20 text-wrap p-0 m-0">(-) {{ number_format($invoice[ 'payment_made' ], 2, '.', '') }}</td>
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
                                                    <td class="invoice--summary-label text-right fw-600 p-0 m-0"> Credit Applied</td>
                                                    <td class="invoice--summary-separator fw-600 p-0 m-0">: </td>
                                                    <td class="invoice--summary-value fw-400 pr-20 text-wrap p-0 m-0">(-) {{ number_format($invoice[ 'payment_via_credits' ], 2, '.', '') }}</td>
                                                </tr>
                                            </table>
                                        </td>
                                @endif
                                <tr>
                                    <td style="height:7px"></td>
                                </tr>
                                <tr>

                                    <td class="w-100 p-0 m-0 vertical--middle ">
                                        <table class="w-100  balance-due--tbl" cellpadding="0" cellspacing="0" >
                                            <tr>
                                                <td class="invoice--summary-label font-md text-right fw-600  p-0 m-0" style=" width:61%" >Balance Due</td>
                                                <td class="invoice--summary-separator font-md fw-600  p-0 m-0 vertical--middle" >:</td>
                                                <td class="invoice--summary-value font-md fw-400 text-wrap   p-0 m-0" ><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'payment_due' ], 2, '.', '') }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <!-- <td style="height: 50px;"></td> -->
                                </tr>
                            </table>

                        </td>


                </table>
            </td>
        </tr>
    </table>
    @if($invoice['terms_and_condition'])
        <table class="w-100"  cellspacing="0" cellpadding="0" >
            <tr>
                <td class="p-0 m-0 ">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="font-sm fw-600 p-0 m-0" style="padding-left:58px !important">Terms & conditions</td>
                        </tr>

                        <tr>
                            <td class="terms--listing text-wrap" style="padding-left:58px !important;word-break: break-word;">
                                @php echo html_entity_decode(nl2br($invoice['terms_and_condition'])) @endphp

                            </td>
                        </tr>
                    </table>
                </td>
                <td class="p-0 m-0 " style="width:45%">&nbsp;</td>
            </tr>

        </table>
    @endif

</main>
<script type="text/php">
        if ( isset($pdf) ) {
            $h = $pdf->get_height();
            $font_bold = $fontMetrics->getFont("IBM Plex Sans", "400");
            $size = 8;
            $text_height = $fontMetrics->getFontHeight($font_bold, $size);
            $y = $h - $text_height -9 ;
            $pdf->page_text(500, $y, "Page {PAGE_NUM} of {PAGE_COUNT}", $font_bold, $size, [0, 0, 0]);
        }
    </script>
</body>

</html>