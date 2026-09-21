<!DOCTYPE html>
<html>
<link
    href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,300;1,500&display=swap"
    rel="stylesheet">

<body>
    <div style="float:left;width:100%;font-family: 'Roboto', sans-serif;">
        <div style="margin: 10px auto 10px auto;width: 600px;font-family: 'Roboto', sans-serif;">
            <div
                style="float:left;width:100%;box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.16);background-color: #FFF;padding: 5px 25px;font-family: 'Roboto', sans-serif;">
                <div style="float:left;width:100%;text-align:left;margin-bottom: 15px"> <img style="width: 140px;"
                        src="{{ config('app.email_logo') }}">
                </div>
                <div style="float:left;width:100%;text-align:center;"><img style="height:130px;"
                        src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Invite_user.png' }}">
                </div>
                <span
                    style="float:left;width:100%;font-size: 16px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;">
                    Hello {{ $inviteeName }} , </span>
                <p
                    style="float:left;width:100%;font-size: 14px;margin-bottom: 20px;line-height: 1.6;font-family: 'Roboto', sans-serif;">
                    Greetings from {{ $organizationName }}! We are using SeeBiz Books to manage our Books and we
                    would
                    like you to join us. Please click the link below to accept our invitation.
                </p>
                <div style="float:left;width:100%;margin-bottom: 15px;text-align: center"><a style="color: #FFF; background: #33a348; padding: 10px; border-radius: 4px; text-decoration: none;"
                        href="{{ $activationUrl }}">Join SeeBiz Books</a></div>

                <span style="float:left;width:100%;font-size: 14px;margin-bottom: 15px;font-family: 'Roboto', sans-serif;">Warm Regards,</span>
                <span style="float:left;width:100%;font-size: 14px;margin-bottom: 5px;font-family: 'Roboto', sans-serif;">{{ $invitedBy }} </span>
                <span style="float:left;width:100%;font-size: 14px;margin-bottom: 5px;font-family: 'Roboto', sans-serif;font-weight: bold;">{{ $organizationName }}</span>
                <div style="float:left;width:100%;text-align: center;padding: 10px;border-top: 1px solid #ebebeb;">
                    <span style="float:left;width:100%;margin-bottom:5px !important"> Need Help? </span>
                    <p style="float:left;width:100%;margin-bottom:0 !important">Please send any feedback or report to:
                    </p>
                    <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;"href="mailto:support@inventory.seebiz.com">support@seebiz-inventory.com</a> </p>
                    {{-- <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;" href="hh">feedback@seebiz.com</a> or <a style="color: #306ab4;" href="hh">unsubscribe</a> From this list</p> --}}
                    <div style="float:left;width:100%;margin-bottom:10px !important">
                        <a style="margin-right: 10px;text-decoration: none;" href="https://www.youtube.com/channel/UCj7JXSm9LqAGjbf6i0VeRWA">
                            <img style="height: 26px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Youtube.png' }}">
                        </a>
                        <a style="text-decoration: none;" href="https://www.facebook.com/SeeBizInventory">
                            <img style="margin-right: 10px;height: 26px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Fb.png' }}">
                        </a>
                        <a style="text-decoration: none;" href="https://www.instagram.com/seebizinventory/">
                            <img style="height: 26px;" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Insta.png' }}">
                        </a>
                    </div>
                    <div
                        style="float:left;width:100%;font-family: 'Roboto', sans-serif;font-weight: 500;font-style: italic;">
                        <a href="https://www.seebiz.com/inventory/" target="_blank" style="color: #444444;">&copy; {{date('Y')}}
                            SeeBiz Books</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>