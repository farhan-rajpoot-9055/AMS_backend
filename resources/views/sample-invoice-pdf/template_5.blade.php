<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lora:ital,wght@0,400..700;1,400..700&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Lora:ital,wght@0,400..700;1,400..700&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Roboto+Condensed:ital,wght@0,100..900;1,100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <title>PDF Document</title>
    <style>
      @page {
        margin: 0;
        padding: 0;
        /* Reset all margins */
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

      .clr--white {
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

      .w-50 {
        width: 50%;
      }

      .w-48 {
        width: 48%;
      }

      .w-47 {
        width: 45%;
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

      .pdf-container {
        width: 100%;
        padding: 10px;
        max-width: 800px;
        margin: 0 auto !important;
      }

      .bill--tbl .header-cell {
        color: #0D54BF;
      }

      .w-100 {
        width: 100%;
      }

      .tbl-spacing-left {
        width: 30px;
      }

      .tbl-spacing-right {
        width: 30px;
      }

      .float-right {
        float: right;
      }

      .float-left {
        float: left;
      }

      .w-30 {
        width: 30%;
      }

      .__bills-tbl-left {
        padding: 0 5px;
      }

      /*=============================
             Company Logo styles
        ================================*/
      .company-logo-tbl .company-logo--default {
        width: 110px;
        height: 50px;
      }

      .company-logo-tbl .company-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
      }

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
        padding: 10px 30px 33px 40px;
        transform: translatex(0px);
        /* z-index: -1; */
        position: relative;
      }

      .company--info-left--bg {
        background-color: #EEF5FF;
        border-bottom-right-radius: 82px;
        padding: 10px 250px 60px 30px;
        width: 100%;
      }

      .info--label {
        font-size: 12px;
        line-height: 16px;
        font-weight: 600;
        color: #000000;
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
        width: 320px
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

      .invoice--label {
        padding: 2px 9px;
        font-size: 10px;
        line-height: 12px;
        font-weight: bold;
        border-radius: 5px;
        text-transform: capitalize;
        border: 1pt solid #000;
        color: #000;
        text-align: center;
        outline: none;
      }

      .invoice--title-spacing {
        height: 10px;
      }

      .invoice--info-label {
        font-size: 10px;
        font-weight: 600;
        line-height: 14px;
        width: 60px;
        width: 29%;
      }

      .invoice--info-colon {
        width: 10%;
        text-align: center;
      }

      .invoice--info-value,
      .invoice--info-colon {
        font-size: 10px;
        line-height: 14px;
        font-weight: 400;
      }

      .invoice-spacing {
        height: 3px;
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

      .client-desc {
        max-width: 330px;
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
        /* Ensures content stays within the rounded corners */
      }

      .items--tbl thead tr:first-child th:first-child {
        border-top-left-radius: 10px;
      }

      .items--tbl thead tr:first-child th:last-child {
        border-top-right-radius: 10px;
      }

      .items--tbl>tbody>tr:nth-of-type(odd)>td>table {
        background-color: #fff;
      }

      .items--tbl>tbody>tr:nth-of-type(even)>td>table {
        background-color: #F2F2F2;
      }

      .items--tbl th {
        font-size: 10px;
        line-height: 14px;
        vertical-align: middle;
        padding: 8px 0;
        background-color: #0D54BF;
        font-weight: 600;
      }

      .items--tbl th p {
        line-height: 12px;
        margin: 0;
        padding: 0;
      }

      .items--tbl td span {
        font-size: 8px;
        margin: 0;
        padding: 4px 0;
        font-weight: 400
      }

      .items--tbl td {
        vertical-align: top;
        font-size: 10px;
        line-height: 14px;
        font-weight: 400;
      }

      .items--tbl thead tr:first-child th:first-child,
      .items--tbl tbody tr .item--name {
        padding-left: 10px;
      }

      .items--tbl thead tr:first-child th:last-child,
      .items--tbl tbody tr .item--amount {
        padding-right: 10px;
      }

      .items--tbl th:nth-child(1),
      .discount--tbl .item--count {
        width: 5%;
      }

      .items--tbl th:nth-child(2),
      .items--tbl .item--name {
        width: 50%;
      }

      .items--tbl th:nth-child(3),
      .items--tbl .item--qty {
        width: 10%;
      }

      .items--tb th:nth-child(4),
      .items--tb .item--rate {
        width: 13%;
      }

      .items--tb th:nth-child(5),
      .items--tb .item--amount {
        width: 15%;
        word-break: break-word;
      }

      /* Item table styles with discount case*/
      .discount--tbl th:nth-child(1),
      .discount--tbl .item--count {
        width: 5%;
      }

      .discount--tbl th:nth-child(2),
      .discount--tbl .item--name {
        width: 45%;
      }

      .discount--tbl .item--name p {
        padding: 0;
        margin: 0;
        line-height: 10px;
      }

      .discount--tbl th:nth-child(3),
      .discount--tbl .item--qty {
        width: 10%;
      }

      .discount--tbl th:nth-child(4),
      .discount--tbl .item--discount {
        width: 12%;
      }

      .discount--tbl th:nth-child(5),
      .discount--tbl .item--rate {
        width: 13%;
      }

      .discount--tbl th:nth-child(6),
      .discount--tbl .item--amount {
        width: 15%;
        word-break: break-word;
      }
      .balance--outer{
        height: 39px;
        background-color:#0061DD;
        color:#fff;
        border-bottom-left-radius: 10px; 
        border-bottom-right-radius: 10px;
        overflow: hidden
      }
      .balance--outer table{
        height:39px;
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
        text-align: right;
      }

      .invoice--summary-separator {
        text-align: center;
        width: 10px;
      }

      .invoice--summary-value {
        text-align: right;
        font-size: 10px;
        line-height: 20px;
        font-weight: 400;
        font-family: "IBM Plex Sans", sans-serif;
        width: 35%;
        padding-right: 10px;
      }

      .items--subtotal-td {
        width: 45%;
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
      /* =============================
            Footer table styles
        ================================*/
        footer{
           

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
          transform: translate(0px, 155px);
         
        }
        .footer-right--bg {
          border-top-left-radius: 62px;
          transform: translate(-15px, 2px);
          background-color: #eef5ff;
          position: absolute;
          right:0px;
          bottom:3px;
          height:75px;
          width:460px;
          z-index: 1;
      
        }
        .footer-right--bg p {
          padding:40px 35px 5px 0;
        }
        .footer--terms-main {
          width: 45%;
          position: relative;
        }
        .page--counts-main {
          width: 55%;
          position: relative;
        }
        .border{
          border: 2px solid red !important;
        }
        .bg{
          background-color: blue !important;
        }
    </style>
  </head>
  <body>
    <div class="pdf-container m-0 p-0">
      <!-- Content section -->
      <table class="w-100 m-0 p-0" cellpadding="0" cellspacing="0">
        <tbody>
          <tr>
            <td colspan="3">
              <div class="company--info-left--bg">
                <table class="w-100" cellpadding="0" cellspacing="0">
                  <tbody>
                    <tr>
                      <td class="top-header--space"></td>
                    </tr>
                    <tr>
                      <td>
                        <table class="w-100 company-logo-tbl" cellspacing="0" cellpadding="0">
                          <tbody>
                            <tr>
                              <td class="company-logo company-logo--default">
                                <img  width="150" height="60" style="width: 150px;height: 60px"  src="{{ $base64 }}" alt="Company Logo">
                              </td>
                              <td>
                                <h2 class="company-title vertical--middle"> CMP </h2>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </td>
            <td class="vertical--top">
              <div class="company--info--bg">
                <table class="w-100 company--info" cellspacing="0" cellpadding="0">
                  <tbody>
                    <tr>
                      <td class="company--info-left">
                        <table class="w-100" cellspacing="0" cellpadding="0">
                          <tbody>
                            <tr>
                              <td class=" info--label p-0 ">Cell:</td>
                              <td class="info--value">+1 552 648564</td>
                            </tr>
                            <tr>
                              <td class="info--space"></td>
                            </tr>
                            <tr>
                              <td class="info--label">Office:</td>
                              <td class="info--value">+1 615 4780598</td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                      <td class="company--info-space"></td>
                      <td class="company--info-right">
                        <table class="w-100" cellspacing="0" cellpadding="0">
                          <tbody>
                            <tr>
                              <td class="info--label">LIC No.:</td>
                              <td class="info--value">+1 552 648564</td>
                            </tr>
                            <tr>
                              <td class="info--space"></td>
                            </tr>
                            <tr>
                              <td class="info--label">Address:</td>
                              <td class="info--value">15580 Ashwood Drive, Los Angeles, CA 90007.</td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      <table class="w-100" cellpadding="0" cellspacing="0">
        <tr>
          <td class="tbl-spacing-left"></td>
          <td class="w-96">
            <table class="w-100 invoice--tbl" cellpadding="0" cellspacing="0">
              <tr>
                <td class="w-47"></td>
                <td class="w-20">
                  <table class="w-100" cellpadding="0" cellspacing="0">
                    <tr>
                      <td class="invoice--info-label">
                        <h2 class="invoice--title"> INVOICE</h2>
                      </td>
                      <td class="invoice--info-colon text-center"></td>
                      <td class="invoice--info-value text-right">
                        <div style="width:70px;margin-left:auto;">
                          <p class="invoice--label text-center">Draft</p>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="invoice--title-spacing"></td>
                    </tr>
                    <tr>
                      <td class="invoice--info-label">Invoice Date</td>
                      <td class="invoice--info-colon text-center">:</td>
                      <td class="invoice--info-value text-right">Nov 26, 2024</td>
                    </tr>
                    <tr>
                      <td class="invoice-spacing"></td>
                    </tr>
                    <tr>
                      <td class="invoice--info-label">Terms</td>
                      <td class="invoice--info-colon text-center">:</td>
                      <td class="invoice--info-value text-right">Terms Due on Receipt</td>
                    </tr>
                    <tr>
                      <td class="invoice-spacing"></td>
                    </tr>
                    <tr>
                      <td class="invoice--info-label">Due date</td>
                      <td class="invoice--info-colon text-center">:</td>
                      <td class="invoice--info-value text-right">Dec 12, 2024</td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>
          </td>
          <td class="tbl-spacing-right"></td>
        </tr>
      </table>
      <table class="w-100 customer-tbl" cellpadding="0" cellspacing="0">
        <tr>
          <td class="tbl-spacing-left"></td>
          <td class="__bills-tbl-left w-30">
            <table class="w-100 bills-tbl" cellpadding="0" cellspacing="0">
              <tr>
                <td class="header-cell" colspan="3">Bill to</td>
              </tr>
              <tr>
                <td class="label-cell">Name </td>
                <td class="colon-cell text-center">:</td>
                <td class="cell"> Mrs. Llanfair </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Address</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> 15580 Ashwood Drive, Los Angeles, CA 90007 </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Office</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> +1 712 366 3276 </td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Cell</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> +1 615 478 0598 </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">LIC No.</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> LD G STF 72-012742 </td>
              </tr>
              <tr>
                <td class="td-h-15px"></td>
              </tr>
            </table>
          </td>
          <td class="__bills-tbl-left w-30">
            <table class="w-100 bills-tbl" cellpadding="0" cellspacing="0">
              <tr>
                <td class="header-cell" colspan="3">Ship to</td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Name </td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> Mrs. Llanfair </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Address</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> 15580 Ashwood Drive, Los Angeles, CA 90007 </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Office</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> +1 712 366 3276 </td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">Cell</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> +1 615 478 0598 </td>
              </tr>
              <tr>
                <td class="bills-left--spaces" colspan="3"></td>
              </tr>
              <tr>
                <td class="label-cell vertical--top">LIC No.</td>
                <td class="colon-cell text-center vertical--top">:</td>
                <td class="cell vertical--top"> LD G STF 72-012742 </td>
              </tr>
              <tr>
                <td class="td-h-15px"></td>
              </tr>
            </table>
          </td>
          <!-- End  -->
          <td class="__bills-tbl-main w-30">
            <table class="w-100 bills-tbl-right" cellpadding="0" cellspacing="0">
              <tr>
                <td class="client--td">Dear Client,</td>
              </tr>
              <tr>
                <td class="client--td-spacing"></td>
              </tr>
              <tr>
                <td>
                  <p class="client-desc">Thank you for your business! Please ensure payment is made by the due date to avoid late fees. For any questions or payment assistance, feel free to contact us. Keep this invoice for your tax records.</p>
                </td>
              </tr>
              <tr>
                <td class="client--td-spacing"></td>
              </tr>
              <tr>
                <td> Thanks! </td>
              </tr>
            </table>
          </td>
          <td class="tbl-spacing-right"></td>
        </tr>
        <tr>
          <td class="td-"></td>
        </tr>
      </table>
      <table class="w-100 outer--tbl" cellpadding="0" cellspacing="0">
        <tr>
          <!-- Left spacing column -->
          <td class="tbl-spacing-left"></td>
          <!-- Main content table -->
          <td class="w-100">
            <div class="table-wrapper">
              <table class="items--tbl discount--tbl w-100" cellpadding="0" cellspacing="0">
                <thead>
                  <tr>
                    <th class="clr--white text-center vertical--middle">
                      <p class="text-left p-0 m-0">#</p>
                    </th>
                    <th class="clr--white vertical--middle">
                      <p class="text-left p-0 m-0">Service</p>
                    </th>
                    <th class="clr--white vertical--middle">
                      <p class="text-left p-0 m-0">Quantity</p>
                    </th>
                    <th class="clr--white vertical--middle">
                      <p class="text-right p-0 m-0">Discount</p>
                    </th>
                    <th class="clr--white vertical--middle">
                      <p class="text-right p-0 m-0">Rate</p>
                    </th>
                    <th class="clr--white vertical--middle">
                      <p class="text-right p-0 m-0 vertical--middle">Amount</p>
                    </th>
                  </tr>
                </thead>
                <tr>
                  <td colspan="6">
                    <table class="w-100" cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="height: 5px;"></td>
                      </tr>
                      <tr>
                        <td class="item--count vertical--top text-center">
                          <p class="text-center"> 1
                          <p>
                        </td>
                        <td class="item--name vertical--middle p-0 m-0">
                          <p>Business Consulting <br>
                            <span>Expert advice to improve business operations and strategy.</span>
                          </p>
                        </td>
                        <td class="item--qty text-left vertical--middle p-0"> 10 <p class="m-0 p-0 item--qty-unit" style="line-height:9px;">piece(s)</p>
                        </td>
                        <td class="item--discount text-right vertical--middle">12%</td>
                        <td class="item--rate vertical--middle text-right">$1000</td>
                        <td class="item--amount text-right vertical--middle">$100000</td>
                      </tr>
                      <tr>
                        <td style="height: 6px;" colspan="6"></td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </div>
          </td>
          <!-- Right spacing column -->
          <td class="tbl-spacing-right"></td>
        </tr>
      </table>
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
                      <td class="d-block" style="padding-left: 30px !important;"  >
                        <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0">
                          <tr  style="padding-left: 20px !important;">
                            <td class="total-items-label">Items in total </td>
                            <td class="text-center total-items-colon ">: </td>
                            <td class="total-items-value ">18 </td>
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
                                  <td class="invoice--summary-value">$1000.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <tr>
                            <td>
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td class="invoice--summary-label text-right">Sales tax (4%)</td>
                                  <td class="invoice--summary-separator">: </td>
                                  <td class="invoice--summary-value">$30.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <tr>
                            <td>
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td class="invoice--summary-label text-right"> Discount </td>
                                  <td class="invoice--summary-separator">: </td>
                                  <td class="invoice--summary-value  danger--value"> (-)30.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <tr>
                            <td>
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td class="invoice--summary-label text-right"> Adjustments </td>
                                  <td class="invoice--summary-separator">: </td>
                                  <td class="invoice--summary-value ">$30.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <tr>
                            <td>
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td class="invoice--summary-label text-right">Shipping & Handling</td>
                                  <td class="invoice--summary-separator">: </td>
                                  <td class="invoice--summary-value ">$30.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <tr>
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
                                  <td class="invoice--summary-value ">$1050.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <!-- <tr><td style="height:5px"></td></tr> -->
                          <tr>
                            <td>
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td class="invoice--summary-label text-right">Payment made</td>
                                  <td class="invoice--summary-separator">: </td>
                                  <td class="invoice--summary-value ">$500.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <tr>
                            <td>
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td class="invoice--summary-label text-right">Credit Applied</td>
                                  <td class="invoice--summary-separator">: </td>
                                  <td class="invoice--summary-value ">$500.00</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                          <!-- <tr><td style="height:7px"></td></tr> -->
                          <tr>
                            <td class="w-100 p-0 m-0">
                              <table class="w-100" cellpadding="0" cellspacing="0">
                                <tr>
                                  <td style="height:5px;"></td>
                                </tr>
                                <tr>
                                  <td class="w-100 p-0 m-0 balance-due--td">
                                  <div class="balance--outer">
                                    <table class="w-100 balance-due--tbl m-0 p-0" cellpadding="0" cellspacing="0" >
                                      <tr>
                                        <td class="invoice--summary-label text-right p-0 m-0"   style="height:100%;"> Balance Due </td>
                                        <td class="invoice--summary-separator p-0 m-0"> :</td>
                                        <td class="invoice--summary-value"> $19,995,005,500.00 </td>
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
      </table>
      <table class="w-100 terms--tbl" cellpadding="0" cellspacing="0">
        <tr>
          <td class="td-height-15px"></td>
        </tr>
        <tr>
          <td class="tbl-spacing-left"></td>
          <td class="w-96">
            <table class="w-96 terms--tbl" cellpadding="0" cellspacing="0">
              <tr>
              <td class="tbl-spacing-left"></td>
                <td class="terms--heading">Terms & conditions</td>
              </tr>
              <tr>
              <td class="tbl-spacing-left"></td>
                <td style="padding-left: 10px; ">
                  <ul  class="terms--listing" style="padding-left: 0px; ">
                    <li style="font-size: 12px;color: #161616;">Payment is due within [X] days of the invoice date. Late payments may incur a [X]% interest charge per month.</li>
                    <li style="font-size: 12px;color: #161616;">Any disputes regarding this invoice must be submitted in writing within [X] days of receipt.</li>
                    <li style="font-size: 12px;color: #161616;">All applicable taxes and fees are the responsibility of the client unless otherwise stated.</li>
                  </ul>
                </td>
              </tr>
            </table>
          </td>
          <td class="tbl-spacing-right"></td>
        </tr>
        <tr>
          <td style="height: 17px;"></td>
        </tr>
      </table>
      <!-- <footer class="footer">
            <table class="w-100" cellpadding="0" cellspacing="0">
              <tr>
              <td class="footer--terms-main">
                <div class="footer-left--bg">
                  <table class="w-100" cellpadding="0" cellspacing="0">
                    <tr>
                      <td>
                        <p >* Terms & conditions applied</p>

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
                        <p class="text-right">Page 1 of 2</p>
              </td>
            </div>
              </tr>
              </td>
              </tr>
            </table>
      </footer> -->
  </body>
</html>