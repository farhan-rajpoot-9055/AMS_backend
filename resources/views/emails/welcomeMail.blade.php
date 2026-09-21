<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Seebiz Inventry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,300;1,500&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto',sans-serif;
            font-size:13px !important;
            word-break:break-all;
        }
        p {
            margin-top: 0;
            Margin-bottom:0;
            font-size:13px !important;
        }
        div,span,td{
			font-size:13px !important
		}
        @media (max-width: 620px){
            .u-row .u-col {
                min-width: 320px!important;
                max-width: 100% !important;
                display: block !important;
            }
            .u-col {
                width: 100% !important;
            }
        }
        @media(max-width:575px){
        body,p,div,span,td{
			line-height:1.4
        }
        }
    </style>
</head>
<body style="margin: 0;padding-left: 10px;padding-right: 10px;-webkit-text-size-adjust: 100%;color: #000000">
<table style="border-collapse: collapse;table-layout: fixed;border-spacing: 0;mso-table-lspace: 0pt;mso-table-rspace: 0pt;vertical-align: top;min-width: 320px;Margin: 0 auto;width:100%;" cellpadding="0" cellspacing="0">
    <tr style="vertical-align: top">
        <td style="word-break: break-word;border-collapse: collapse !important;vertical-align: top">
            <div class="u-row-container" style="padding: 0px;background-color: transparent;">
                <div class="u-row" style="margin: 0 auto;min-width: 320px;max-width: 600px;overflow-wrap: break-word;word-wrap: break-word;word-break: break-word;border: 1px solid #EBEBEB;">
                    <table cellpadding="0" cellspacing="0" style="width: 100%;">
                        <tr>
                            <td style="padding-left:20px;padding-right:20px;padding-top:20px"> <img style="width:140px" src="{{ config('app.email_logo') }}" alt="seebiz" border="0"> </td>
                        </tr>
                        <tr>
                            <td style="margin-bottom:40px;padding-bottom: 40px;"></td>
                        </tr>
                    </table>
                    <div style="padding-left:20px;padding-right:20px;">
                        <table cellpadding="0" cellspacing="0" style="width: 100%;">
                            <tr>
                                <div style="float:left;width:100%;text-align:center;">
                                    <img style="max-height:130px;"  src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Welcome_icon.png' }}">

                                </div>
                            </tr>
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;color#000;margin-bottom: 15px;">
                                        Hello {{ $name }},
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:15px;">
                                    
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;color#000;margin-bottom: 15px;">
                                        Thank you for successfully signing up. We are glad that you choose our services and decided to make
                                        your Books management smarter.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:15px;">
                                    
                                </td>
                            </tr>

                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;color#000;margin-bottom: 15px;">
                                        SeeBiz Books is a highly intuitive software so you’ll have no problem getting it integrated into
                                        your business. Our commitment to serving you an uninterrupted system that handles all your Books
                                        effectively will never falter.</p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:15px;">
                                    
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="float:left;width:100%;font-size: 14px;margin-bottom: 20px;line-height: 1.6;font-family: 'Roboto', sans-serif;">
                                        Since you are already a part of our ever-growing user base, let’s begin by adding your first item <a style="text-decoration: underline" href="{{ $itemUrl }}" target="_blank" style="text-decoration: underline">here</a>.
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="float:left;width:100%;font-size: 14px;margin-bottom: 20px;line-height: 1.6;font-family: 'Roboto', sans-serif;">
                                        Also, you can have a better understanding of our system by help of this <a style="text-decoration: underline" href="https://www.seebiz.com/inventory/features/" target="_blank">features’ guide</a>.
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="float:left;width:100%;font-size: 14px;margin-bottom: 20px;line-height: 1.6;font-family: 'Roboto', sans-serif;">
                                        <b>Welcome to the world of smart Books management! </b> </p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="float:left;width:100%;font-size: 14px;margin-bottom: 10px;line-height: 1.6;font-family: 'Roboto', sans-serif;">
                                    Warm regards,</p>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div style="padding-left:20px;padding-right:20px;">
                        <table cellpadding="0" cellspacing="0" style="width: 100%;">
                            <tr>
                                <td>
                                    <p style="width:100%;font-size:14px;font-family: 'Roboto', sans-serif;color#000;margin-bottom:0!important">
                                        Nadeem Ballaj
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;color#000;margin-bottom: 15px;">
                                        <b>Founder & CEO</b>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <img src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/signature.png' }}" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div style="border-top:1px solid #EBEBEB;padding-top: 10px;padding-bottom: 10px;">
                        <table style="width: 100%; margin: auto; " cellpadding="0" cellspacing="0">
                            <tr>
                                <td align="center" style="width:100%;"><span style="float:left;width:100%;margin-bottom:0px !important;text-align:center;font-size:16px;"><b>Need Help?</b> </span></td>

                            </tr>
                            <tr>
                                <td align="center" style="width:100%;">
                                    <p style="margin-bottom:10px;float:left;width:100%;margin-bottom:0 !important;text-align:center;">Feel free to contact&nbsp;
                                        <a style="margin-bottom: 15px;display: inline-block;" href="mailto:support@inventory.seebiz.com"><span>support@seebiz-inventory.com</span></a></p>
                                </td>
                            </tr>

                            <tr align="center">
                                <td>
                                    <table style="width: 100%; margin: auto; " cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="width: 50%;text-align: right;">
                                                <a href="https://www.facebook.com/SeeBizInventory" target="_blank" style="text-decoration:none">
                                                    <img src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Fb.png' }}" style="margin-right:10px; max-height:26px;width:26px;">
                                                </a>
                                            </td>
                                            <td style="width: 50%;text-align: left;">
                                                <a style="text-decoration: none;" href="https://www.youtube.com/channel/UCj7JXSm9LqAGjbf6i0VeRWA"> <img style="max-height:26px;width:26px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Youtube.png' }}"> </a>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </td>
    </tr>
</table>
</body>
</html>