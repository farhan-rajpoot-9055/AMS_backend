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
$bucketUrl = ($invoice['organization']['created_by_platform'] == config('app.platformtype_name')) ?
config('constants.AWS_S3_BUCKET_URL') : config('constants.AWS_S3_URL_IMS');
@endphp
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lora:ital,wght@0,400..700;1,400..700&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap"
    rel="stylesheet">
  <link
    href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap"
    rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lora:ital,wght@0,400..700;1,400..700&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Roboto+Condensed:ital,wght@0,100..900;1,100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap"
    rel="stylesheet">
  <title>PDF Document</title>
  <style>
    @page {
      margin: 60px 0;
      padding: 0;
    }

    @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&display=swap');

    .w-100 {
      width: 100%;
    }

    body {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "IBM Plex Sans", sans-serif;
      color: #000000;
    }

    .symbol {
      font-family: 'DejaVu Sans', sans-serif;
    }

    h1,
    h2,
    h3,
    p {
      margin: 0;
      padding: 0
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

    .clr--whie {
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

    table {
      border-collapse: collapse;
    }

    .danger--value {
      color: red;
    }

    .w-50 {
      width: 50%;
    }

    .w-48 {
      width: 48%;
    }

    .w-47 {
      width: 45% !important;
    }
    .w-30 {
      width: 30% !important;
    }

    .w-20 {
      width: 20%;
    }

    .w-96 {
      width: 90%;
    }

    
    .td-h-15px {
      height: 15px
    }

    .w-30px {
      width: 30px !important;
    }

    .pdf-container {
      width: 100%;
      padding: 10px;
      max-width: 800px;
      margin: 0 auto !important;
      page-break-inside: auto;  /* Break remaining text to the next page */
    }

    .bill--tbl .header-cell {
      color: #0D54BF;
    }

    .w-100 {
      width: 100%;
    }

    .tbl-spacing-left {
      width: 40px;
    }

    .tbl-spacing-right {
      width:40px;
    }

    .float-right {
      float: right;
    }

    .float-left {
      float: left;
    }

    /*=============================
            Company Logo styles
        ================================*/
    /* .company-logo-tbl .company-logo {
        width: 60px;
        height: 60px;
      }

      .company-logo-tbl .company-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
      } */

    .company-title {
      font-family: "Open Sans", sans-serif;
      font-size: 18px;
      line-height: 11px;
      padding-left: 6px
    }

    /*=============================
                Company Info styles
        ================================*/
    .company--info--bg {
      background-color: #CFE2FF;
      border-bottom-left-radius: 82px;
      padding: 10px 30px 50px 40px;
      /* margin-right: -100px; */
      transform: translate(-185px, -20px);
      z-index: -1;
      position: relative;
    }

    .company--info-left--bg {
      background-color: #EEF5FF;
      border-bottom-right-radius: 82px;
      padding: 10px 250px 45px 30px;
      transform: translateY(-20px);
      width: 100%;
    }

    .info--label {
      font-size: 12px;
      line-height: 16px;
      font-weight: 600;
      color: #000000;
      width: 60px;
    }

    .info--value {
      font-size: 12px;
      line-height: 16px;
      font-weight: 400;
    }

    .info--space {
      height: 8px;
    }

    .company--info-space {
      width: 10px;
    }

    .top-header--space {
      height: 30px;
    }

    .company--info-left {
      width: 170px
    }

    .company--info-right {
      width: 320px;
      padding-left: 10px;
    }

    /*=============================
            Invoice table styles
        ================================*/
    .invoice--title {
      font-size: 20px;
      line-height: 27px;
      font-weight: bold;
      font-family: "Roboto Condensed", sans-serif;
    }

    .invoice--title-spacing {
      height: 10px;
    }

    .invoice--info-label {
      font-size: 10px;
      font-weight: 600;
      line-height: 9px;
      width: 60px;
      width: 27%;
      margin: 0;
      padding: 0;
      /* background-color:red; */
    }

    .invoice--info-colon {
      width: 4%;
      text-align: center;
      /* background-color:pink; */
    }

    .invoice--badge {
      position: relative;

      /* background-color:green; */
    }

    .invoice--info-value,
    .invoice--info-colon {
      font-size: 10px;
      line-height: 9px;
      font-weight: 400;
    }

    .invoice-spacing {
      /* height: 3px; */
    }

    .invoice--label {
      padding: 3px 9px;
      font-size: 10px;
      line-height: 12px;
      font-weight: bold;
      border-radius: 5px;
      text-transform: capitalize;
      color: #000;
      text-align: center;
      outline: none;
    }

    /* Conditional classes */
    .status--confirmed {
      background-color: #d4e7fa;
      color: #303940;
      /* border-color: #d4e7fa */
    }

    .status--draft {
      background-color: #e1e4e5;
      /* border-color:#525d66; */
      color: #525d66;
    }

    .status--overdue {
      background-color: #fce5e1;
      /* border-color:#802e20; */
      color: #802e20;
    }

    .status--partially-paid {
      background-color: #f8e7c9;
      /* border-color: #f8e7c9; */
      color: #916818;
    }

    .status--paid {
      background-color: #e4f0e6;
      /* border-color:#e4f0e6 */
      color: #1f5927;
    }

    .status--sent {
      background-color: #d4e7fa;
      color: #0071C6;
    }

    /*=============================
                Bills table styles
        ================================*/
    .bills-tbl .header-cell {
      font-size: 12px;
      line-height: 17px;
      font-weight: 600;
      color: #0D54BF;
    }

    .label-cell {
      font-size: 10px;
      line-height: 14px;
      font-weight: 600;
      width: 38px;
    }

    .cell,
    .colon-cell {
      font-size: 10px;
      line-height: 14px;
      font-weight: 400;
    }

    .colon-cell {
      width: 20px;
    }

    .bills-tbl-right {
      font-size: 10px;
      line-height: 14px;
      font-weight: 400;
    }

    .client--td {
      font-weight: 600;
    }

    .word-break {
      word-break: break-word;
      word-wrap: break-word;
      white-space: normal;
    }

    .client-desc {
      max-width: 330px;
      font-size: 10px;
      line-height: 14px;
      color: #161616;

    }

    .bills-left--spaces {
      height: 3px;
    }

    /* =============================
                Items table styles
        ================================*/
    .table-wrapper {
      border-top-left-radius: 10px; 
       border-top-right-radius: 10px; 
       overflow: hidden; 
    }

    .table-wrapper table tbody tr:nth-of-type(even) td .product-tbl {
      padding-bottom: 5px;
    }

    .table-wrapper table tbody tr:nth-of-type(odd) td .product-tbl {
      background-color: #fff;
    }

    .table-wrapper table tbody tr:nth-of-type(even) td .product-tbl {
      background-color: #F2F2F2;
    }

    .table-wrapper table th {
      font-size: 10px;
      line-height: 14px;
      vertical-align: middle;
      padding: 8px 0;
      background-color: #0D54BF;
      font-weight: 600;
      color: #fff;
    }

    .table-wrapper table td p,
    .table-wrapper table th p {
      line-height: 12px;
      margin: 0;
      padding: 0;
    }

    .table-wrapper table td span {
      font-size: 8px;
      margin: 0;
      padding: 4px 0;
      font-weight: 400
    }

    .table-wrapper table td {
      font-size: 10px;
      line-height: 14px;
      font-weight: 400;
    }

    .table-wrapper table thead th:nth-child(2),
    .tbl-inner--space {
      width: 8%
    }

    .table-wrapper table thead th:nth-child(2) {
      padding-left: 10px;
    }

    .item--qty-unit {
      line-height: 9px;
      font-size: 8px !important;
    }

    .product-tbl td {
      padding: 8px 0;

    }

    .item--name span {
      display: block;
    }

    .item--name p {
      padding: 0 5px 5px 0 !important;
      margin: 0;
      line-height: 10px;
    }
 
    .items--tbl .th-item--count,
    .items--tbl .item--count {
      width: 5%;
    }

    .items--tbl .th-item--count {
      padding-left: 15px;
    }

    .items--tbl .th-item--name,
    .items--tbl .item--name {
      width: 55% !important;
    }

    .items--tbl .th-item--rate,
    .items--tbl .item--rate,
    .items--tbl .th-item--qty,
    .items--tbl .item--qty {
      width: 10%;
    }

    .items--tbl .th-item--amount,
    .items--tbl .item--amount {
      width: 15%;
      word-break: break-word;
    } 

    /* Discount */
    .discount--tbl .th-item--count,
    .discount--tbl .item--count {
      width: 5%;
    }

    .discount--tbl .th-item--count {
      padding-left: 15px;
    }

    .discount--tbl .th-item--name,
    .discount--tbl .item--name {
      width: 50% !important;
    }

    .discount--tbl .th-item--amount,
    .discount--tbl .item--amount,
    .discount--tbl .th-item--rate,
    .discount--tbl .item--rate,
    .discount--tbl .th-item--discount,
    .discount--tbl .item--discount,
    .discount--tbl .th-item--qty,
    .discount--tbl .item--qty {
      width: 10%;
    }

    .discount--tbl .th-item--amount,
    .discount--tbl .item--amount {
      word-break: break-word;
    }

    /* =============================
            Total Item table styles
        ================================*/
    .total-items-value,
    .total-items-colon,
    .total-items-label {
      font-size: 10px;
      line-height: 20px;
    }

    .total-items-label {
      width: 65px;
      font-weight: 600;
    }

    .total-items-colon {
      width: 15px;
      font-weight: 600;
    }

    .invoice--summary-separator,
    .invoice--summary-label {
      font-size: 10px;
      line-height: 20px;
      font-weight: 600;
      font-family: "IBM Plex Sans", sans-serif;
      margin-right: 10px;
    }

    .invoice--summary-label {
      width: 50%;
    }

    .invoice--summary-separator {
      text-align: center;
      width: 10%;
    }

    .invoice--summary-value {
      text-align: right;
      font-size: 10px;
      line-height: 20px;
      font-weight: 400;
      font-family: "IBM Plex Sans", sans-serif;
      width: 45%;
      padding-right: 10px;
    }

    .items--subtotal-td {
      width: 40%;
      /* width:250px */
    }

    .balance--outer {
      height: 39px;
      background-color: #0061DD;
      color: #fff;
      border-bottom-left-radius: 10px;
      border-bottom-right-radius: 10px;
      overflow: hidden
    }

    .balance--outer table {
      height: 39px;
    }

    .balance-due--tbl td {
      font-size: 12px;
      line-height: 14px;
      vertical-align: middle;
    }

    /* =============================
        Terms table styles
        ================================*/
    .terms--heading {
      font-size: 10px;
      line-height: 20px;
      font-weight: 600;
    }

    .terms--listing {
      font-size: 10px;
      line-height: 14px;
      font-weight: 400;
      margin: 0;
      padding: 0;
    }

    .footer {
      position: fixed;
      bottom: -0.5cm;
      left: 0cm;
      right: 0cm;
      height: 2cm;
    }

    .invoice--label.bg-green {
      color: #916818;
      background-color: #f8e7c9;
      border-color: #916818;
    }

    /* =============================
            Footer table styles
      ================================*/
    footer {
      position: fixed;
      bottom: -50px;
      left: 0px;
      right: 0px;
      width: 100%;
      height: 250px;
    }

    .footer-left--bg p,
    .footer-right--bg p {
      font-size: 10px;
      line-height: 14px;
      font-weight: 400;
    }

    .footer-left--bg {
      background-color: #cfe2ff;
      padding: 10px 20px 10px 20px;
      transform: translate(0px, 150px);
      transform: translate(0px, 50px);
    }

    .footer-right--bg {
      border-top-left-radius: 62px;
      transform: translate(10px, 40px);
      background-color: #eef5ff;
      position: absolute;
      right: 0px;
      bottom: 25px;
      width: 460px;
    }

    .footer-right--bg p {
      padding: 30px 60px 15px 0;
    }

    .footer--terms-main {
      width: 45%;
      position: relative;
    }

    .page--counts-main {
      width: 55%;
      position: relative;
    }
    .item-count-padding{
      padding-top:8px !important;
    }
  </style>
</head>

<body>
  <header>
    <table class="w-100 m-0 p-0" cellpadding="0" cellspacing="0">
      <tr style="background-color: #EEF5FF;">
        <td style="
              width: 30%;
              background: #EEF5FF;
              vertical-align: middle;
              transform: translate(0, -65px);
              padding-top: 40px;
              padding-left: 40px;
              padding-bottom: 20px;
        ">
          <table class="w-100 company-logo-tbl" cellspacing="0" cellpadding="0">
            <tbody>
              <tr>
                <td class="company-logo company-logo--default"> @if(!empty($invoice['organization']['logo']))
                  <img class="p-0 m-0" style="width:100px;"
                    src="{{ config('constants.AWS_S3_URL_IMS') . $invoice['organization']['logo'] }}"
                    alt="Company Logo"> @else
                  <img style="width:110px;max-width:110px;" class="p-0 m-0"
                    src="{{ config('constants.AWS_S3_URL_IMS') . $defaultLogoPDF  }}" alt="Company Logo"> @endif
                </td>
                <td>
                  <!-- <h2 class="company-title vertical--middle"> @if(isset($invoice['organization']['name']) && !empty($invoice['organization']['name'])) {{$invoice['organization']['name']}} @endif </h2> -->
                </td>
              </tr>
            </tbody>
          </table>
        </td>
        <td style="
            width: 30%;
            background: #CFE2FF;
            vertical-align: top;
            padding-left: 30px;
            padding-top: 14px;
            padding-right: 20px;
            transform: translate(0px, -65px);

        ">
          <div>
            <table class="w-100" cellspacing="0" cellpadding="0">
              <tbody> @if(isset($invoice['organization']['legal_address']) && $invoice['organization']['legal_address']
                !=null) <tr>
                  <td class="info--label vertical--top">Office:</td>
                  <td class="info--value vertical--top">{{$invoice['organization']['legal_address']}}</td>
                </tr> @endif <tr>
                  <td class="info--label w-30px vertical--top" style="padding:0;margin:0">Cell:</td>
                  <td class="info--value vertical--top">{{$invoice['organization']['phone']}}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </td>
        <td style="
            background: #CFE2FF;
            width: 40%;
            vertical-align: top;
            padding-bottom:10px;
            padding-top: 14px;
            padding-right: 20px;
              transform: translate(0px, -65px);
        ">
          <table class="w-100" cellspacing="0" cellpadding="0">
            <tbody> @if($pdfSettingsPreference['license'] && $invoice['organization']['license_no']) <tr>
                <td class="info--label vertical--top">LIC No.:</td>
                <td class="info--value">{{($invoice['organization']['license_no']) ?
                  $invoice['organization']['license_no'] : 'N/A'}}</td>
              </tr> @endif <tr>
                <td class="info--label vertical--top">Address:</td>
                <td class="info--value vertical--top "> @if(isset($invoice['organization']['company_street']) &&
                  !empty($invoice['organization']['company_street'])) {!!
                  wordwrap($invoice['organization']['company_street'], 30, ' <br>', true) !!} <br> @endif
                  @if(isset($invoice['organization']['company_city']) &&
                  !empty($invoice['organization']['company_city'])) {!!
                  wordwrap($invoice['organization']['company_city'], 50, ' <br>', true)
                  !!}{{(($invoice['organization']['company_province'] ||
                  $invoice['organization']['company_postal_code']) ? ', ':'')}} @endif
                  @if((isset($invoice['organization']['company_province']) ||
                  isset($invoice['organization']['company_postal_code'])) &&
                  (!empty($invoice['organization']['company_province']) ||
                  !empty($invoice['organization']['company_postal_code']))) @php /*{!!
                  getStateName($invoice['organization']['company_province'],'short') !!}
                  {{$invoice['organization']['company_postal_code']}}{{(($invoice['organization']['company_province'] ||
                  $invoice['organization']['company_postal_code']) ? ', ':'')}} */ @endphp {!!
                  $invoice['organization']['company_province'] !!} {{$invoice['organization']['company_postal_code']}}
                  @if($pdfSettingsPreference['country']) {{(($invoice['organization']['company_province'] ||
                  $invoice['organization']['company_postal_code'])
                  ? ', ':'')}} @endif @endif @if($pdfSettingsPreference['country'])
                  @if(isset($invoice['organization']['country']) &&
                  !empty($invoice['organization']['country']['country_name']))
                  {{$invoice['organization']['country']['country_name']}}
                  <br> @else {{"United States"}}
                  <br> @endif @endif
                </td>
              </tr>
            </tbody>
          </table>
        </td>
      </tr>
      <!-- first row complete -->
      <tr>
        <td colspan="2" class="vertical--top" style="
              width: 30%;">
          <div style="
              background: #EEF5FF;
              -webkit-border-bottom-right-radius: 40px;
              -moz-border-radius-bottomright: 40px;
              border-bottom-right-radius: 40px;
              transform: translate(-80px, -65px);
              height: 40px;
          "></div>
          <h2 class="company-title vertical--top" style="transform:translate(35px,-45px);padding-top:25px">
            @if(isset($invoice['organization']['name']) && !empty($invoice['organization']['name']))
            {{$invoice['organization']['name']}} @endif </h2>
        </td>
        <td style="
            width: 30%;
            transform: translate(0, -64px);
            padding-right: 30px;
        ">
          <div style="width:70%;margin-left:auto;">
            <table class="w-100" cellpadding="0" cellspacing="0">
              <tr>
                <td class="invoice--info-label-">
                  <h2 class="invoice--title"> INVOICE</h2>
                </td>
                <td class="invoice--info-colon text-center"></td>
                <td class="invoice--info-value invoice--badge">
                  <div>
                    <p
                      class=" invoice--label status--{{ $invoice['status'] }} {{ $invoice['status'] == 'partially paid' ? 'bg-green' : '' }}">
                      {{ $invoice['status'] }}</p>
                  </div>
                </td>
              </tr>
            </table>
            <table class="w-100" cellpadding="0" cellspacing="0">
              <tr>
                <td class="invoice--info-label">Invoice No</td>
                <td class="invoice--info-colon text-center">:</td>
                <td class="invoice--info-value text-right">{{ $invoice[ 'invoice_no' ]}}</td>
              </tr>
              <tr>
                <td class="invoice--info-label">Invoice Date</td>
                <td class="invoice--info-colon text-center">:</td>
                <td class="invoice--info-value text-right">{{ App\Helpers\formatDate($invoice['invoice_date'],
                  $invoice['organization']) }}</td>
              </tr>
              <tr>
                <td class="invoice--info-label">Terms</td>
                <td class="invoice--info-colon text-center">:</td>
                <td class="invoice--info-value text-right">{{ $invoice['invoice_term_name'] }}</td>
              </tr>
              <tr>
                <td class="invoice--info-label">Order no.</td>
                <td class="invoice--info-colon text-center">:</td>
                <td class="invoice--info-value text-right">{{ $invoice['order_no'] }}</td>
              </tr>
              <tr>
                <td class="invoice--info-label">Sale Rep</td>
                <td class="invoice--info-colon text-center">:</td>
                <td class="invoice--info-value text-right">{{ $invoice['sales_person'] ?
                  $invoice['sales_person']['name'] : ''}}</td>
              </tr>
              <tr>
                <td class="invoice--info-label">Due date</td>
                <td class="invoice--info-colon text-center">:</td>
                <td class="invoice--info-value text-right">{{ App\Helpers\formatDate($invoice['due_date'],
                  $invoice['organization']) }}</td>
              </tr>
            </table>
          </div>
        </td>
      </tr>
    </table>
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
                <td>
                  <p class="text-right" style="visibility:hidden;">
                    Page <span>1</span> of <span>1</span>
                  </p>
                </td>
              </tr>
            </table>
          </div>
        </td>
      </tr>
    </table>
  </footer>
  <!-- {{ $invoice['discount_level'] == 'item' ? 'discount--tbl' : 'items--tbl' }} -->
  <table class="w-100 customer-tbl" cellpadding="0" cellspacing="0"  style="transform:translateY(-28px);table-layout:fixed;">
        <tr>
          <td class="tbl-spacing-left"></td>
          <td class="__bills-tbl-left vertical--top {{ $invoice['note'] ? 'w-30' : 'w-47' }}">
            <table class="w-100 bills-tbl" cellpadding="0" cellspacing="0">
              <tr>
                <td class="header-cell">Bill to</td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Company</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top  vertical--top ">
                  {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}
                </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Name </td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell  vertical--top"> @if($billingAddress) {{$billingAddress['attention'] ? $billingAddress['attention'] : $invoice['display_name']}} @else {{$invoice['display_name']}} @endif </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Address</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell"> @if($billingAddress && $billingAddress['street']) @php echo nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)) @endphp @elseif($shippingAddress && $shippingAddress['street']) @php echo nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)) @endphp @else @if($pdfSettingsPreference['country']) United States @endif @endif </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Cell</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell"> @if(isset($billingAddress['phone']) && !empty($billingAddress['phone'])) {{ $billingAddress['phone'] }} @elseif(isset($shippingAddress['phone']) && !empty($shippingAddress['phone'])) {{ $shippingAddress['phone'] }} @elseif(isset($invoice['customer'][ 'work_phone' ]) && !empty($invoice['customer'][ 'work_phone' ])) {{ $invoice['customer'][ 'work_phone' ] }} @elseif(isset($invoice['customer'][ 'work_phone_secondary' ]) && !empty($invoice['customer'][ 'work_phone_secondary' ])) {{ $invoice['customer'][ 'work_phone_secondary' ] }} @elseif(isset($invoice['customer'][ 'mobile' ]) && !empty($invoice['customer'][ 'mobile' ])) {{ $invoice['customer'][ 'mobile' ] }} @elseif(isset($invoice['customer'][ 'mobile_secondary' ]) && !empty($invoice['customer'][ 'mobile_secondary' ])) {{ $invoice['customer'][ 'mobile_secondary' ] }} @else &nbsp; @endif </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="td-h-15px"></td>
              </tr>
            </table>
          </td>
          
          
          <td class="__bills-tbl-left vertical--top {{ $invoice['note'] ? 'w-30' : 'w-47' }}"> @if($pdfSettingsPreference['showShipTo']) <table class="w-100 bills-tbl" cellpadding="0" cellspacing="0">
              <tr>
                <td class="header-cell">Ship to</td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Company</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top">
                  {{ $invoice['customer']['company_name'] ? $invoice['customer']['company_name'] : $invoice['display_name']}}
                </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Name </td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> @if($shippingAddress) {{$shippingAddress['attention'] ? $shippingAddress['attention'] : $invoice['display_name']}} @else {{$invoice['display_name']}} @endif </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Address</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> @if($shippingAddress && $shippingAddress['street']) @php echo nl2br(GetAddress($shippingAddress,false,$pdfSettingsPreference)) @endphp @elseif($billingAddress && $billingAddress['street']) @php echo nl2br(GetAddress($billingAddress,false,$pdfSettingsPreference)) @endphp @else @if($pdfSettingsPreference['country']) United States @endif @endif </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Cell</td>
                <td class="colon-cell text-center vertical--top">:</td>
              <td class="cell vertical--top"> @if (isset($shippingAddress['phone']) && !empty($shippingAddress['phone'])) {{ $shippingAddress['phone'] }} @elseif(isset($billingAddress['phone']) && !empty($billingAddress['phone'])) {{ $billingAddress['phone'] }} @elseif(isset($invoice['customer'][ 'work_phone' ]) && !empty($invoice['customer'][ 'work_phone' ])) {{ $invoice['customer'][ 'work_phone' ] }} @elseif(isset($invoice['customer'][ 'work_phone_secondary' ]) && !empty($invoice['customer'][ 'work_phone_secondary' ])) {{ $invoice['customer'][ 'work_phone_secondary' ] }} @elseif(isset($invoice['customer'][ 'mobile' ]) && !empty($invoice['customer'][ 'mobile' ])) {{ $invoice['customer'][ 'mobile' ] }} @elseif(isset($invoice['customer'][ 'mobile_secondary' ]) && !empty($invoice['customer'][ 'mobile_secondary' ])) {{ $invoice['customer'][ 'mobile_secondary' ] }} @else &nbsp; @endif </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              {{-- <tr>
																										<td class="label-cell">LIC No.</td>
																										<td class="colon-cell text-center">:</td>
																										<td class="cell">
                                LD G STF 72-012742
                            </td>
																									</tr>--}}
              <tr>
                <td class="td-h-15px"></td>
              </tr>
            </table> @endif </td>
          <!-- End  --> @if($invoice['note']) 
           <td class="__bills-tbl-main w-30 vertical--top">
            <table class="w-100 bills-tbl-right" cellpadding="0" cellspacing="0">
              <tr>
                <td class="client--td">Dear Client,</td>
              </tr>
              <tr>
                <td class="client--td-spacing"></td>
              </tr>
              <tr>
                <td>
                  <p class="client-desc word-break"> 
                    @php echo html_entity_decode(nl2br($invoice['note'])) @endphp </p>
                </td>
              </tr>
              <tr>
                <td class="client--td-spacing"></td>
              </tr>
              <tr>
                <td> Thanks! </td>
              </tr>
            </table>
          </td> @endif <td class="tbl-spacing-right"></td>
        </tr>
        <tr>
          <td class="td-"></td>
        </tr>
      </table>
  <div class="table-wrapper" style="width:90%;margin:0 auto;transform:translateY(-26px);">
    <table class="{{ $invoice['discount_level'] == 'item' ? 'discount--tbl' : 'items--tbl' }}  w-100"  cellpadding="0"
      cellspacing="0" style="border-top-left-radius: 10px;border-top-right-radius: 10px;">
      
      <thead>
        <tr>
          <th class="clr--whie text-center th-item--count" style="border-top-left-radius: 10px;overflow:hidden;">
            <p class="text-left">#</p>
          </th>
          <th class="clr--whie th-item--name p-0 m-0">
            <p class="text-left p-0 m-0">{{$invoice['item_column_name']}}</p>
          </th>
          <th class="clr--whie th-item--qty">
            <p class="text-left">Quantity</p>
          </th> @if($invoice[ 'discount_level' ] == 'item') <th class="clr--whie th-item--discount">
            <p class="text-right">Discount</p>
          </th> @endif <th class="clr--whie th-item--rate">
            <p class="text-right">Rate</p>
          </th>
          <th class="clr--whie th-item--amount" style="padding-right:10px;border-top-right-radius: 10px;overflow:hidden">
            <p class="text-right p-0 m-0">Amount</p>
          </th>
        </tr>
      </thead>
      <tbody>
        <?php $i=1; ?> @foreach( $invoice['invoice_details'] as $index => $item ) <tr> @if($invoice[ 'discount_level' ]
          == 'item')
          <td colspan="6" class=" p-0 m-0"> @else
          <td colspan="5" class=" p-0 m-0"> @endif <table cellpadding="0" cellspacing="0" class="w-100 product-tbl ">
              <tr>
                <!-- <td class="tbl-inner--space"></td> -->
                <td
                  class="item--count text-center p-0 m-0 {{ $item['extra_description'] !== null ? 'vertical--top item-count-padding' : 'vertical--middle' }}">
                  <p class="text-center  p-0 m-0"
                    style="{{ $item['extra_description'] !== null ? 'padding-top:4px !important' : '' }}"> {{$i}}
                  <p>
                </td>
                <td class="item--name vertical--middle p-0 m-0">
                  {{ $item['item_name'] }} <br>
                  <p class="p-0 m-0" stlye="font-size:8px;line-height:11px;padding:4px 0 10px 0;">
                    @if($item['extra_description'] !== null)
                    {{ $item['extra_description'] }} @endif
                  </p>
                </td>
                <td class="item--qty text-left">
                  {{ $item['quantity'] }}
                  <p class="m-0 p-0 item--qty-unit">{{ $item['item']['unit'] }}(s)</p>
                </td>
                 @if($invoice[ 'discount_level' ] == 'item') <td class="item--discount text-right vertical--top">
                  @if($item['discount_type']== 'amount') <span class="symbol">{!!htmlentities($symbol)!!}</span>{{
                  number_format($item[ 'discount_item_level' ], 2, '.', '') }} @else {{ $item[ 'discount_item_level' ]
                  }}{{ '%' }} @endif </td> @endif <td class="item--rate vertical--top text-right"> <span
                    class="symbol" style="font-size:11px;margin-right:2px;">{!!htmlentities($symbol)!!}</span>{{ number_format($item[ 'rate' ], 2, '.', '') }}
                </td>
                <td class="item--amount text-right vertical--top" style="padding-right:10px"> @if(
                  $invoice['discount_level'] != 'item' ) {{--@if(isset($item['amount'])) {{ $item['amount'] }}
                  @endif--}} <span class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($item['quantity'] *
                  $item['rate'], 2, '.', '') }} @else @php $total_amount = number_format($item['quantity'] *
                  $item['rate'], 2, '.', ''); @endphp @if($item['discount_type']) <span
                    class="symbol"  style="font-size:11px;margin-right:2px;">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount(
                  $item['discount_type'],$item['discount_item_level'],$total_amount) !!} @else <span
                    class="symbol"  style="font-size:11px;margin-right:2px;">{!!htmlentities($symbol)!!}</span>{!! getItemTotalAmount(
                  $invoice['discount_type'],$item['discount_item_level'],$total_amount) !!} @endif @endif </td>
                <!-- <td class="tbl-inner--space"></td> -->
              </tr>
            </table>
          </td>
        </tr> @php $totalIndex = count($invoice['invoice_details']); $totalQuantity = $item['quantity'] +
        $totalQuantity; $amount = 0; if($item['discount_type']){ if($item['discount_type'] === 'percent'){
        $totalDiscount = ((($item['quantity'] * $item['rate']) * $item['discount_item_level']) / 100); $amount =
        ($item['quantity'] * $item['rate']) - $totalDiscount; }else{ $amount = ($item['quantity'] * $item['rate']) -
        $item['discount_item_level']; } }else if ($invoice['discount_type'] === 'percent') { $totalDiscount =
        ((($item['quantity'] * $item['rate']) * $item['discount_item_level']) / 100); $amount = ($item['quantity'] *
        $item['rate']) - $totalDiscount; } else if ($invoice['discount_type'] === 'amount') { $amount =
        ($item['quantity'] * $item['rate']) - $item['discount_item_level']; } $subTotal += ($invoice['discount_level']
        == 'item') ? $amount : $item['quantity'] * $item['rate']; if ($item['tax_id']) {
        $taxSummary[$item['tax']['id']]['name'] = $item['tax']['name']; $taxSummary[$item['tax']['id']]['rate'] =
        $item['tax']['rate']; $taxSummary[$item['tax']['id']]['total'] = isset($taxSummary[$item['tax']['id']]['total'])
        ? $taxSummary[$item['tax']['id']]['total'] + $item['tax_amount'] : $item['tax_amount']; } $i++; @endphp
        @endforeach
      </tbody>
    </table>
  </div>
  <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
    <tr>
      <td class="tbl-spacing-left"></td>
      <td class="w-96">
        <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
          <tr>
            <td class="vertical--top items--total-td">
              <table class="w-100" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="height:5px;"></td>
                </tr>
                <tr>
                  <td class="d-block p-0 m-0">
                    <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
                      <tr>
                        <td class="total-items-label">Items in total </td>
                        <td class="text-center total-items-colon ">: </td>
                        <td class="total-items-value ">{{$totalIndex}} </td>
                      </tr>
                    </table>
                  </td>

                  <td class="vertical--top" style="width:50%;">
                                                    <table class="w-100 ">
                                                        <tr>
                                                            <td class="total-items-label" style="width:70px !important;">Total Quantity </td>
                                                            <td class="text-center total-items-colon " style="width:10px !important;text-align:center;">: </td>
                                                            <td class="total-items-value ">{{$totalQuantity}}</td>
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
                  <td style="height: 5px;"></td>
                </tr>
                <tr>
                  <td class="p-0 m-0">
                    <table cellpadding="0" cellspacing="0" class="botton-table w-100 p-0 m-0">
                      <tr>
                        <td class="w-100 p-0 m-0">
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right"> Subtotal </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value"><span
                                  class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($subTotal, 2, '.',
                                '') }}</td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <tr>
                        <td> @foreach( $taxSummary as $taxValue ) <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right">{{ $taxValue['name']}} ({{
                                $taxValue['rate']}}%)</td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value"><span
                                  class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($taxValue['total'],
                                2, '.', '')}}</td>
                            </tr>
                          </table> @endforeach @if($invoice['discount_level'] != 'item') @if($invoice['discount'] > 0)
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right">Discount</td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value">-{{ number_format($invoice['discount'], 2, '.', '') }}
                              </td>
                            </tr>
                          </table> @endif @endif </td>
                      </tr> @if($invoice[ 'discount_transaction_level' ] != 0) @php $discountLabel = $discountAmount =
                      null; $discountLabel = $invoice['discount_type'] == 'amount' ? 'Discount' : 'Discount
                      ('.$invoice['discount_transaction_level'].'%)'; if($invoice['discount_type'] == 'amount'){
                      $discountLabel = 'Discount'; $discountAmount = $invoice[ 'discount_transaction_level' ]; }else {
                      $discountLabel = 'Discount ('.$invoice['discount_transaction_level'].'%)'; $discountAmount =
                      ($subTotal / 100) * $invoice['discount_transaction_level']; } @endphp <tr>
                        <td>
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right">
                                {{$discountLabel}}
                              </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value  danger--value"> {!! htmlentities("(-) ") !!}{{
                                number_format($discountAmount, 2, '.', '') }}</td>
                            </tr>
                          </table>
                        </td>
                      </tr> @endif @if( $invoice[ 'adjustment' ] != 0 ) <tr>
                        <td>
                          <table class="w-100" cellpadding="0" cellspacing="0"> @if( $invoice[ 'adjustment' ] >= 0 )
                            <tr>
                              <td class="invoice--summary-label text-right"> Adjustments </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value "><span
                                  class="symbol">{!!htmlentities($symbol)!!}</span>{{
                                number_format($invoice['adjustment'], 2, '.', '') }}</td>
                            </tr> @else <tr>
                              <td class="invoice--summary-label text-right"> Adjustments </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value ">{!! htmlentities("(-) ") !!} {!! htmlentities(
                                substr($Adjustment_Amount, 1)) !!}</td>
                            </tr> @endif </table>
                        </td>
                      </tr> @endif @if( $invoice[ 'shipping_charge' ] != 0 ) <tr>
                        <td>
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right">Shipping & Handling </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value "><span
                                  class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[
                                'shipping_charge' ], 2, '.', '') }}</td>
                            </tr>
                          </table>
                        </td>
                      </tr> @endif <tr>
                        <td style="height: 5px;"></td>
                      </tr>
                      <tr>
                        <td style="background-color:#161616; height: 1px"></td>-
                      </tr>
                      <tr>
                        <td>
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td style="height: 5px;"></td>
                            </tr>
                            <tr>
                              <td class="invoice--summary-label text-right">Total </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value "><span
                                  class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[ 'total' ],
                                2, '.', '') }}</td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <!-- <tr><td style="height:5px"></td></tr> --> @if($invoice[ 'payment_made' ] > 0) <tr>
                        <td>
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right">Payment made </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value  danger--value">(-) {{ number_format($invoice[
                                'payment_made' ], 2, '.', '') }}</td>
                            </tr>
                          </table>
                        </td>
                      </tr> @endif @if($invoice[ 'payment_via_credits' ] > 0) <tr>
                        <td>
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td class="invoice--summary-label text-right">Credit Applied </td>
                              <td class="invoice--summary-separator">: </td>
                              <td class="invoice--summary-value ">(-) {{ number_format($invoice[ 'payment_via_credits'
                                ], 2, '.', '') }}</td>
                            </tr>
                          </table>
                        </td>
                      </tr> @endif
                      <!-- <tr><td style="height:7px"></td></tr> -->
                      <tr>
                        <td class="w-100 p-0 m-0">
                          <table class="w-100" cellpadding="0" cellspacing="0">
                            <tr>
                              <td style="height:5px;"></td>
                            </tr>
                            <tr>
                              <td class="w-100 p-0 m-0 balance-due--td">
                                <div class="balance--outer" >
                                  <table class="w-100 balance-due--tbl m-0 p-0" cellpadding="0" cellspacing="0">
                                    <tr>
                                      <td class="invoice--summary-label text-right p-0 m-0 " style="height:100%"> Balance Due </td>
                                      <td class="invoice--summary-separator p-0 m-0"> :</td>
                                      <td class="invoice--summary-value word-wrap" style=" word-break: break-word; 
                                            word-wrap: break-word;
                                            white-space: normal; "> <span
                                          class="symbol">{!!htmlentities($symbol)!!}</span>{{ number_format($invoice[
                                        'payment_due' ], 2, '.', '') }}
                                      </td>
                                    </tr>
                                  </table>
                                </div>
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
      </td>
      <td class="tbl-spacing-right"></td>
    </tr>
    <tr>
      <td style="height:5px;"></td>
    </tr>
  </table> @if($invoice['terms_and_condition']) <table class="w-100 terms--tbl" cellpadding="0" cellspacing="0">
    <tr>
      <td class="td-height-15px"></td>
    </tr>
    <tr>
      <td class="tbl-spacing-left"></td>
      <td class="w-96">
        <table class="w-100 terms--tbl" cellpadding="0" cellspacing="0">
          <tr>
            <td class="terms--heading">Terms & conditions</td>
          </tr>
          <tr>
            <td class="terms--listing word-break"> @php echo html_entity_decode(nl2br($invoice['terms_and_condition']))
              @endphp </td>
          </tr>
        </table>
      </td>
      <td class="tbl-spacing-right"></td>
    </tr>
    <tr>
      <td style="height: 17px;"></td>
    </tr>
  </table> @endif
  </main>

</body>

</html>