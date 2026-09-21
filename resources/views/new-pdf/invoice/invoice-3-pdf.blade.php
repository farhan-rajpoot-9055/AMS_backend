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


    /* Basic reset styles */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box !important;
    }
    @page {
      margin: 20px 0;
    }
    @font-face {
    * {
      font-family: "IBM Plex Sans", sans-serif;
    }
    }

    .header-main {
      padding-right: 50px;
      padding-bottom: 12px;
      margin-top:-10px;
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
      /* padding-bottom: 5px; */
    }

    body::before,.bg-layer{
      background-color: #EEF5FF;
      position: fixed;
      top: 0;
      left: 0;
      width: 321px;
      height: 100%;
      z-index: -1;
      transform:scaleY(1.1)
    }

    .pdf-container {
      width: 100%;
      max-width: 816px;
      margin: 0 auto;
      /* padding: 10px; */
      background-color: #fff;
      page-break-inside: auto;  /* Break remaining text to the next page */
    }

    .invoice-heading {
      font-family: "Roboto", sans-serif !important;
      color: #0D54BF;
      font-weight: bold;
      text-decoration: none;
      font-size: 20px;
      text-transform: uppercase;
      width: 40%;
      transform:translateY(-10px)
    }
    .invoice--label {
      padding: 0 16px ;
      height: 16px;
      font-size: 10px;
      line-height:10px !important;
      font-weight:bold;
      border-radius: 5px;
      display: inline-block;
      text-transform: capitalize;
      color: #000;
      outline: none;
      margin-top: -1px;

    }
    .invoice--label.width-auto{
      width: auto;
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
      width: 334px !important;
      /* padding: 24px 0 20px ; */
      background-color: #D9E8FF;
      position: relative;
      margin-top: -40px;
    }
    .header-main-left::after {
      content:"";
      display: inline-block;
      border-top: 14px solid #DEEBFF;
      border-right: 14px solid transparent;
      position: relative;
      float:right;
      width: 0;
      margin-bottom: -10px;
      margin-left: 0;
    }
    .w-30{
      width: 30%;
    }
    .w-20{
      width: 20%;
    }
    .w-10{
      width: 10%;
    }
    .w-0{
      display: none;
      width: 0;
    }
    .width-30{
      width: 30px;
    }
    .width-40{
      width: 40px;
    }
    .company-info::after{
      content:"";
      display: inline-block;
      border-top: 14px solid #DEEBFF;
      border-right: 14px solid transparent;
      position: relative;
      float:right;
      width: 0;
      margin-bottom: -10px;
      margin-right: 0;
    }

    .header-main-right {
      width: 32%;
      padding-bottom: 10px;
      border-bottom:2px solid #0D54BF;
    }
    .header-main-right.w-35{
      width: 35%;
    }
    .header-right-top {
      padding: 0 !important;
      padding-bottom: 10px;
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
      width: 210px !important;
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
      text-align:right;
    }
    .__bills-tbl-left {
      vertical-align: top;
      width: 35%;
      padding-right: 10px;
    }
    .__bills-tbl-left.w-35{
      width: 35%;
    }
    .__bills-tbl-left.w-35 .cell,
    .__bills-tbl-center .cell{
      width: 125px;
    }
    .__bills-tbl-center{
      width: 35%;
      vertical-align: top;
      padding-right: 10px;
    }
    .__bills-tbl-left table td,
    .__bills-tbl-center table td{
      line-height: 14px !important;
    }
    .address-row {
      vertical-align: top;
    }

    .__bills-tbl-right {
      width: 45%;
    }
    .__bills-tbl-right.w-30{
      width: 30%;
    }

    .label-cell {
      line-height: 13px;
      text-align: left;
      width: 30px;
    }

    .empty-td {
      width: 25px !important;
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

    }

    .cell {
      line-height: 13px !important;
      width: 200px;
      word-break: break-word; /* Break long words */
      word-wrap: break-word; /* Legacy compatibility */
      white-space: normal;
    }

    .invoice--summary-label {
      font-size: 10px;
      width: 50%;
      margin-right: 10px;
      line-height: 10px !important;
      color:#161616;
      vertical-align: top !important;
      padding-bottom: 5px !important;
    }

    .invoice--summary-value {
      text-align: right;
      font-size: 10px !important;
      line-height: 10px !important;
      width: 45%;
      padding-right: 10px !important;
      color:#161616;
      padding-bottom: 5px !important;
    }

    .invoice--summary-separator {
      width: 10%;
      text-align: center;
      font-size: 10px;
      color:#161616;
      line-height: 10px !important;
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
      width: 40% !important;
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
      /* padding: 0 30px !important; */
    }

    .listing--table th,
    td {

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
      padding: 8px 0 !important;
      background-color: #0D54BF !important;
    }

    .listing--table th p {
      line-height: 12px !important;
      margin: 0 !important;
      padding: 0 !important;
    }

    .listing--table .item-heading,
    .listing--table .item--name {
      width: 50%;
      padding-left: 10px !important;
      background-color: green !important;
    }

    /* .listing--table td:first-child {
      padding-left: 2px !important;
    }

    .listing--table th:first-child p {
      padding-left: 10px
    } */

    .listing--table .qty-heading,
    .listing--table .item--qty {
      width: 11%;
      background-color: #f1f1f1 !important;
    }

    .listing--table .rate-heading,
    .listing--table .item--rate {
      width: 14%;
    }

    .listing--table .amount-heading {
      /* padding-right: 10px !important; */
      margin: 0 !important;
    }

    .listing--table .amount-heading,
    .listing--table .item--amount {
      width: 20%;
      /* padding-right: 10px !important; */
      white-space: normal;
      /* Allows line wrapping */
      word-wrap: break-word;
      text-align: right;
    }

    .listing--table .item--rate {
      text-align: right !important;
      padding: 0 !important;
      margin: 0 !important;
    }
    .listing--table thead .count-heading,
    .discount--tbl thead .count-heading{
      background-color: #093880 !important;
      width: 3%;
    }
    .listing--table  .counter,
    .discount--tbl  .counter{
      width: 3%;
    }
    .discount--tbl thead .item-heading,
    .listing--table thead .item-heading{
      background-color: #093880 !important;
    }
    .listing--table thead .item-shape{
      background-color: #093880 !important;
    }
    .listing--table thead .item-shape::before{
      content:"";
      display: inline-block;
      position: relative;
      float:right;
      margin-top: -7px;
      margin-right: -10px;
      border-top: 44px solid #0D54BF !important;
      border-left: 44px solid transparent !important;
    }
    .discount--tbl .discount-heading span,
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

    .discount--tbl .item-heading,
    .discount--tbl .item--name {
      width: 50% !important;
    }

    .discount--tbl .qty-heading,
    .discount--tbl .item--qty {
      width: 10%;
    }

    .discount--tbl .discount-heading,
    .discount--tbl .item--discount {
      width: 12%;
    }

    .discount--tbl .rate-heading,
    .discount--tbl .item--rate {
      width: 13%;
    }

    .discount--tbl .amount-heading,
    .discount--tbl .item--amount {
      width: 15%;
      padding-right: 10px !important;
      word-break: break-word;
    }
    .listing--table th,
    .discount--tbl th {
      padding-top: 5px !important;
      padding-bottom: 5px !important;
      line-height: 10px !important;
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

    .items--total-td {
      float: left;
      width: 42%;
      background-color: #EEF5FF;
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
      width: 35%;
    }

    .balance-due--tbl {
      background-color: #0D54BF;
      height: 33px;
      padding-right: 20px;
    }
    .balance-due--tbl td{
      font-size:12px !important;
      line-height:14px !important;
      vertical-align:middle !important;
      height: 33px;
      color: #fff;
    }
    .pr-20{
      padding-right: 20px !important;
    }
    .pr-5{
      padding-right: 5px !important;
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
    .terms--tbl{
      transform:translateY(50px)
    }
    .info-tbl,.info-tbl td{
      /* border:1px solid #000 !important; */
    }

    .listing--table td {
      background-color: #fff;
      vertical-align: top !important;
      border-bottom:1px solid #e5e5e5 !important;
      padding: 9px 0 !important;
    }
    .listing--table th,
    .discount--tbl th{
      background-color: #0D54BF;
      padding: 7px 0 !important;
    }
    footer {
      position: fixed;
      bottom: 0cm;
      left: 0cm;
      right: 0cm;
      height: 33px;
      background-color: #EFEFEF;
      transform:translateY(20px);
      margin: 0 30px;
    }
    .footer-heading{
      font-size: 10px;
      line-height: 14px;
      text-align: right;
      color: #161616;
    }
    .page-no{
      position:absolute;
      bottom: -5px;
      right: 50px;
    }
    .term-condition{
      position:absolute;
      bottom:-5px;
      left:40px;
      /* z-index: 10; */
    }
  </style>
</head>

<body class="pdf-container">
<div class="bg-layer"></div>
<!-- Header section -->
<header>
  <table class="header-main clearfix w-100">
    <tr>
      <td class="p-0 m-0">
        <table class="w-100 info-tbl" cellspacing="0" cellpadding="0" >
          <tr>
            <td class="m-0 p-0">
              <table class=" header-main-left  clearfix" cellspacing="0" cellpadding="0">
                <tr>
                  <td class="p-0 m-0" >
                    <table class="w-100 " cellspacing="0" cellpadding="0" >
                      <tr>
                        <td class="p-0 m-0">
                          <table class="w-100 info-tbl" cellspacing="0" cellpadding="0" >
                            <tr>
                              <td class="p-0 m-0" style="height:30px !important;">&nbsp;</td>
                            </tr>
                            <tr>
                              <td class="p-0 m-0" style="width: 30px;">&nbsp;</td>
                              <td class="company-logo  p-0 m-0" style="width:77px;height:56px">
                                @if(!empty($invoice['organization']['logo']))
                                  <img class="p-0 m-0 "  style="width:77px;max-width:77px;object-fit:contain;" src="{{config('constants.AWS_S3_URL_IMS'). $invoice['organization']['logo'] }}" alt="Company Logo">
                                @else
                                  <img style="width:120px;max-width:120px;object-fit:contain;" class="p-0 m-0 " src="{{config('constants.AWS_S3_URL_IMS'). $defaultLogoPDF  }}" alt="Company Logo">
                                @endif
                              </td>
                              <td class="p-0 m-0 text-wrap" style="text-align: left;font-size: 22px;font-weight: bold;vertical-align: middle;padding-left:10px !important;word-break:break-word">
                                @if(isset($invoice['organization']['name']) && !empty($invoice['organization']['name']))
                                  {{$invoice['organization']['name']}}
                                @endif

                              </td>

                            </tr>
                            <tr>
                              <td colspan="3" class="p-0 m-0" >&nbsp;</td>
                            </tr>
                          </table>
                        </td>
                      </tr>

                      <tr>
                        <td class="p-0 m-0">
                          <table class="w-100 company-info " cellspacing="0" cellpadding="0">
                            <tr>
                              <td class="p-0 m-0" style="width: 30px;">&nbsp;</td>
                              <td  class="header-invoice-details">
                                <table class="w-100 " cellspacing="0" cellpadding="0">
                                  @if(isset($invoice['organization']['legal_address']) && $invoice['organization']['legal_address'] !=null)
                                    <tr>

                                      <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Office</td>
                                      <td class="invoice-tbl--data td-width-second  fw-600 font-md ">:</td>
                                      <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md" style="word-break:break-word">{{$invoice['organization']['legal_address']}}</td>
                                    </tr>
                                  @endif
                                  <tr>
                                    <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Cell</td>
                                    <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                                    <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md"
                                    style="word-break:break-word"> {{$invoice['organization']['phone']}} </td>
                                  </tr>
                                  @if($pdfSettingsPreference['license'] && $invoice['organization']['license_no'])
                                    <tr>
                                      <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">LIC No.</td>
                                      <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                                      <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md">{{($invoice['organization']['license_no']) ? $invoice['organization']['license_no'] : 'N/A'}}</td>
                                    </tr>
                                  @endif
                                  <tr>
                                    <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Address</td>
                                    <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                                    <td class="invoice-tbl--data text-wrap td-width-third m-0 p-0 fw-400 font-md"
                                    style="word-break:break-word">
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
                                  <!-- <tr><td style="height: 5px;">&nbsp;</td> -->
                                  </tr>
                                </table>
                              </td>
                            </tr>
                            <tr>
                              <td class="p-0 m-0" style="height: 15px;">&nbsp;</td>
                            </tr>
                          </table>
                        </td>
                      </tr>

                    </table>
                  </td>
                </tr>
              </table>
            </td>
            <td class="p-0 m-0 w-30" style="width: 25% !important;">
              &nbsp;
            </td>
            <td class="header-main-right p-0 m-0">
              <table class="w-100" cellspacing="0" cellpadding="0" >
                <tr>
                  <td class="p-0 m-0" style="height: 45px;"></td>
                </tr>
                <tr>
                  <td class="p-0 m-0 " >
                    <table class="w-100 header-left-top" cellspacing="0" cellpadding="0" >
                      <tr>
                        <td class="p-0 m-0  invoice-heading" >
                          INVOICE
                        </td>
                      <!-- <td  class="p-0 m-0"  >
              {{ $invoice['status'] }}
                              </td> -->
                        <td  class="p-0 m-0"  >
                          <div class="float-right">
                            <p class="invoice--label status--{{ $invoice['status'] }}  {{ $invoice['status'] == 'partially paid' ? 'bg-green' : '' }}">
                              {{ $invoice['status'] }}

                            </p>
                          </div>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
                <tr>
                  <td class="header-invoice-details  w-100 p-0 m-0 "  >
                    <table class="w-100 p-0 m-0 " cellspacing="0" cellpadding="0">
                      <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm">Invoice No.</td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm"> {{ $invoice['invoice_no'] }}</td>
                      </tr>
                      <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm">Invoice date</td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm">  {{ App\Helpers\formatDate($invoice['invoice_date'], $invoice['organization']) }} </td>
                      </tr>
                      <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Terms </td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm">{{ $invoice['invoice_term_name'] }}  </td>
                      </tr>
                      <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Order No. </td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm">{{ $invoice['order_no'] }}  </td>
                      </tr>
                      <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Sale Rep </td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm"> {{ $invoice['sales_person'] ? $invoice['sales_person']['name'] : ''}}</td>
                      </tr>
                      <tr>
                        <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm"> Due date</td>
                        <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                        <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm">  {{ App\Helpers\formatDate($invoice['due_date'], $invoice['organization']) }}  </td>
                      </tr>
                      <tr>
                        <td colspan="3" style="height: 10px;"></td>
                      </tr>
                      <tr>
                        <td colspan="3" style="height: 2px;background-color:#0D54BF;"></td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
              <!-- header invoice details -->

            </td>
          </tr>
          <!-- header invoice details -->

        </table>

      </td>
    </tr>
    <!-- Ending the header main left -->
  </table>
  <!-- Content section -->
  <table class="w-100  m-0" class="__billing-details--sec ">
    <tr>
      <!-- Bill to Table -->
      <td class="__bills-tbl-left">
        <table class="w-100 " cellpadding="0" cellspacing="0">
          <tr>
            <td class="width-30 p-0 m-0">&nbsp;</td>
            <td colspan="3" class="header-cell m-0 p-0 font-md fw-600 vertical--top">Bill to</td>
          </tr>
          <tr>
            <td class="width-30 p-0 m-0">&nbsp;</td>
            <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Company</td>
            <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
            <td class="cell m-0 p-0 vertical--top font-sm fw-400 " style="word-break: break-word;">
              {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}

            </td>
          </tr>
          <tr >
            <td class="width-30 p-0 m-0">&nbsp;</td>
            <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Name</td>
            <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
            <td class="m-0 p-0" >
              <table class="w-100 p-0 m-0" cellspacing="0" cellpadding="0">
                <tr>
                  <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="word-break: break-word;">
                    @if($billingAddress)
                      {{$billingAddress['attention'] ? $billingAddress['attention'] : $invoice['display_name']}}
                    @else
                      {{$invoice['display_name']}}
                    @endif
                  </td>
                </tr>
              </table>
            </td>

          </tr>
          <tr class="address-row">
            <td class="width-30 p-0 m-0">&nbsp;</td>
            <td class="label-cell   m-0 p-0 vertical--top font-sm fw-600" style="padding-bottom: 0;">Address</td>
            <td class="colon-cell m-0 vertical--top font-sm fw-600">:</td>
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
            <td class="width-30 p-0 m-0">&nbsp;</td>
            <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Cell</td>
            <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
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
        </table>
      </td>
      <!-- Ship to Table -->
      @if($pdfSettingsPreference['showShipTo'])
        <td class="__bills-tbl-center " >
          <table class="w-100 table" cellpadding="0" cellspacing="0">
            <tr>
              <td class="empty-td  p-0 m-0">&nbsp;</td>
              <td class="header-cell m-0 p-0 font-md fw-600 vertical--top">
                Ship to
              </td>
            </tr>
            <tr>
              <td class="empty-td  p-0 m-0">&nbsp;</td>
              <td class="label-cell vertical--top font-sm fw-600 p-0 m-0"> Company</td>
              <td class="colon-cell m-0 p-0 vertical--top font-sm fw-600" >:</td>
              <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="word-break: break-word;">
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
      @else
        <td class="__bills-tbl-center"></td>
      @endif
      @if($invoice['note'])
        <td class="__bills-tbl-right vertical--top" style=" padding-right:30px !important">

          <table class="w-100 border-collapse"  cellpadding="0" cellspacing="0" >
            <tr>
              <td style="height: 15px;"></td>
            </tr>
            <tr>
              <td class="m-0 p-0 width-40">&nbsp;</td>
              <td class="text-style fw-600 " >
                Dear Client,
              </td>
            </tr>
            <tr>
              <td class="m-0 p-0 width-40">&nbsp;</td>
              <td class="text-style fw-400 text-wrap" style="line-height:10px !important;word-break: break-words " >
                @php echo html_entity_decode(nl2br($invoice['note'])) @endphp
                <br>

              </td>
            </tr>
            <tr>
              <td class="m-0 p-0 width-40">&nbsp;</td>
              <td class="text-style fw-400 "> Thanks!</td>
            </tr>
          </table>
        </td>
      @else
        <td class="__bills-tbl-right"></td>
      @endif
      <td class="{{!($pdfSettingsPreference['showShipTo']) ? 'w-10' : 'w-0'}}"></td>
    </tr>
    <tr>
      <td style="height: 20px;"></td>
    </tr>
  </table>

</header>
<footer>
  <div class="inv-footer">
    <p class="footer-heading term-condition">* Terms & conditions applied</p>
    <p class="footer-heading page-no" style="visibility:hidden">Page <span>1</span>  of <span>1</span> </p>
  </div>
</footer>
<main>
  <!--Table section-->
  <table class="w-100 listing--table  {{ $invoice['discount_level'] == 'item' ? 'discount--tbl' : '' }}"
         cellpadding="0" cellspacing="0">
    <thead >
    <tr>
      <th style="width: 3.9%;background-color:#EEF5FF !important;border:none !important">&nbsp;</th>
      <th class="clr-white text-center font-sm fw-600" style="width: 5%;background-color:#093880 !important">#</th>
      <th class="clr-white text-left font-sm fw-600  item-shape" style="width: 37.2%;">{{$invoice['item_column_name']}}</th>
      <th class="clr-white text-left font-sm fw-600" style="width: 15%;">Quantity</th>
      @if($invoice['discount_level'] == 'item')
        <th class="clr-white text-right font-sm fw-600" style="width: 15%;">Discount</th>
      @endif
      <th class="clr-white text-right font-sm fw-600" style="width: 15%;">Rate</th>
      <th class="clr-white text-right font-sm fw-600" style="width: 15%;padding-right:20px !important">Amount</th>
      <th style="width: 3.9%;background-color:#fff !important;border:none !important">&nbsp;</th>
    </tr>
    </thead>
    <tbody>
    <?php $i = 1; ?>
    @foreach($invoice['invoice_details'] as $index => $item)
      <tr >
        <td class="p-0 m-0" style="background-color:#EEF5FF;border:none !important">&nbsp;</td>
        <td class="text-center font-sm fw-400 p-0 m-0">{{$i}}</td>
        <td class="text-left font-sm fw-400 p-0 m-0">
          {{ $item['item_name'] }}<br>
          @if($item['extra_description'] !== null)
            <span class="font-xs fw-400">{{ $item['extra_description'] }}</span>
          @endif
        </td>
        <td class="text-left font-sm fw-400 p-0 m-0">
          {{ $item['quantity'] }}<br>
          <span class="font-xs">{{ $item['item']['unit'] }}(s)</span>
        </td>
        @if($invoice['discount_level'] == 'item')
          <td class="text-right font-sm fw-400 p-0 m-0">
            @if($item['discount_type'] == 'amount')
              <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item['discount_item_level'], 2, '.', '') }}
            @else
              {{ $item['discount_item_level'] }}%
            @endif
          </td>
        @endif
        <td class="text-right font-sm fw-400 p-0 m-0">
          <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item['rate'], 2, '.', '') }}
        </td>
        <td class="text-right font-sm fw-400 p-0 m-0" style="padding-right:20px !important">
          @if($invoice['discount_level'] != 'item')
            <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item['quantity'] * $item['rate'], 2, '.', '') }}
          @else
            @php
              $total_amount = number_format($item['quantity'] * $item['rate'], 2, '.', '');
            @endphp
            @if($item['discount_type'])
              <span class="symbol">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount($item['discount_type'], $item['discount_item_level'], $total_amount) !!}
            @else
              <span class="symbol">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount($invoice['discount_type'], $item['discount_item_level'], $total_amount) !!}
            @endif
          @endif
        </td>
        <td style="background-color:#fff !important;border:none !important">&nbsp;</td>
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
    </tbody>
  </table>

  <table class="w-100" cellpadding="0" cellspacing="0" style="padding: 0 30px 0 0 !important;">
    <tr>
      <td class="vertical--top items--total-td">
        <table class="w-100 " cellpadding="0" cellspacing="0" >
          <tr>
            <td style="height: 10px;"></td>
          </tr>
          <tr>
            <td class="d-block p-0 m-0" style="padding-left:58px !important;">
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
                              <td class="font-sm fw-600  p-0 m-0 {{$invoice['discount_level'] == 'item' ? 'width-130' : 'width-140'}}"  >Total Quantity: </td>
                              <td class="font-sm fw-400  p-0 m-0 text-wrap" style="padding-right:10px !important">{{$totalQuantity}}</td>
                            </tr>
                        </table>
                    </td>

          </tr>

        </table>
      </td>
      <td colspan="1" ></td>
      <td class="vertical--top items--subtotal-td p-0 m-0">
        <table class="w-100 " cellpadding="0" cellspacing="0">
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
                        <td class="invoice--summary-label text-right fw-600 p-0  m-0">Subtotal</td>
                        <td class="invoice--summary-separator fw-600  p-0 m-0">: </td>
                        <td class="invoice--summary-value  fw-400 text-wrap pr-20  m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($subTotal, 2, '.', '') }}</td>
                      </tr>
                    </table>
                  </td>

                </tr>
                <tr>
                  <td class="w-100 p-0 m-0">
                    @foreach( $taxSummary as $taxValue )
                      <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                          <td class="invoice--summary-label text-right fw-600 p-0  m-0">{{ $taxValue['name']}} ({{ $taxValue['rate']}}%)</td>
                          <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                          <td class="invoice--summary-value fw-400 pr-20 text-wrap  m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($taxValue['total'], 2, '.', '')}}</td>
                        </tr>
                      </table>
                    @endforeach
                    @if($invoice['discount_level'] != 'item')
                      @if($invoice['discount'] > 0)
                        <table class="w-100" cellpadding="0" cellspacing="0">
                          <tr>
                            <td class="invoice--summary-label text-right fw-600 p-0  m-0">Discount</td>
                            <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                            <td class="invoice--summary-value fw-400 pr-20 text-wrap  m-0">-{{ number_format($invoice['discount'], 2, '.', '') }}</td>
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
                          <td class="invoice--summary-label text-right fw-600 p-0  m-0">{{$discountLabel}}</td>
                          <td class="invoice--summary-separator font-sm fw-600 p-0 m-0">: </td>
                          <td class="invoice--summary-value danger--value fw-400 pr-20 text-wrap  m-0">{!! htmlentities("(-) ") !!}{{ number_format($discountAmount, 2, '.', '') }}</td>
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
                            <td class="invoice--summary-label text-right fw-600 p-0  m-0">Adjustments</td>
                            <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                            <td class="invoice--summary-value fw-400 pr-20 text-wrap  m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice['adjustment'], 2, '.', '') }}</td>
                          </tr>
                        @else
                          <tr>
                            <td style="text-align: right;" class="invoice--summary-label text-right fw-600 p-0  m-0">Adjustments</td>
                            <td class="invoice--summary-separator  fw-600 p-0 m-0">: </td>
                            <td class="invoice--summary-value fw-400 pr-20 text-wrap  m-0">{!! htmlentities("(-) ") !!} {!! htmlentities( substr($Adjustment_Amount, 1)) !!}</td>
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
                          <td class="invoice--summary-value fw-400 pr-20 text-wrap m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'shipping_charge' ], 2, '.', '') }}</td>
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
                  <td style="height: 7px;"></td>
                </tr>
                <tr>
                  <td class="w-100 p-0 m-0">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                      <tr>
                        <td class="invoice--summary-label text-right fw-600 p-0  m-0">Total</td>
                        <td class="invoice--summary-separator fw-600  p-0 m-0">: </td>
                        <td class="invoice--summary-value fw-400 pr-20 text-wrap  m-0"><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'total' ], 2, '.', '') }}</td>
                      </tr>
                    </table>
                  </td>

                </tr>

                @if($invoice[ 'payment_made' ] > 0)
                  <tr>
                    <td class="w-100 p-0 m-0">
                      <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                          <td class="invoice--summary-label text-right fw-600 p-0  m-0"> Payment made</td>
                          <td class="invoice--summary-separator fw-600 p-0 m-0">: </td>
                          <td class="invoice--summary-value fw-400 pr-20 text-wrap  m-0">(-) {{ number_format($invoice[ 'payment_made' ], 2, '.', '') }}</td>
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
                          <td class="invoice--summary-value fw-400 pr-20 text-wrap m-0">(-) {{ number_format($invoice[ 'payment_via_credits' ], 2, '.', '') }}</td>
                        </tr>
                      </table>
                    </td>
                @endif
                <tr>
                  <td style="height:5px"></td>
                </tr>
                <tr>

                  <td class="w-100 p-0 m-0 vertical--middle ">
                    <table class="w-100  balance-due--tbl" cellpadding="0" cellspacing="0" >
                      <tr>
                        <td class="invoice--summary-label font-md text-right fw-600 p-0  m-0"  style="padding:0 5px 0 0 !important;width:61%;line-height: 12px !important; " >Balance Due</td>
                        <td class="invoice--summary-separator font-md fw-600 p-0  m-0" style="line-height:12px !important">:</td>
                        <td class="invoice--summary-value font-md fw-400 text-wrap p-0  m-0" style="line-height:12px !important" ><span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'payment_due' ], 2, '.', '') }}</td>
                      </tr>
                    </table>
                  </td>
                </tr>
                <!-- <tr>
                  <td style="height: 75px;"></td>
                </tr> -->
              </table>

            </td>


        </table>
      </td>
    </tr>
    </tr>

  </table>

  <table class="w-100 table" cellspacing="0" cellpadding="0" style="background-color:#EEF5FF !important">
    <tr>
      <td class=" p-0 m-0" style="background-color:#EEF5FF !important;width:321px !important;transform:translateY(1px)" >

    </td>
      <!-- <td colspan="1"></td> -->
      @if($invoice['terms_and_condition'])
        <td class="p-0 m-0"  style="background-color:#fff !important;">
          <table  class="terms--tbl w-100" cellspacing="0" cellpadding="0">
            <tr>
              <td class="p-0 m-0" style="width:20px">&nbsp;</td>
              <td class="font-sm fw-600 w-40 p-0 m-0" >Terms & conditions</td>
              <td class=" p-0 m-0" style="width:65px">&nbsp;</td>
            </tr>

            <tr>
              <td  class="p-0 m-0" style="width:20px">&nbsp;</td>
              <td class="terms--listing text-wrap w-40 p-0 m-0" >
                @php echo html_entity_decode(nl2br($invoice['terms_and_condition'])) @endphp

              </td>
              <td class=" p-0 m-0" style="width:65px">&nbsp;</td>
            </tr>
          </table>
        </td>
        @else
        <td style="background-color:#fff !important"></td>
      @endif
    </tr>
  </table>
</main>
<script type="text/php">
        if ( isset($pdf) ) {
            $h = $pdf->get_height();
            $font_bold = $fontMetrics->getFont("IBM Plex Sans", "400");
            $size = 8;
            $text_height = $fontMetrics->getFontHeight($font_bold, $size);
            $y = $h - $text_height -9;
            $pdf->page_text(500, $y, "Page {PAGE_NUM} of {PAGE_COUNT}", $font_bold, $size, [0, 0, 0]);
        }
    </script>
</body>

</html>
