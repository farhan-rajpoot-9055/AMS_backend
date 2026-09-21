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
            font-family: 'Roboto',sans-serif !important;
            font-size:13px !important;
        }
        p {
            margin-top: 0;
            margin-bottom:0;
            font-size:13px !important;
        }
        td{
            font-size:13px !important;
        }
        @media(max-width:575px){
        body,p,div,span{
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
                                <td>
                                    <p style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;">
                                        Hi {{ $user->name }},
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:5px">
                                   
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;">
                                        You have successfully started your trial for our <b>{{ $package->name}}.</b>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:15px">
                                   
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;margin-bottom: 20px;">
                                        The trial will expire on <b>{{ date('F d, Y', strtotime($expireTime)) }}</b>. You will be getting our complete services for the duration of this trial which includes:
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:5px">
                                   
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div style="width: 240px; margin: 0 auto;border: 1px solid #EBEBEB;padding-left: 20px;padding-right: 20px;padding-top: 20px;">
                        <table cellpadding="0" cellspacing="0" style="width:100%;">
                            <tr>
                                <td style="text-align: center;">
                                    <h1 style="margin: 0;font-size: 20px;font-weight: bold;color:#33a348;height: 35px;text-transform:uppercase;">{{ stringReplace($package->name) }} </h1>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-size:20px; font-weight:bold; color:#000; text-align:center;  width:100%;font-family:'Roboto',sans-serif;"><span style="text-decoration:line-through; color:#ff4343; font-size:16px;font-family:'Roboto',sans-serif;">${{ $package->price }}</span>/$0.00 </td>
                            </tr>
                            <tr>
                                <td style="font-size:14px; color:#999;  width:100%; margin-bottom:20px; font-weight:400; text-align:center;font-family:'Roboto',sans-serif;">/Month/Business</td>
                            </tr>
                            <tr>
                                <td>
                                    <div style="background-color: #0062a3;padding-top: 8px;padding-right: 5px; padding-bottom: 10px;padding-left:10px;margin-top: 8px;border-radius:5px">
                                        <a href="https://inventory.seebiz.com/packagesplan">
                                            <table cellpadding="0" cellspacing="0" style="width:100%;">
                                                <tr>
                                                    <td style="width: 28%;height: 100%;text-align: center;">
                                                        <img style="width: 44px;height: 33px;margin-left: 11px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Standard.png' }}">
                                                    </td>
                                                    <td style="width: 72%;height: 100%;">
                                                        <p style="width:100%;font-size: 14px;margin:0;color: #fff;text-align: left;font-family:'Roboto',sans-serif;">Subscribe</p>
                                                        <p style="width:100%;line-heiht: 20px;font-size: 14px;margin:0;color: #fff;text-align: left;font-size: 11px;font-family:'Roboto',sans-serif;">Click here to activate plan</p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;border-bottom: 1px solid #efefef;padding-top:15px;padding-bottom: 15px;">{{ $package->invoices_limit }} Invoices/month</td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;border-bottom: 1px solid #efefef;padding-top:15px;padding-bottom: 15px;">{{ $package->bills_limit }} Bills/month</td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;border-bottom: 1px solid #efefef;padding-top:15px;padding-bottom: 15px;">{{ ($package->items_limit !== null) ? $package->items_limit.' Items/month' : 'Unlimited Items/month' }}</td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;border-bottom: 1px solid #efefef;padding-top:15px;padding-bottom: 15px;">{{ ($package->contacts_limit !== null) ? $package->contacts_limit.' Contacts/month' : 'Unlimited Contacts/month' }}</td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;border-bottom: 1px solid #efefef;padding-top:15px;padding-bottom: 15px;">{{ $package->warehouses_limit }} Warehouses</td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;border-bottom: 1px solid #efefef;padding-top:15px;padding-bottom: 15px;">{{ $package->organization_users_limit }} Users</td>
                            </tr>
                            <tr>
                                <td style="text-align: center;font-size: 14px;padding-top:15px;padding-bottom: 15px;">Chat & Phone Support<br><span style="font-size:10px;">Monday - Friday 9AM - 7PM</span></td>
                            </tr>
                        </table>
                    </div>

                    <div style="padding-left:20px;padding-right:20px;margin-top: 40px;">
                        <table cellpadding="0" cellspacing="0" style="width: 100%;">
                        <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;">
                                        We hope that you find it fitting for your business
                                    </p>
                                </td>
                            </tr>        
                            <tr>
                                <td style="padding-bottom:20px">
                                   
                                </td>
                            </tr>              
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;">
                                        Good Luck!
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:20px">
                                   
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;font-weight: 700;">
                                       <b> SeeBiz Books Support Team</b>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:3px">
                                   
                                </td>
                            </tr>   
                            
                            <tr>
                                <td style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;margin-bottom:5px">

                                    <a href="tel:+1 213 986 9911" style="text-decoration:none;color:#000;margin-bottom:5px;display: inline-block;"><img width="12px" height="12px"  src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/call.png' }}" /> +1 213 986 9911</a>

                                </td>
                            </tr>
                            <tr>
                                <td style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;margin-bottom:5px">
                                    <a style="text-decoration:none;color:#000;margin-bottom: 5px;display: inline-block;" href="mailto:support@seebiz-inventory.com"><img width="12px" height="12px"  src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/email.png' }}" alt="Email" /> <span>support@seebiz-inventory.com</span></a>
                                </td>
                            </tr>
                            <tr>
                                <td style="width:100%;font-size: 14px;font-family: 'Roboto', sans-serif;color#000;margin-bottom:5px">
                                    <a style="text-decoration:none;color:#000;display: inline-block;" href="http://www.seebiz.com/inventory"><img width="12px" height="12px"  src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/website.png' }}" /> <span>www.seebiz.com/inventory</span></a>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom:10px">
                                   
                                </td>
                            </tr>   
                        </table>
                    </div>
                    <div style="border-top:1px solid #EBEBEB;padding-top: 10px;padding-bottom: 10px;">
                        <table style="width: 100%; margin: auto; " cellpadding="0" cellspacing="0">
                            <tr align="center">

                                <td style="width: 50%;text-align: right;">
                                    <a href="https://www.facebook.com/SeeBizInventory" target="_blank" style="text-decoration:none">
                                        <img src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Fb.png' }}" style="margin-right:10px; max-height:26px;width:26px;">
                                    </a>
                                </td>

                                <td style="width: 50%;text-align: left;">
                                    <a style="text-decoration: none;" href="https://www.youtube.com/channel/UCj7JXSm9LqAGjbf6i0VeRWA"> <img style="max-height:26px;width:26px;"  src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Youtube.png' }}"> </a>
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