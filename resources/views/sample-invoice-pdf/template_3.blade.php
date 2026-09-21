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
      margin: 0 !important;
    }
    /* Basic reset styles */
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

    /* .header-main {
      padding-right: 30px;
      padding-bottom: 12px;
    } */

    /* General layout styling */
    body {
      font-family: "IBM Plex Sans", sans-serif !important;
      color: #000;
      isolation: isolate;
    }

    .header-left-top {
      padding-bottom: 5px;
    }

    .bg-layer {
      background-color: #EEF5FF;
      position: fixed;
      top: 0;
      left: 0;
      width: 321px !important;
      height: 100%;
      z-index: -1;
    }
    .bg-layer.w-35{
      width: 35%;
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
      line-height: 26px;
      text-transform: uppercase;
    }
    .invoice--label {
           padding: 0 16px ;
            height: 16px;
            line-height:11px;
            margin-top:-6px;
            font-size: 10px;
            font-weight:bold;
            border-radius: 5px;
            margin-left: 20px;
            display: inline-block;
            text-transform: capitalize;
            background-color:#e4f0e6;
            color:#0e7502 !important;
            outline: none;
            float:right;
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
      background-color: #D9E8FF;
    }

    .customer-info{
      display: inline-block;
      border-top: 10px solid #DEEBFF;
      border-right: 13px solid transparent;
      position: relative;
      float:right;
      width: 0;
      margin-top: 0px;
      margin-right: -5px;
    }

    .header-main-right {
      width: 35%;
      padding-top: 55px;
      padding-right: 50px;
      padding-bottom: 10px;
      border-bottom:2px solid #0D54BF;
    }

    .header-right-top {
      padding: 0 !important;
      padding-bottom: 10px;
      /*width: 90px;*/
    }
    .invoice-tbl--data {
      line-height: 13px;
      color: #000000;
      padding-bottom: 5px;
      vertical-align: top;

    }


    .td-width-first {
      width: 35px;
    }

    .td-width-second {
      width: 20px;
      text-align:center;
    }

    .td-width-third {
      width: 200px !important;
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
    .__bills-tbl-left {
      vertical-align: top;
      width: 42.5%;
      padding-right: 20px;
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
      width: 50%;
      padding-left: 10px;
      
    }
    .__bills-tbl-right.w-25{
      width: 25%;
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
      width: 180px;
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
      vertical-align: top !important;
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

    .discount--tbl {
      border-collapse: collapse !important;
      border-spacing: 0 !important;
    }
    .discount--tbl th{
      padding-top: 7px !important;
      padding-bottom: 7px !important;
      line-height: 10px !important;
    }
    .listing--table th,
    td {
      border: none !important;
    }
    .discount--tbl td{
      vertical-align: top;
    }
    .discount--tbl thead th:nth-child(1),
    .discount--tbl thead th:nth-child(2){
      background-color: #093880 !important;
    }
    .discount--tbl thead th:nth-child(2)::before{
      content:"";
      /* display: inline-block; */
      float:right;
       margin-top: -7px;
       margin-right: -10px;
      border-top: 35px solid #0D54BF;
      border-left: 35px solid transparent;
    }
    .summary clearfix::after {
      content: "";
      display: table;
      clear: both;
    }

    .terms--listing {
      padding: 0;
      margin: 0;

      list-style-position:inside !important;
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
    .discount--tbl{
        padding: 0 30px !important;
    }
    .discount--tbl tbody td{
        background-color: #fff;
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


    .discount--tbl th:nth-child(1),
    .discount--tbl td:nth-child(1){
        width: 5%;
    }
    .discount--tbl th:nth-child(2),
    .discount--tbl .item--name {
      width: 50% !important;
    }

    .discount--tbl th:nth-child(3),
    .discount--tbl .item--qty {
      width: 10%;
    }

    .discount--tbl th:nth-child(4),
    .discount--tbl .item--discount {
      width: 10%;
    }

    .discount--tbl th:nth-child(5),
    .discount--tbl .item--rate {
      width: 13%;
    }

    .discount--tbl th:nth-child(6),
    .discount--tbl .item--amount {
      width: 15%;
      padding-right: 10px !important;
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

    .items--total-td {
      float: left;
      width: 25%;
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
      padding-right: 10px;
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
      word-break: break-word !important; /* Break long words */
      word-wrap: break-word !important; /* Legacy compatibility */
      white-space: normal !important;
    }
    .w-30{
      width: 30% !important;
    }
    .width-30{
      width: 30px !important;
    }
    .info-tbl,.info-tbl td{
      /* border:1px solid #000 !important; */
    }
    footer {
      position: fixed; 
      bottom: 0cm; 
      left: 0cm; 
      right: 0cm;
      height: 33px;
      background-color: #EFEFEF;
      transform:translateY(0);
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
      right: 50px;
      top: 5px;
     }
     .term-condition{
      position:absolute;
      top: 5px;
      left:40px;
      /* z-index: 10; */
     }
  </style>
</head>

<body>
<div class="pdf-container">
  <div class="bg-layer"></div>
  <!-- Header section -->
  <table class="header-main  w-100 info-tbl" cellspacing="0" cellpadding="0">
    <tr>
      <td class="p-0 m-0">
        <table class="w-100 " cellspacing="0" cellpadding="0" >
          <tr>
            <td class="m-0 p-0">
            <table class=" header-main-left" cellspacing="0" cellpadding="0">
              <tr>
                <td class="p-0 m-0" >

                  <table class="w-100 " cellspacing="0" cellpadding="0" >
                    <!-- <tr>
                      <td class="p-0 m-0" style="height:20px">&nbsp;</td>
                    </tr> -->
                    <tr>
                      <td class="p-0 m-0">
                        <table class="w-100" cellspacing="0" cellpadding="0">
                          <tr>
                            <td class="p-0 m-0" style="width:30px !important">&nbsp;</td>
                          </tr>
                          <tr>
                            <td class="p-0 m-0" style="width: 30px;">&nbsp;</td>
                            <td class="company-logo p-0 m-0" style="width: 77px !important; height: 55px;">
                            <img   style="width: 120px !important; height: 55px;object-fit:contain" src="{{ $base64 }}" alt="Company Logo" >
                            </td>
                            <td class="p-0 m-0">
                              <h1 style="text-align: left;font-size: 22px;font-weight: bold;vertical-align: middle;padding-left:10px !important">
                                CMP
                              </h1>
                             
                            </td>

                          </tr>
                          <tr>
                            <td class="p-0 m-0" style="height: 15px;"></td>
                          </tr>
                        </table>
                      </td>
                    </tr>
                   
                    <tr>
                      <td class="p-0 m-0">
                          <table class="w-100" cellspacing="0" cellpadding="0">
                            <tr>
                              <td class="p-0 m-0" style="width: 30px;">&nbsp;</td>
                              <td  class="header-invoice-details">
                                <table class="w-100 " cellspacing="0" cellpadding="0">
                                  <tr>
                    
                                    <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Office</td>
                                    <td class="invoice-tbl--data td-width-second  fw-600 font-md ">:</td>
                                    <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md">+1 552 648564</td>
                                    
                                  </tr>
                                  <tr>
                                    <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Cell</td>
                                    <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                                    <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md">+1 615 4780598  </td>
                                  </tr>
                                    <tr>
                                      <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">LIC No.</td>
                                      <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                                      <td class="invoice-tbl--data td-width-third m-0 p-0 fw-400 font-md">LD Q STF 90-006742</td>
                                    </tr>
                                  <tr>
                                    <td class="invoice-tbl--data td-width-first m-0 p-0 fw-600 font-md">Address</td>
                                    <td class="invoice-tbl--data td-width-second  fw-600 font-md">:</td>
                                    <td class="invoice-tbl--data text-wrap td-width-third m-0 p-0 fw-400 font-md">
                                    15580 Ashwood Drive, Los Angeles, 
                                    CA 90007.
                                    </td>
                                    <td class="p-0 m-0" style="width: 30px;"></td>
                                  </tr>
                                  <tr><td style="height: 10px;">&nbsp;</td>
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
            <td class="p-0 m-0 w-30" style="width: 25% !important;">
              &nbsp;
            </td>
            <td class="header-main-right">
            <table class="w-100 header-left-top" cellspacing="0" cellpadding="0" >
            <!-- <tr>
              <td style="height: 45px;"></td>
            </tr> -->
            <tr>
            <td class="p-0 m-0">
                <table class="w-100 header-left-top" cellspacing="0" cellpadding="0" >
                  <tr>
                <td class="p-0 m-0" >
                <h2 class="invoice-heading text-left"> INVOICE</h2></td>
                <td  class="p-0 m-0  " style="vertical-align:middle !important">
                <div>
                  <p class="invoice--label "> Paid</p>
                </div>
                </td>
                   </tr>
                </table>
              </td>
       
            </tr>
            <tr>
              <td class="header-invoice-details  w-100 p-0 m-0 " >
                <table class="w-100 p-0 m-0 invoice-info" cellspacing="0" cellpadding="0">
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm">Invoice No.</td>
                    <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm"> INV-00024</td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first p-0 m-0 fw-600 font-sm">Invoice date</td>
                    <td class="invoice-tbl--data td-invoice--second p-0 m-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third p-0 m-0 fw-400 font-sm"> Aug 09, 23 </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Terms </td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm">Terms Due on Receipt </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Order No. </td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm">1112222  </td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm">Sale Rep </td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm"> Anas jameel</td>
                  </tr>
                  <tr>
                    <td class="invoice-tbl--data td-invoice--first m-0 p-0 fw-600 font-sm"> Due date</td>
                    <td class="invoice-tbl--data td-invoice--second m-0 p-0 fw-600 font-sm">:</td>
                    <td class="invoice-tbl--data td-invoice--third m-0 p-0 fw-400 font-sm">Aug 09, 23 </td>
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
          <!-- header invoice details -->
    
        </table>

      </td>
    </tr>
    <!-- Ending the header main left -->
  </table>
  <footer>
      <div class="inv-footer">
        <p class="footer-heading term-condition">* Terms & conditions applied</p>
        <p class="footer-heading page-no">Page <span>1</span>  of <span>1</span> </p>  
      </div>
    </footer>
  <!-- Content section -->
  <table cellpadding="0" cellspacing="0" class="__billing-details--sec clearfix w-100  m-0 info-tbl">
  <tr>
            <td  class="p-0 m-0 clearfix">
              <div class="customer-info"></div>
            </td>
      </tr>
    <tr>
      <!-- Bill to Table -->
      <td class="__bills-tbl-left ">
        <table class="w-100 table info-tbl" cellpadding="0" cellspacing="0">
          <tr>
            <td class="empty-td p-0 m-0">&nbsp;</td>
            <td colspan="3" class="header-cell m-0 p-0 font-md fw-600 vertical--top">Bill to</td>
          </tr>
          <tr>
            <td class="empty-td  p-0 m-0">&nbsp;</td>
            <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Company</td>
            <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
            <td class="cell m-0 p-0 vertical--top font-sm fw-400 ">
            Mrs. Llanfair
            </td>
          </tr>
          <tr >
            <td class="empty-td  p-0 m-0">&nbsp;</td>
            <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Name</td>
            <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
            <td class="m-0 p-0" >
              <table class="w-100 p-0 m-0" cellspacing="0" cellpadding="0">
                <tr>
                  <td class="cell vertical--top font-sm fw-400 p-0 m-0">
                  15580 Ashwood Drive, Los Angeles, CA 90007
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr class="address-row">
            <td class="empty-td  p-0 m-0">&nbsp;</td>
            <td class="label-cell invoice-tbl--data td-width-first m-0 p-0 vertical--top font-sm fw-600" style="padding-bottom: 0;">Address</td>
            <td class="colon-cell m-0 vertical--top font-sm fw-600">:</td>
            <td class="cell vertical--top font-sm fw-400 p-0 m-0" style="line-height: 12px">
            +1 712 366 3276
            </td>
          </tr>

          <tr>
            <td class="empty-td  p-0 m-0">&nbsp;</td>
            <td class="label-cell m-0 p-0 vertical--top font-sm fw-600">Cell</td>
            <td class="colon-cell m-0  vertical--top font-sm fw-600">:</td>
            <td class="cell vertical--top font-sm fw-400 p-0 m-0">
            +1 615 478 0598
            </td>
          </tr>

          <tr>
            <td class="empty-td  p-0 m-0">&nbsp;</td>
            <td style="height: 5px;"></td>
          </tr>
        </table>
      </td>
     
        <td class="__bills-tbl-right vertical--top " >

          <table class="w-100 border-collapse info-tbl"  cellpadding="0" cellspacing="0">
            <tr>
              <td style="height: 15px;"></td>
            </tr>
            <tr>
              <td class=" p-0 m-0" style="width:20px">&nbsp;</td>
              <td class="text-style fw-600 " >
                Dear Client,
              </td>
            </tr>
            <tr>
             <td class=" p-0 m-0" style="width:20px">&nbsp;</td>
              <td class="text-style fw-400 " style="line-height:10px !important" >
              Thank you for your business! Please ensure payment is made by the due 
                date to avoid late fees. For any questions or payment assistance, feel 
                free to contact us. Keep this invoice for your tax records.
                <br>

              </td>
            </tr>
            <tr>
             <td class=" p-0 m-0" style="width:20px">&nbsp;</td>
              <td class="text-style fw-400 "> Thanks!</td>
            </tr>
          </table>
        </td>
        <td class="p-0 m-0" style="width:10% !important">&nbsp;</td>
    </tr>
    <tr>
        <td style="height: 15px;"></td>
    </tr>
  </table>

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
  <table class="w-100" cellpadding="0" cellspacing="0" style="padding: 0 30px 0 58px !important;">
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
                  <td class="font-sm fw-600" style="width:78px !important;">Items in total </td>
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
                        <td class="invoice--summary-label text-right fw-600  m-0">Subtotal</td>
                        <td class="invoice--summary-separator fw-600 ">: </td>
                        <td class="invoice--summary-value  fw-400 text-wrap pr-20  m-0">$20,000,00.00</td>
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
                        <td class="invoice--summary-value fw-400  text-wrap pr-20  m-0">$19,995,00.00</td>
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
                          <td class="invoice--summary-value fw-400  text-wrap pr-20  m-0">$19,995,00.00</td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                  
                <tr>
                  <td style="height:7px"></td>
                </tr>
                <tr>

                  <td class="w-100 p-0 m-0 vertical--middle ">
                    <table class="w-100  balance-due--tbl" cellpadding="0" cellspacing="0"  >
                      <tr>
                        <td class="invoice--summary-label font-md text-right fw-600 p-0 m-0" style="width:55%"  >Balance Due</td>
                        <td class="invoice--summary-separator font-md fw-600  p-0 m-0" style="line-height:14px !important;vertical-align:middle !important">:</td>
                        <td class="invoice--summary-value font-md fw-400  p-0 m-0" style="padding-right:10px !important">$19,995,00.00</td>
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
    </tr>

  
  </table>
  <table class="w-100" cellpadding="0" cellspacing="0">
  <tr>
      <td class="vertical--top p-0 m-0" style="width:337px !important;">&nbsp;</td>
      <!-- <td colspan="1"></td> -->
      <td class="vertical--top p-0 m-0">
        <table class="w-100" cellpadding="0" cellspacing="0">
          <tr>
            <td style="width:20px !important">&nbsp;</td>
            <td class="font-sm fw-600 p-0 m-0">Terms & conditions</td>
            <td style="width:30px !important">&nbsp;</td>
          </tr>

            <tr>
              <td style="width:20px !important">&nbsp;</td>
              <td class="font-sm fw-400 p-0 m-0">
              Payment is due within [X] days of the invoice date. Late payments may 
                incur a [X]% interest charge per month.
              </td>
              <td style="width:30px !important">&nbsp;</td>
            </tr>
            <tr>
              <td style="width:20px !important">&nbsp;</td>
              <td class="font-sm fw-400 p-0 m-0">
              Any disputes regarding this invoice must be submitted in writing within [X] days of receipt.
              </td>
              <td style="width:30px !important">&nbsp;</td>
            </tr>
            <tr>
              <td style="width:20px !important">&nbsp;</td>
              <td class="font-sm fw-400 p-0 m-0">
              All applicable taxes and fees are the responsibility of the client unless otherwise stated.
              </td>
              <td style="width:30px !important">&nbsp;</td>
            </tr>
        </table>
      </td>
    </tr>
  </table>
</div>
</body>

</html>