<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> INV-00024</title>
    <style>
        *{
            /*font-family: "Roboto";*/
            margin: 5px 0;

            /* padding-left:50px; */
            /* padding-right:15px; */
        }
        .pdf-text-wrap {
            display: block;
            width: 100%;  /* Or a specific width */
            white-space: normal;
            word-break: break-word;
            overflow-wrap: break-word;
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
    <tr style="width: 100%;">
        <td style="width: 50%;vertical-align: top;">
            <img style="max-height: 70px;" src="{{ $base64 }}">
        </td>
        <td style="width: 50%;text-align:right;vertical-align: top;">
            <div style="height: 80pt;">
                <table style="width:100%;vertical-align: top;margin-bottom:20px;">
                    <tr style="font-weight: 700">
                        <td colspan="2" align="right" valign="top" style="margin:0;padding:0;font-size: 10pt;line-height: 10pt;color: #000000;">
                            <b style="text-align: right; width: 100%;line-height: 11px;">Waelchi Bayer </b> <br>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="text-align:right;padding:0; font-size: 8pt;line-height: 11pt;color: #000000;">

                        </td>
                        <td align="right" valign="top" style="margin:0;width:170px;padding:0; font-size: 8pt;line-height: 11pt;text-align: right;color: #000000;">
                            15580 Ashwood Drive,<br>
                            Los Angeles, CA 90007.Los Angeles, CA 90007.
                            United States<br>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">

                        </td>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 11pt;color: #000000;">+1 615 4780598</td>
                    </tr>
                    <tr>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">
                        </td>
                        <td align="right" valign="top" style="padding:0; font-size: 8pt;line-height: 8pt;color: #000000;">LD Q STF 90-006742</td>
                    </tr>

                </table>
            </div>
        </td>
    </tr>

</table>
<table style="width: 100%;">
    <tr style="width: 100%;">
        <td colspan="2" style="border:1px solid ;position: relative;">
            <p style="width:150px;height:35px;line-height:17pt;color:#000;font-size:15pt;position: absolute;top:-17px;text-transform: uppercase;left:35%;background-color:#FFF;text-align: left;margin-bottom:10px;padding-left: 10px;font-weight: 700">Invoice <span style="font-size: 10pt;line-height:12pt;padding: 2px 10px 4px 10px;text-transform: capitalize;position: absolute;top:-4px;right: 10px;background-color:#000;color:#FFF;font-weight:700">Paid</span></p>
        </td>
    </tr>
</table>
<table style="margin-top:20px;width: 100%;table-layout:fixed;word-wrap: break-word">
    <tr>
        <td style="font-size: 8pt;border-right:1px solid #E9E9E9;padding: 0 10px 0 0;width: 33.33%;">
            <table>
                <tr><td colspan="2"><b>Bill To</b></td></tr>
                <tr><td colspan="2" style="font-size: 8pt"><b> Jakubowski LLC</b></td></tr>
                <tr><td colspan="2" style="font-size: 8pt;">Mrs. Llanfair</td></tr>
                <tr><td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;">15580 Ashwood Drive,</td></tr>
                <tr><td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;"> Los Angeles, CA 9000715580</td></tr>
                <tr><td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;">+1 615 4780598</td></tr>
            </table>
        </td>
        <td style="font-size: 8pt;border-right:1px solid #E9E9E9;padding: 0 10px 0 0;width: 33.33%;">
            <table>
                <tr><td colspan="2"><b>Ship To</b></td></tr>
                <tr><td colspan="2" style="font-size: 8pt"><b> Jakubowski LLC</b></td></tr>
                <tr><td colspan="2" style="font-size: 8pt;">Mrs. Llanfair</td></tr>
                <tr><td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;">2641 S. Hill Street,</td></tr>
                <tr><td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;"> Los Angeles, CA 90007</td></tr>
                <tr><td valign="top" style="padding:0 0 0 2px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;">+1 156 874 8905</td></tr>
            </table>
        </td>
        <td valign="top" style=" font-size: 10pt;padding: 0 10px 0 10px;width: 33.33%;">
            <table>
                <tr><td><b style="font-size: 8pt;padding-left: 33px;">Details</b></td></tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Invoice No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0;">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">INV-00024</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Invoice Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;"> 	July 26, 2024 </td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;"> Order No.&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Ord-000001</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Due Date&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;"> 	Aug 31, 2024 </td>

                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Sales Rep&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">John</td>
                </tr>
                <tr>
                    <td valign="top" style="width:80px;padding:0; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Terms&nbsp;&nbsp;&nbsp; <p valign="top" style="text-align: right;margin-top:-2px;line-height:0">:</p> </td>
                    <td valign="top" style="width: 140px;padding:0 0 0 10px; font-size: 8pt;line-height: 8pt;color: #000000;margin-top:0;text-align: right;">Terms Due on Receipt</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</table>

<table id="table_lsiting" style="width:100%;border-collapse: separate;border-spacing:0;margin-top: 10px;">
    <thead>
    <tr >
        <th style="text-align: left; font-size:12px;padding: 5px">Items</th>
        <th style="text-align: right;font-size:12px;padding: 5px">Qty</th>
        <th style="text-align: right;font-size:12px;padding: 5px">Price</th>
        <th style="text-align: right;font-size:12px;padding: 5px">Discount</th>
        <th style="text-align: right;font-size:12px;padding: 5px">Amount</th>
    </tr>
    </thead>
    <tr>
        <td style="font-size:10px">Business Consulting <br>
            Expert advice to improve business operations and strategy.</td>
        <td style="text-align: right;font-size:11px;line-height: 7pt;">
            <div>
                10
            </div>
            <span style="color: #7f7f7f; font-size: 11px;font-size:10px">piece</span>
        </td>
        <td style="text-align:right;font-size:11px;line-height: 11pt;">$100.00</td>
        <td style="text-align: right;font-size:11px;line-height: 11pt;">$20.00</td>
        <td style="text-align: right;font-size:11px;line-height: 11pt;">$1000.00</td>
    </tr>

</table>
<table style="width: 100%;border-top:1px solid #000;margin-top: 0;">
    <tr>
        <td>
            <table style="width: 100%;margin-top: 0;">
                <tr>
                    <td style="width:14%;line-height:0.5;padding: 10px 0;font-size:8pt;margin-bottom:0;padding-bottom:0"><b>Total Items: 1</b></td>
                    <td style="width:6%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:center;margin-bottom:0;padding-bottom:0"><b>Total Quantity: </b></td>
                    <td style="width:7%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right"> <b>10</b></td>
                    <td style="width:20%;line-height:0.5;padding: 10px 0;font-size:8pt;text-align:right;margin-bottom:0;padding-bottom:0;"> <b>Sub Total</b></td>
                    <td  style="width:7%;;line-height:0.5;padding: 10px 0;text-align:right;margin-bottom:0;padding-bottom:0;font-size:9pt">$1000.00</td>
            </table>
    </tr>
    </td>
    </tr>
</table>
<table style="width: 100%;">
    <tr valign="top">
        <table style="width: 100%;">
            <td style="line-height:1;padding: 5px 0;font-size:8pt;width:65%;">
                <b style="padding-bottom:5px;display:inline-block;">Notes</b> <br>
                <span style="line-height:1;padding: 5px 0;font-size:8pt;width:10%;word-break:break-all;">
                   Thank you for your business! Please ensure payment is made by the due date to avoid late fees. For any questions or payment assistance, feel free to contact us. Keep this invoice for your tax records.
                </span><br><br>
                <b style="padding-bottom:5px;display:inline-block;">TERMS & CONDITIONS</b> <br>
                <span style="line-height:1;padding: 5px 0;font-size:8pt;width:10%;word-break:break-all;">
                  Payment is due within [X] days of the invoice date. Late payments may incur a [X]% interest charge per month.
                  Any disputes regarding this invoice must be submitted in writing within [X] days of receipt.
                  All applicable taxes and fees are the responsibility of the client unless otherwise stated.
                     </span>
            </td>
            <td valign="top" style="width: 35%;line-height:0;padding: 5px 0;font-size:8pt;">
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;padding: 5px 0;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Sales tax  (4%)	</td>
                        <td style="text-align:right;padding: 5px 0 5px 0;">$30.00</td>
                    </tr>
                </table>
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Discount</td>
                        <td style="color: red;text-align:right;padding: 5px 0 5px 0;">(-)20.00</td>
                    </tr>
                </table>
                <table style="width: 100%;margin-top:0" valign="top">

                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Adjustments</td>
                        <td style="text-align:right;padding: 5px 0 5px 0;">$5.00</td>
                    </tr>
                </table>

                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Shipping & Handling</td>
                        <td style="text-align:right;padding: 5px 0 5px 0;">$20.00</td>
                    </tr>
                </table>

                <table style="width: 100%;margin-top:0;border-top:1px solid #000;padding-top: 10px;" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right"><b>Total</b></td>
                        <td style="text-align:right;padding: 5px 0 5px 0;">$1025.00</td>
                    </tr>
                </table>
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Payment Made</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;">$500.00</td>
                    </tr>
                </table>
                <table style="width: 100%;margin-top:0" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;width:159px;text-align:right">Credits Applied</td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;">$25.00</td>
                    </tr>
                </table>
       d         <table style="width: 100%;margin-top:0;border-bottom:1px solid #000;border-top:1px solid #000;" valign="top">
                    <tr style="width: 100%;" valign="top">
                        <td style="padding: 5px 0 5px 0;line-height:8pt;width:159px;text-align:right"><b>Balance Due</b></td>
                        <td style="text-align:right;padding: 5px 0px 5px 0;line-height:8pt">$500.00</td>
                    </tr>
                </table>
            </td>
            </tr>
        </table>

</body>

</html>