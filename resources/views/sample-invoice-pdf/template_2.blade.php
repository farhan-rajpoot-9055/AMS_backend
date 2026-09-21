<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;1,100;1,200;1,300;1,400;1,500;1,600;1,700&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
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
        .pdf-container {
            width: 100%;
            margin: 0 auto;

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
            border-radius: 5px;
            margin-left: 20px;
            display: inline-block;
            text-transform: capitalize;
            /* border: 1pt solid #000; */
            color: #000;
            outline: none;
            /*vertical-align: text-bottom;*/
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
            width: 110px;
            height: 50px;

        }

        .company-logo img {

            width: 100%;
            height: 100%;
            object-fit: contain;

        }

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
            width:40px !important;
            clear:both;
        }

        .colon-cell {
            text-align: center;
            font-size: 10px !important;
            line-height:14px !important;
            text-align: center;
            width: 10px !important;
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
            padding-right:10px !important;
        }
        .invoice--summary-separator {
            width: 10%;
            text-align: center;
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
            /* border-color: #e4f0e6; */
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
            margin:0;
            list-style:none;

        }
        .terms--listing li{
            margin-bottom:3px;
            font-size: 10px;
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
            background-color: #000 !important;
        }
        .listing--table th p{
            line-height:12px !important;
            margin:0 !important;
            padding:0 !important;
        }
        .listing--table th:first-child,
        .listing--table .item--name{
            padding-left:10px !important;
        }
        .listing--table th:nth-child(2),
        .listing--table .item--qty
        {

        }
        .listing--table th:nth-child(3),
        .listing--table .item--rate
        {

        }
        .listing--table th:nth-child(4){
            padding-right:8px !important;
            margin:0 !important;
        }
        .listing--table .item--amount
        {

            white-space: normal; /* Allows line wrapping */
            word-wrap: break-word; /
        text-align:right;
            width:10%;
            padding-right:6px !important;
        }
        .listing--table .item--rate{
            text-align:right !important;
            padding:0 !important;
            margin:0 !important;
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
        .discount--tbl .item--name{
            width:50% !important;
        }
        .item--name p{
            padding:0 !important;
            margin:0  !important;
            line-height:10px

        }
        .discount--tbl th:nth-child(2),
        .discount--tbl .item--qty{
            width:10% !important;
        }
        .discount--tbl th:nth-child(3),
        .discount--tbl .item--discount{
            width:12% !important;
        }
        .discount--tbl th:nth-child(4),
        .discount--tbl .item--rate{
            width:13% !important;
        }
        .discount--tbl th:nth-child(5),
        .discount--tbl .item--amount{
            width:15% !important;;

            word-break:break-word;
        }
        .discount--tbl th:nth-child(5),
        .discount--tbl .item--amount{
            padding-right:8px !important;
        }
        .discount--tbl td:nth-child(5) span{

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
            width: 45%;
        }
        .balance-due--tbl td{
            font-size:12px !important;
            line-height:14px !important;
            vertical-align:middle;
        }
        .item--qty-unit{
            line-height:10px
        }
        .status--paid {
            background-color: #e4f0e6;
            color: #1f5927;
        }
    </style>
</head>

<body>
<div class="pdf-container">
    <!-- Header section -->
    <div class="header-main clearfix" >
        <div class="header-main-left" >
            <div class="header-left-top" >
                <h1 style="text-indent: 0pt;text-align:left;margin: 0!important;">Invoice</h1>
                <span style="vertical-align: middle" class="invoice--label status--paid Paid">Paid</span>
            </div>
            <p class="header-invoice clearfix"
               style="margin-top:0 !important;padding-top:0 !importantfont-size: 16px;line-height:14px;margin-bottom:6px!important;padding-bottom:0 !important">
                No. <span class="s2"></span>00024 </p>
            <!-- header invoice details -->
            <div class="header-invoice-details" >
                <table class="w-100" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0 " style="white-space: nowrap !important;"><strong>Invoice Date</strong></td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0"> Nov 26, 2024  </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0 "><strong>Terms</strong> </td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0"> Terms Due on Receipt </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0"><strong>Order No.</strong> </td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0"> Ord-00001 </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0"><strong>Sale Rep</strong> </td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0"> John Doe </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-invoice--first p-0 m-0"> <strong>Due date</strong></td>
                        <td class="invoice-tbl--data td-invoice--second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-invoice--third p-0 m-0"> Dec 12, 2024 </td>
                    </tr>
                </table>
            </div>
        </div>
        <!-- Ending the header main left -->
        <div class="header-main-right ">
            <div class="header-right-top">
                <table class="w-100" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="company-logo " style="minwidth: 200px !important;">
                            <img width="170" height="60" style="width: 170px;height: 60px" src="{{ $base64 }}" alt="Company Logo" ></td>
                        <td>
                            <h2 style="text-align: left;font-size: 17px;font-weight: bold;vertical-align: middle;">
                                Waelchi Bayer
                            </h2>
                        </td>
                    </tr>
                </table>


            </div>
            <!-- header invoice details -->
            <div class="header-invoice-details" >
                <table class="w-100" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="invoice-tbl--data td-width-first p-0 m-0"><strong>Office</strong></td>
                        <td class="invoice-tbl--data td-width-second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-width-third p-0 m-0"> +1 552 648564 </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-width-first p-0 m-0" > <strong>Cell</strong></td>
                        <td class="invoice-tbl--data td-width-second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-width-third p-0 m-0" >  +1 615 4780598 </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-width-first p-0 m-0"> <strong>LIC No.</strong></td>
                        <td class="invoice-tbl--data td-width-second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-width-third p-0 m-0">LD Q STF 90-006742  </td>
                    </tr>
                    <tr>
                        <td class="invoice-tbl--data td-width-first p-0 m-0"> <strong>Address.</strong></td>
                        <td class="invoice-tbl--data td-width-second p-0 m-0">:</td>
                        <td class="invoice-tbl--data td-width-third p-0 m-0" style="line-height:14px">
                            15580 Ashwood Drive, Los Angeles, CA 90007.15580 Ashwood Drive, Los Angeles, CA 90007.
                        </td>
                    </tr>

                </table>
            </div>
        </div>
    </div>
    <!-- Content section -->
    <div class="content" >
        <div class="__billing-details--sec clearfix">
            <!-- Bill to Table -->
            <div class="__bills-tbl-left">


                <table class="table">
                    <tr>
                        <td class="header-cell m-0 p-0"><strong>Bill to</strong></td>
                    </tr>
                    <tr>
                        <td class="label-cell m-0 p-0"><strong>Company </strong></td>
                        <td class="colon-cell" >:</td>
                        <td class="cell" style="padding-bottom:0;background-color: #fff;">
                            Jakubowski LLC

                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell m-0 p-0"><strong>Name</strong></td>
                        <td class="colon-cell" >:</td>
                        <td class="cell" style="padding-bottom:0;background-color: #fff;">
                            Mrs. Llanfair
                        </td>
                    </tr>
                    <tr class="address-row">
                        <td class="label-cell m-0 p-0 invoice-tbl--data td-width-first" style="padding-bottom: 0;"><strong>Address</strong></td>
                        <td class="colon-cell" >:</td>
                        <td class="cell " style="line-height: 12px">
                            15580 Ashwood Drive, Los<br> Angeles, CA 9000715580...
                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell m-0 p-0"><strong>Cell</strong></td>
                        <td class="colon-cell" >:</td>
                        <td class="cell">
                            +1 615 478 0598
                        </td>
                    </tr>
                    <tr>
                        <td style="height: 15px;"></td>
                    </tr>
                </table>
            </div>
            <!-- Ship to Table -->
            <div class="__bills-tbl-right">
                <table class="table">
                    <tr>
                        <td class="header-cell m-0 p-0"><strong>Ship to</strong></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="label-cell m-0 p-0"><strong>Company </strong></td>
                        <td class="colon-cell" >:</td>
                        <td class="cell" style="padding-bottom:0;background-color: #fff;">
                            Jakubowski LLC

                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell m-0 p-0"><strong>Name</strong></td>
                        <td class="colon-cell">:</td>
                        <td class="cell" style="padding-bottom:0;background-color: #fff;">Mr. Lacchubakaabraa</td>
                    </tr>
                    <tr class="address-row">
                        <td class="label-cell m-0 p-0" style="padding-bottom: 0;">
                            <strong>
                                Address
                            </strong>

                        </td>
                        <td class="colon-cell" style="padding-bottom: 0;">:</td>
                        <td class="cell" style="padding-bottom: 0;line-height: 12px">
                            2641 S. Hill Street,<br>
                            Los Angeles, CA 90007
                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell m-0 p-0">
                            <strong>
                                Cell
                            </strong>

                        </td>
                        <td class="colon-cell">:</td>
                        <td class="cell">
                            +1 156 874 8905
                        </td>
                    </tr>
                    <tr>
                        <td style="height: 15px;"></td>
                    </tr>

                </table>

            </div>


        </div>

        <table class='listing--table discount--tbl w-100' cellpadding="0" cellspacing="0">
            <thead>
            <tr>
                <th class="clr--whie">
                    <p class="text-left">Item Name</p>
                </th>
                <th class="clr--whie">

                    <p class="text-left ">Quantity</p>
                </th>
                <th  class="clr--whie"  style="padding-right: 10px !important" >
                    <p  class="text-right">Discount</p>
                </th>
                <th class="clr--whie" style="padding-right: 5px !important">
                    <p class="text-right">Rate</p>
                </th>
                <!-- style="padding-right: 10px;text-indent: 0;text-align: right;color: #fff;margin:0 !important;padding:8px 10px 8px 0;line-height:12px" -->
                <th class="clr--whie">
                    <p  style="padding-right: 8px !important" class="text-right">Amount
                    </p>
                </th>
            </tr>
            </thead>
            <tr>
                <td style="border-bottom: 2px solid red;" colspan="5">
                    <table style="width: 100%;border-bottom: 1px solid #E4E4E4;" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="height: 5px;"></td>
                        </tr>
                        <tr>
                            <td class="item--name">
                                <p> Business Consulting<br>
                                    <span>Expert
                                advice to improve business operations and strategy.
                                </span>
                                </p>
                            </td>
                            <td style="padding-left: 3px !important" class="item--qty text-left vertical--middle">
                                10
                                <p  class="m-0 item--qty-unit">piece(s)</p>
                            </td>
                            <td class="item--discount text-right vertical--middle">
                                12%
                            </td>
                            <td class="item--rate vertical--middle text-right">
                                $1000
                            </td>
                            <td style="padding-right: 10px !important" class="item--amount text-right vertical--middle">
                                $100000
                            </td>
                        </tr>
                        <tr>
                            <td style="height: 6px;" colspan="5"></td>
                        </tr>
                    </table>
                </td>



            </tr>

        </table>
        <table class="w-100" cellpadding="0" cellspacing="0">
            <tr>
                <td class="vertical--top items--total-td" >
                    <table class="w-100" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="height:5px;"></td>
                        </tr>
                        <tr>
                            <td class="d-block p-0 m-0">
                                <table class="w-100 items--total-tbl" cellpadding="0" cellspacing="0" >
                                    <tr>
                                        <td style="width:66px !important;backgroud-color:red!important;">Items in total </td>
                                        <td class="text-center" style="width:10px !important;">: </td>
                                        <td >18 </td>
                                    </tr>
                                </table>
                            </td>

                        </tr>

                    </table>
                </td>
                <td colspan="1" ></td>
                <td class="vertical--top items--subtotal-td p-0 m-0" >
                    <table style="border-collapse: collapse;width: 100%;" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="height: 5px;"></td>
                        </tr>
                        <tr>
                            <td class="p-0 m-0">
                                <table cellpadding="0" cellspacing="0" class="botton-table w-100 p-0 m-0">
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Subtotal</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  style="padding-right: 15px !important;"  class="invoice--summary-value">$1000.00</td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
                                    <!-- <tr>
                                       <td style="height: 5px;"></td>
                                   </tr> -->
                                    <tr>
                                        <td>
                                            <?php //dd('gere'); ?>
                                            <table  class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Sales tax (4%)</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value">$30.00</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <?php //dd('gere'); ?>
                                            <table  class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Discount</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value  danger--value">(-)30.00</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <?php //dd('gere'); ?>
                                            <table  class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Adjustments</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value ">$30.00</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                    <!-- <tr>
                                        <td style="height: 5px;"></td>
                                    </tr> -->
                                    <tr>
                                        <td>
                                            <table  class="w-100" cellpadding="0" cellspacing="0" >
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Shipping & Handling</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value ">$30.00</td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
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
                                        <td>
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td style="height: 5px;">

                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Total</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value ">$1050.00</td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
                                    <!-- <tr>
                                        <td style="height:5px"></td>
                                    </tr> -->
                                    <tr>
                                        <td>
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Payment made</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value ">$500.00</td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
                                    <tr>
                                        <td>
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td  class="invoice--summary-label text-right"><strong>Credit Applied</strong></td>
                                                    <td  class="invoice--summary-separator">: </td>
                                                    <td  class="invoice--summary-value ">$500.00</td>
                                                </tr>
                                            </table>
                                        </td>

                                    </tr>
                                    <!-- <tr>
                                        <td style="height:7px"></td>
                                    </tr> -->
                                    <tr>
                                        <td class="w-100 p-0 m-0">
                                            <table class="w-100" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td style="height:5px;">
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="w-100 p-0 m-0 "  style="background-color:#0061DD !important;height:39px!important;color:#fff;">
                                                        <table class="w-100 balance-due--tbl m-0 p-0" cellpadding="0" cellspacing="0"  >
                                                            <tr >
                                                                <td class="invoice--summary-label text-right p-0 m-0">
                                                                    <strong>Balance Due</strong></td>
                                                                <td class="invoice--summary-separator p-0 m-0" >:</td>
                                                                <td class="invoice--summary-value"  >$19,995,005,500.00</td>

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
        {{--<div class="bill_summary clearfix" >--}}
        {{--<div style="width: 25%;float: left">--}}

        {{--</div>--}}
        {{--<div style="width: 55%;float:right;">--}}
        {{--<div>--}}

        {{--</div>--}}
        {{--</div>--}}
        {{--</div>--}}
        <table class="w-100" cellpadding="0" cellspacing="0" >
            <tr>
                <td style="font-size: 10px;color: #161616;font-weight:600;"><strong>Notes</strong></td>
            </tr>
            <tr>
                <td style="height:5px"></td>
            </tr>
            <tr>
                <td style="font-size: 10px;color: #161616;font-weight:400;">Hello!</td>
            </tr>
            <tr>
                <td style="height:5px"></td>
            </tr>
            <tr>
                <td style="font-size: 10px;color: #161616;font-weight:400;"><span style="line-height:1;padding: 5px 0;font-size:8pt;width:10%;word-break:break-all;">
                    Thank you for your business! Please ensure payment is made by the due date to avoid late fees. For any questions or payment assistance, feel free to contact us.
Keep this invoice for your tax records.
                </span></td>
            </tr>
            <tr>
                <td style="height:5px"></td>
            </tr>
            <tr>
                <td style="font-size: 10px;color: #161616;font-weight:400;">Thanks!</td>
            </tr>
            <tr>
                <td style="height:5px;"></td>
            </tr>
        </table>
        <table class="w-100" cellpadding="0" cellspacing="0">
            <tr>
                <td style="font-size: 10px;color: #161616;font-weight:600;"><strong>Terms & conditions</strong></td>
            </tr>
            <tr>
                <td style="height:5px;"></td>
            </tr>
            <tr>
                <td>
                    <ul style="padding: 0;margin: 0;llist-style-type: none !important;" class="terms--listing">
                        <li style="font-size: 12px;color: #161616;">Payment is due within [X] days of the invoice date. Late payments may incur a [X]% interest charge per month.</li>
                        <li style="font-size: 12px;color: #161616;">Any disputes regarding this invoice must be submitted in writing within [X] days of receipt.</li>
                        <li style="font-size: 12px;color: #161616;">All applicable taxes and fees are the responsibility of the client unless otherwise stated.</li>
                    </ul>
                </td>
            </tr>
            <tr>
                <td style="height: 17px;"></td>
            </tr>

        </table>
    </div>

</div>
</body>

</html>