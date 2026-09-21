<!DOCTYPE html>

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
     @page{
      margin: 0;
     }
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    @font-face {
      * {
        font-family: "IBM Plex Sans", sans-serif;
      }
    }

    .header-main {
      background-color: #EEF5FF;
      margin-bottom: 20px;
    }

    /* General layout styling */
    body {
        font-family: "IBM Plex Sans", sans-serif !important;
      color: #000;
      isolation: isolate;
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
      width: 45%;
      float: right;
      position: relative;
      top: -40px;
      border-bottom: 40px solid #CFE2FF;
      border-left: 40px solid transparent;
    }
    .shape-2::after {
      content: "";
      display: inline-block;
      border-left: 19px solid transparent;
      border-right: 20px solid transparent;
      border-top: 20px solid #BED8FF;
      position: relative;
      margin-left: -59px;
      margin-top: -20px;
      top: 40px;

    }
    .pdf-container {
        width: 100%;
     /* width: 816px; */
      margin: 0 auto;
      background-color: #fff;
      page-break-inside: auto;  /* Break remaining text to the next page */
    }

    .invoice-heading {
        font-family: "Roboto", sans-serif !important;
      color: #000000;
      font-weight: bold;
      text-transform:uppercase;
      text-decoration: none;
      font-size: 20px;
      line-height: 26px;
      width: 50% !important;
      float:right;
    }
    .invoice--label {
           padding: 0 16px ;
            height: 16px;
            line-height:11px;
            margin-top:8px !important;
            font-size: 12px;
            font-weight:bold;
            border-radius: 5px;
            margin-left: 20px;
            display: inline-block;
            text-transform: capitalize;
            color: #000;
            outline: none;
            background-color:#e4f0e6;
            color:#1f5927;
            /* float:right; */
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
      margin: 0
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
      width: 40.8%;
      padding: 50px 30px 20px !important;
    }


    .header-main-right {
      width: 35%;
      padding: 70px 50px 37px 0 !important;
    }
    .header-right-top {
        padding: 0 !important;
      padding-bottom: 10px;
      /*width: 90px;*/
    }

    .company-logo {
      padding-right: 5px;
      width: 77px;
      height: 55px;
    }

    .company-logo img {
      width: 100%;
      height: 100%;
      /* object-fit: cover; */

    }
    .company-name{
        text-align: left;
        font-size: 22px;
        font-weight: bold;
        vertical-align: middle;
        padding-left:10px !important;
        text-transform: uppercase;
    }

    .invoice-tbl--data {
      font-size:10px !important;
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
    }

    .__billing-details--sec {
      max-width: 700px;
      padding: 0 10px 20px 30px;
      
    }

    .__bills-tbl-left {
      width: 50%;
      padding-right: 10px;
      vertical-align: top;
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
      padding-right: 10px;
      vertical-align: top;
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

    .label-cell {
      line-height: 13px;
      text-align: left;
      width: 30px;
    }

    .empty-td {
      width: 12px !important;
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

    .invoice--summary-label {
      font-size: 10px;
      width: 50%;
      margin-right: 10px;
      line-height: 14px !important;
      color:#161616;
      vertical-align:top;
    }

    .invoice--summary-value {
      text-align: right;
      font-size: 10px !important;
       line-height: 14px !important;
      width: 45%;
      /* padding-right: 10px !important; */
      color:#161616;
      vertical-align:top;
    }

    .invoice--summary-separator {
      width: 10%;
      text-align: center;
      font-size: 10px;
      color:#161616;
       line-height: 14px !important;
      vertical-align:top;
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
    .listing--table thead::before{
      content: '';
      display: block;
      border-bottom: 25px solid #32557f;
      border-right: 25px solid transparent;
      width: 40%;
      height: 29px;
      transform:translate(0,-10px)
    }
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
      padding: 0 5px !important;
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
    .terms--listing li {
      margin-bottom: 3px;
      display: block !important;
      list-style-type: disc !important;
      color:#161616;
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
    .listing--table {
      border-collapse: collapse !important;
      border-spacing: 0 !important;
      padding: 0 30px !important;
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
    .listing--table th:nth-child(1){
      background-color: #093880 !important;
    }
    .listing--table th:nth-child(2){
      background-color: #093880 !important;
      border-radius:0 10px 0 0 !important;


    }
    .listing--table th:nth-child(2)::after{
      content:"";
      display: inline-block;
      border-top: 40px solid #0D54BF;
      border-left: 40px solid transparent;
       float:right;
       position: relative;
       margin-top: -8px;
       margin-right: -12px;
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
    .discount--tbl th{
      padding-top: 7px !important;
      padding-bottom: 7px !important;
      line-height: 10px !important;
    }
    .discount--tbl{
        padding: 0 30px !important;
    }
    .discount--tbl tbody td{
        vertical-align:top !important;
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
    .discount--tbl tbody tr:nth-child(even) td {
            background-color: #f2f2f2 !important; /* Off-white background for even rows */
    }
    .discount--tbl tbody tr:nth-child(odd)   td {
         background-color: #fff !important; /* White background for odd rows */
     }
     .discount--tbl tbody tr:nth-child(even) td table tr td {
            background-color: #f2f2f2 !important; /* Off-white background for even rows */
    }
    .discount--tbl tbody tr:nth-child(odd)   td table tr td  {
         background-color: #fff !important; /* White background for odd rows */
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
      width: 25%;
    }

    .d-block {
      display: block;
    }
    .items--total-tbl {
      padding-left: 28px;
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
      width: 40%;
      padding-right: 30px !important;
    }

    .balance-due--tbl {
      background-color: #0D54BF;
      height: 33px;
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
    .invoice--footer1{
      position: fixed;
      bottom: 0;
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
      transform:  translateX(2px) translateY(-1px);
      /* transform: translateY(50px);  */
     }
     .invoice--footer2{
      position: fixed;
      bottom: 0;
      right: 0;
      background-color: #EEF5FF;
      width: 506px;
      height: 33px;
     }
     .invoice--footer2::before{
      content:"";
      display: inline-block;
      border-top: 50px solid #CFE2FF;
      border-right: 50px solid transparent;
      transform: translateY(-1px) , translateX(-2px);
     }
     .footer-heading{
            font-size: 10px;
            line-height: 14px;
            text-align: right;
            color: #161616;
            bottom: 10px;
        }
        .page-no{
            position:absolute;
            right: 50px;
        }
        .term-condition{
            position:absolute;
            left:40px;
            /* z-index: 10; */
        }
  </style>
</head>

<body>
  <div class="pdf-container">
    <div class="shape-1"></div>
    <!-- Header section -->
    <table class="header-main clearfix w-100">
      <tr>
      <!-- Ending the header main left -->
      <td class="header-main-left  clearfix">
        <div class="header-right-top">
          <table class="w-100" cellspacing="0" cellpadding="0">
          <tr>
            <td class="company-logo p-0 m-0">
            <img  width="150" height="55" style="  width: 150px;
      height: 55px;"  src="{{ $base64 }}" alt="Company Logo" >
            </td>
            <td>
            <h1 class="company-name">
            CMP
                </h1>
            </td>
          </tr>
          <tr>
            <td class="m-0 p-0" style="height= 20px;">&nbsp;</td>
          </tr>
          </table>
        </div>
       
        <!-- header invoice details -->
        <div class="header-invoice-details" style="clear:both !important">
          <table class="w-100" cellspacing="0" cellpadding="0">
            <tr>
              <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Office</td>
              <td class="invoice-tbl--data td-width-second  fw-600 font-md ">:</td>
              <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400"> 
              +1 552 648564
            </td>
            </tr>
            <tr>
              <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Cell</td>
              <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
              <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400">
              +1 615 4780598
                </td>
            </tr>
            <tr>
              <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">LIC No.</td>
              <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
              <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400">
              LD Q STF 90-006742
            </td>
            </tr>
            <tr>
              <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Address</td>
              <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
              <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400">
              15580 Ashwood Drive, Los Angeles, CA 90007.
              </td>
            </tr>

          </table>
        </div>
      </td>
        
      <td class="header-main-right">
          <table  class="header-left-top w-100"  cellspacing="0" cellpadding="0" >
            <tr>
              <td class="p-0 m-0 w-100" >
                <table class="w-100 clearfix" cellspacing="0" cellpadding="0" >
                  <tr>
                    <td class="p-0 m-0"><h2 class="invoice-heading text-right"> INVOICE</h2></td>
                    <td  class="p-0 m-0 " style="width:50%;">
                        <p class="invoice--label float-right">Paid</p>    
                    </td>
                  </tr>
                </table>
                </td>
            </tr>
            <tr>
              <!-- header invoice details -->
              <td  class="header-invoice-details text-right p-0 m-0 clearfix">
                <table class="w-100 p-0 m-0" cellspacing="0" cellpadding="0 ">
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm text-right">Invoice No.</td>
                    <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm text-right">
                        INV-00024
                       </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm text-right">Invoice date</td>
                    <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm text-right">
                    Aug 09, 23
                       </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm text-right">Terms </td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm text-right">
                    Terms Due on Receipt
                      </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm text-right">Order No. </td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm text-right">
                    INV-1029384756
                      </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm text-right">Sale Rep </td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm text-right">
                    Alex Carter
                      </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm text-right"> Due date</td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm text-right"> 
                    Aug 09, 23
                  </td>
                  </tr>
                </table>
              </td>
            </tr>
          </table>

        </tr>
      </td>
      </tr>
    </table>
    <!-- Shape 2 section -->
    <div class="shape-2"></div>
    <!-- Content section -->
    <table class="w-100  m-0" class="__billing-details--sec clearfix" >
        <tr>
            <td style="height: 7px;"></td>
        </tr>
      <tr>
        <!-- Bill to Table -->
        <td class="__bills-tbl-left">
          <table class="w-100 table" cellpadding="0" cellspacing="0">
            <tr>
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td colspan="3" class="header-cell m-0 p-0 font-md fw-600 vertical--top">Bill to</td>
            </tr>
            <tr>
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Company</td>
              <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
              <td class="cell m-0 p-0 vertical--top font-sm fw-400 ">
              Mrs. Llanfair
              </td>
            </tr>

            <tr >
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Address</td>
              <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
              <td class="cell vertical--top font-sm fw-400 p-0 m-0">
              15580 Ashwood Drive, Los Angeles, CA 90007
              </td>
            </tr>
            <tr class="address-row">
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td class="label-cell invoice-tbl--data td-width-first m-0 p-0 vertical--top font-sm fw-600" style="padding-bottom: 0;">Address</td>
              <td class="colon-cell m-0 vertical--top font-sm fw-600">:</td>
              <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="line-height: 12px">
              

              </td>
            </tr>
            <tr>
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Office</td>
              <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
              <td class="cell vertical--top font-sm fw-400 p-0 m-0">
              +1 712 366 3276
              </td>
            </tr>
            <tr>
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Cell</td>
              <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
              <td class="cell vertical--top font-sm fw-400 p-0 m-0">
              +1 615 478 0598
              </td>
            </tr>
            <tr>
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">LIC No</td>
              <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
              <td class="cell vertical--top font-sm fw-400 p-0 m-0">
              LD G STF 72-012742
              </td>
            </tr>
         
            <tr>
              <!-- <td class="empty-td">&nbsp;</td> -->
              <td style="height: 5px;"></td>
            </tr>
          </table>
        </td>
        
        <td class="__bills-tbl-right vertical--top " style=" padding-right:10px !important">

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
                        <td style="width: 20px;">&nbsp;</td>
                    </tr>
                </table>
                
              </td>
            </tr>
            <tr>
              <td>
              <table class="w-100"  cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="width: 15px;">&nbsp;</td>
                <td class="text-style fw-400 lh-10 p-0 m-0">
                Thank you for your business! Please ensure payment is made by the due 
                date to avoid late fees. For any questions or payment assistance, feel 
                free to contact us. Keep this invoice for your tax records.
                <br>
               </td>
               <td style="width: 20px;">&nbsp;</td>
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
                                <td style="width: 20px;">&nbsp;</td>
                            </tr>
                        </table>
                </td>
            </tr>
            <tr>
              <td style="height: 20px"></td>
            </tr>
          </table>
        </td>

      </tr>
    </table>

    <!--Table section-->
 <!--Table section-->
 <table class="w-100 discount--tbl " cellpadding="0" cellspacing="0">
    <thead style="background-color: #0D54BF">
    <tr>
        <th class="clr-white p-0 m-0 font-sm fw-600"  style="padding-right:5px !important; ">#</th>
      <th class="clr-white m-0 p-0" style="padding-right:5px !important;">
        <p class="text-left font-sm fw-600 ">Service</p>
      </th>  
      <th class="clr-white p-0 m-0" style="padding-right:5px !important;">

        <p class="text-left  font-sm fw-600">Quantity</p>
      </th>
        <th class="clr-white p-0 m-0" style="padding-right:5px !important;">
          <p class="text-right font-sm fw-600">Discount</p>
        </th>
      <th class="clr-white text-right p-0 m-0" style="padding-right:5px !important;">
        <p class="text-right font-sm fw-600">Rate</p>
      </th>
      <!-- style="padding-right: 10px;text-indent: 0;text-align: right;color: #fff;margin:0 !important;padding:8px 10px 8px 0;line-height:12px" -->
      <th class="clr-white p-0 m-0" style="padding-right:20px !important;">
        <p class="text-right font-sm fw-600">Amount
        </p>
      </th>
    </tr>
    </thead>

    <tbody>
    <!-- Row 1 -->
    <tr >
        <td colspan="6" class="p-0 m-0" >
            <table class="w-100" cellpadding="0" cellspacing="0" style="border-bottom:1px solid #e5e5e5">
                <tr>
                    <td class="p-0 m-0" colspan="6" style="height:7px;"></td>
                </tr>
                <tr>
                    <td class="p-0 m-0 font-sm fw-400 text-center" style="padding-right:5px !important;">1</td>
                    <td class="item--name font-sm p-0 m-0 fw-400">
                        <div>Business Consulting</div>
                        <small class="font-xs fw-400">Expert advice to improve business operations and strategy.</small>
                    </td>
                    <td class="item--qty text-left p-0 m-0 font-sm fw-400">
                        <div>100</div>
                        <small class="font-xs fw-400">piece(s)</small>
                    </td>
                    <td class="item--discount text-right p-0 m-0 font-sm fw-400">10%</td>
                    <td class="item--rate text-right font-sm fw-400">$100</td>
                    <td class="item--amount text-right font-sm fw-400 " style="padding-right:20px !important;">$1000</td>
                </tr>
                <tr>
                    <td class="p-0 m-0" colspan="6" style="height:7px;"></td>
                </tr>
            </table>
        </td>
        
    </tr>
    <tr >
        <td colspan="6" class="p-0 m-0" >
            <table class="w-100" cellpadding="0" cellspacing="0" style="border-bottom:1px solid #e5e5e5">
                <tr>
                    <td colspan="6" style="height:7px"></td>
                </tr>
                <tr>
                    <td class="p-0 m-0 font-sm fw-400 text-center" style="padding-right:5px !important;">2</td>
                    <td class="item--name font-sm p-0 m-0 fw-400">
                        <div>Business Consulting</div>
                        <small class="font-xs fw-400">Expert advice to improve business operations and strategy.</small>
                    </td>
                    <td class="item--qty text-left p-0 m-0 font-sm fw-400">
                        <div>100</div>
                        <small class="font-xs fw-400">piece(s)</small>
                    </td>
                    <td class="item--discount text-right p-0 m-0 font-sm fw-400">10%</td>
                    <td class="item--rate text-right font-sm fw-400">$100</td>
                    <td class="item--amount text-right font-sm fw-400 " style="padding-right:20px !important;">$1000</td>
                </tr>
                <tr>
                    <td colspan="6" style="height:7px"></td>
                </tr>
            </table>
        </td>
        
    </tr>

    </tbody>

  </table>
  <table class="w-100" cellpadding="0" cellspacing="0" style="padding: 0 0 0 30px !important;">
    <tr>
      <td class="vertical--top items--total-td">
        <table class="w-100" cellpadding="0" cellspacing="0">
          <tr>
            <td style="height: 10px;"></td>
          </tr>
          <tr>
            <td class="d-block p-0 m-0">
              <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
                <tr>
                  <td class="font-sm fw-600" style="width:63px !important;">Items in total </td>
                  <td class="text-center font-sm fw-600" style="width:20px !important;">: </td>
                  <td class="font-sm fw-400">2</td>
                </tr>
              </table>
            </td>

          </tr>

        </table>
      </td>
      <td colspan="1"></td>
      <td class="vertical--top items--subtotal-td p-0 m-0" >
        <table class="w-100" cellpadding="0" cellspacing="0">
          <tr>
            <td style="height: 7px;"></td>
          </tr>
          <tr>
            <td class="p-0 m-0">
              <table cellpadding="0" cellspacing="0" class="botton-table w-100 p-0 m-0" >
                <tr>
                  <td class="w-100 p-0 m-0">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                      <tr>
                        <td class="invoice--summary-label text-right fw-600  m-0 vertical--top">Subtotal</td>
                        <td class="invoice--summary-separator fw-600 ">: </td>
                        <td class="invoice--summary-value  fw-400 text-wrap pr-20  m-0">$20,000,000,000.00</td>
                      </tr>
                    </table>
                  </td>

                </tr>
                  <tr>
                    <td class="w-100 p-0 m-0">
                      <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                          <td class="invoice--summary-label text-right fw-600   m-0">Sales tax (4%)</td>
                          <td class="invoice--summary-separator font-sm fw-600">: </td>
                          <td class="invoice--summary-value danger--value fw-400 pr-20 text-wrap   m-0">$5,000.00</td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                  <tr>
                    <td class="w-100 p-0 m-0">
                      <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                          <td class="invoice--summary-label text-right fw-600   m-0">Shipping Charges</td>
                          <td class="invoice--summary-separator font-sm fw-600">: </td>
                          <td class="invoice--summary-value  fw-400  text-wrap pr-20  m-0">$500.00</td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                  <tr>
                    <td style="height:7px"></td>
                  </tr>
                <tr>
                  <td style="background-color:#161616; height: 1px"></td>-
                </tr>
                <tr>
                  <td style="height: 7px;"></td>
                </tr>
                <tr>
                  <td class="w-100 p-0 m-0">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                      <tr>
                        <td class="invoice--summary-label text-right fw-600   m-0">Total</td>
                        <td class="invoice--summary-separator fw-600">: </td>
                        <td class="invoice--summary-value fw-400  text-wrap pr-20  m-0">$19,995,005,500.00</td>
                      </tr>
                    </table>
                  </td>
                </tr>
                  <tr>
                    <td class="w-100 p-0 m-0">
                      <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                          <td class="invoice--summary-label text-right fw-600   m-0"> Payment made</td>
                          <td class="invoice--summary-separator fw-600">: </td>
                          <td class="invoice--summary-value fw-400  text-wrap pr-20  m-0">$19,995,005,500.00</td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                  
                <tr>
                  <td style="height:7px"></td>
                </tr>
                <tr>

                  <td class="w-100 p-0 m-0 vertical--middle ">
                    <table class="w-100  balance-due--tbl pr-20" cellpadding="0" cellspacing="0" >
                      <tr>
                        <td class="invoice--summary-label font-md text-right fw-600 m-0"  style="width: 138px !important;" >Balance Due</td>
                        <td class="invoice--summary-separator font-md fw-600  " style="line-height:12px !important;width: 20px !important; vertical-align:middle !important">:</td>
                        <td class="invoice--summary-value font-md fw-400  p-0 m-0 ">$19,995,005,500.00</td>
                      </tr>
                    </table>
                  </td>
                </tr>
                <tr>
                  <td style="height: 75px;"></td>
                </tr>
              </table>

            </td>


        </table>
      </td>
    </tr>


  </table>

            <table class="w-100"  cellspacing="0" cellpadding="0" style="width:500px;padding-left:58px">
              <tr>
                <td class="font-sm fw-600 p-0 m-0" >Terms & conditions</td>
              </tr>
    
                <tr>
                  <td class="font-sm fw-400 p-0 m-0" >
                  Payment is due within [X] days of the invoice date. Late payments may 
                    incur a [X]% interest charge per month.
                  </td>
                </tr>
                <tr>
                  <td class="font-sm fw-400 p-0 m-0" >
                  Any disputes regarding this invoice must be submitted in writing within [X] days of receipt.
                  </td>
                </tr>
                <tr>
                  <td class="font-sm fw-400 p-0 m-0" >
                  All applicable taxes and fees are the responsibility of the client unless otherwise stated.
                  </td>
                </tr>
            </table>
                </td>
            </tr>
            
    </table>
   

    <footer  class="invoice--footer1">
      <p class="footer-heading term-condition" >* Terms & conditions applied</p>
    </footer>
    <footer class="invoice--footer2">
    <p  class="footer-heading page-no">Page <span>1</span>  of <span>1</span> </p>
    </footer>


  <!--Table section-->
  <?php //dd('gere'); ?>
  </div>
</body>

</html>