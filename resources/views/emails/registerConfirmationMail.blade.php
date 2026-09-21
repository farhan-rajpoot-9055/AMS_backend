<!DOCTYPE html>
<html>
<link
    href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,300;1,500&display=swap"
    rel="stylesheet">

<body>
    <style>
        	body {
			font-family: 'Roboto',sans-serif !important;
			font-size:13px !important;
            word-break:break-word;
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
        body,p,div,span,td{
			line-height:1.4
        }
        }
    </style>
    <!-- <h3>Welcome {{ $name }}</h3>
<p>Thank you for registering with SeeBiz Books!</p>
<p>To confirm your account please click on the link below.</p>
<a href="{{ $activationUrl }}">{{ $activationUrl }}</a>
<br>
<p>The above link will expire after 5 days from now. If you have difficulties with confirmation or any other concern
    please let us know.</p>
<br>
<p>Regards,</p>
<p>SeeBiz Books Team</p> -->

<table cellpadding="0" cellspacing="0" style="width:600px;margin:0 auto;" width="600"> 
    <tr>  
    <td>
        <table style="width:100%;" cellpadding="0" cellspacing="0">
            <tr> 
                <td>
<div style="float:left;width:100%;font-family: 'Roboto', sans-serif;">
        <div style="margin: 10px auto 10px auto;width: 600px;font-family: 'Roboto', sans-serif;">
            <div
                style="float:left;width:100%;box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.16);background-color: #FFF;padding: 5px 25px;font-family: 'Roboto', sans-serif;">
                <div style="float:left;width:100%;text-align:left;margin-bottom: 15px"> <img style="width: 140px;"
                        src="{{ config('app.email_logo') }}">
                </div>
                <div style="float:left;width:100%;text-align:center;"><img style="height:130px;"
                        src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Email_confirmation.png' }}">
                </div>
                <span
                    style="float:left;width:100%;font-size: 16px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;">
                    Hello {{ $name }}! </span>
                <p
                    style="float:left;width:100%;font-size: 14px;margin-bottom: 20px;line-height: 1.6;font-family: 'Roboto', sans-serif;">
                    It's time to confirm your email address! Here we got the right email address to reach on you? 
                    Just to confirm that you can get our emails. Click on the button given below </p>
                <div
                    style="float: left;width: 100%;text-align: center;margin-bottom: 20px;padding: 10px 0px;font-family: 'Roboto', sans-serif;">
                    <a style="word-wrap:wrap;word-break:break-all;padding: 10px 40px;font-family: 'Roboto', sans-serif;;font-weight: 500;background: #33a348;color: #FFF;text-decoration: none;border-radius: 5px;"
                        href="{{ $activationUrl }}">Confirm Your Email</a></div>
                <p style="float:left;width:100%;margin-bottom:5px !important;font-family: 'Roboto', sans-serif;">Or, If
                    Button is Not working? Try using this link</p>
                <div style="float:left;width:100%;margin-bottom: 15px;"><a style="color: #306ab4;"
                        href="{{ $activationUrl }}">{{ $activationUrl }}</a></div>
                <p style="float:left;width:100%;font-family: 'Roboto', sans-serif;margin-bottom: 10px">If you did not
                    create an account using this address , Please ignore this email.</p>
                <div style="float:left;width:100%;text-align: center;padding: 10px;border-top: 1px solid #ebebeb;">
                    <span style="float:left;width:100%;margin-bottom:5px !important"> Need Help? </span>
                    <p style="float:left;width:100%;margin-bottom:0 !important">Please send any feedback or report to:
                    </p>
                    <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;"
                            href="mailto:support@seebiz-inventory.com">support@seebiz-inventory.com</a> </p>
                    {{-- <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;" href="hh">feedback@seebiz.com</a> or <a style="color: #306ab4;" href="hh">unsubscribe</a> From this list</p> --}}
                    <div style="float:left;width:100%;margin-bottom:10px !important">
                        <a style="margin-right: 10px;text-decoration: none;" href="https://www.youtube.com/channel/UCj7JXSm9LqAGjbf6i0VeRWA">
                            <img style="max-height: 26px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Youtube.png' }}">
                        </a>
                        <a style="text-decoration: none;" href="https://www.facebook.com/SeeBizInventory">
                            <img style="max-height: 26px;margin-right: 10px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Fb.png' }}">
                        </a>
                        <a style="text-decoration: none;" href="https://www.instagram.com/seebizinventory/">
                            <img style="max-height: 26px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Insta.png' }}">
                        </a>
                    </div>
                    <div
                        style="float:left;width:100%;font-family: 'Roboto', sans-serif;font-weight: 500;font-style: italic;">
                        <a href="https://www.seebiz.com/inventory/" target="_blank" style="color: #444444;">&copy; {{date('Y')}}
                            Books</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</td>
    </tr>
    </table>
    </td>
    </tr>
    </table>
</body>

</html>