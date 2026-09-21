<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<link
    href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,300;1,500&display=swap"
    rel="stylesheet">

<body>
    <div style="float:left;width:100%;font-family: 'Roboto', sans-serif;">
        <div style="margin: 10px auto 10px auto;width: 600px;font-family: 'Roboto', sans-serif;">
            <div
                style="float:left;width:100%;box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.16);background-color: #FFF;padding: 5px 25px;font-family: 'Roboto', sans-serif;">
                <div style="float:left;width:100%;text-align:left;margin-bottom: 15px"> <img style="width: 140px;"
                        src="{{ env('AWS_S3_BUCKET_URL', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/BMS_logo.png' }}">
                </div>
                <div style="float:left;width:100%;text-align:center;"><img style="height:130px;"
                        src="{{ env('AWS_S3_BUCKET_URL', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Forget_password.png' }}">
                </div>
                <p style=" font-weight: 500; font-size: 12px; margin-bottom: 10px; float:left;width:100%;">
                    Dear {{ $name }},</p>
                <p
                    style="font-size: 12px; margin-bottom: 20px;float:left;width:100%;">
                    You recently requested for a reset password.
                    Please paste the below code to reset your password:
                </p>
                <p style="float:left;width:100%;font-size: 20px; text-align: center; margin-bottom: 20px;">Code: <span
                        style="font-weight: 600;">{{ $code }}</span></p>
                <div style="float:left;width:100%;margin-bottom: 10px">
                    <p style="margin-bottom: 5px;">If the code doesn't work, please click the link below:</p>
                    <a href="{{ $passwordResetUrl }}" target="_blank">{{ $passwordResetUrl }}</a>
                </div>
                <span style="float:left;width:100%;font-size: 14px;margin-bottom: 5px; margin-top:14px; font-family: 'Roboto', sans-serif;">Warm regards,</span>
                <span style="float:left;width:100%;font-size: 14px;margin-bottom: 5px;font-family: 'Roboto', sans-serif;font-weight: bold;">SeeBiz Inventory.</span>
                <div style="float:left;width:100%;text-align: center;padding: 10px;border-top: 1px solid #ebebeb;">
                    <span style="float:left;width:100%;margin-bottom:5px !important"> Need Help? </span>
                    <p style="float:left;width:100%;margin-bottom:0 !important">Please send any feedback or report to:
                    </p>
                    <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;" href="mailto:support@inventory.seebiz.com">support@seebiz-inventory.com</a> </p>
                    {{-- <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;" href="hh">feedback@seebiz.com</a> or <a style="color: #306ab4;" href="hh">unsubscribe</a> From this list</p> --}}
                    <div style="float:left;width:100%;margin-bottom:10px !important">
                        <a style="margin-right: 10px;text-decoration: none;" href="https://www.youtube.com/channel/UCj7JXSm9LqAGjbf6i0VeRWA">
                            <img style="height: 26px;" src="{{ env('AWS_S3_BUCKET_URL', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Youtube.png' }}">
                        </a>
                        <a style="text-decoration: none;" href="https://www.facebook.com/SeeBizInventory">
                            <img style="margin-right: 10px;height: 26px;" src="{{ env('AWS_S3_BUCKET_URL', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Fb.png' }}">
                        </a>
                        <a style="text-decoration: none;" href="https://www.instagram.com/seebizinventory/">
                            <img style="height: 26px;" src="{{ env('AWS_S3_BUCKET_URL', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Insta.png' }}">
                        </a>
                    </div>
                    <div style="float:left;width:100%;font-family: 'Roboto', sans-serif;font-weight: 500;font-style: italic;color: #444444;">
                        copyright &copy; {{date('Y')}} . All Rights Reserved </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
