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
			<div style="float:left;width:100%;box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.16);background-color: #FFF;padding: 5px 25px;font-family: 'Roboto', sans-serif;">
				<div style="float:left;width:100%;text-align:left;margin-bottom: 15px">
					@if(isset($organization->logo))
						@if($organization->created_by_platform == 'ims')
							<img style="height:40px;width:40px;" src="{{ config('constants.AWS_S3_URL_IMS') . $organization->logo }}">
						@else
							<img style="height:40px;width:40px;" src="{{ config('constants.AWS_S3_BUCKET_URL') .$organization->logo }}">
						@endif
					@endif
				</div>
				{!!$body!!}
				<div style="float:left;width:100%;text-align: center;padding: 10px;border-top: 1px solid #ebebeb;position: relative;margin-top: 10px">
					{{--@if($poweredBy)
						<span style="float:left;width:55%;margin-bottom:5px !important;text-align: right;font-weight: bold;"> Need Help? </span>
						<p style="position: absolute;right: 10px;top: 10px; text-align: right;"><small>Powered By</small> SeeBiz</p>
					@else
						<span style="float:left;width:100%;margin-bottom:5px !important;position: relative;font-weight: bold;"> Need Help?</span>
					@endif--}}
					<span style="float:left;width:100%;margin-bottom:5px !important;position: relative;font-weight: bold;"> Need Help?</span>
					<p style="float:left;width:100%;margin-bottom:0 !important">Please send any feedback or report to: </p>
					<p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;"
							href="mailto:support@seebiz-inventory.com">support@seebiz-inventory.com</a> </p>
					{{-- <p style="float:left;width:100%;margin-bottom:10px !important"><a style="color: #306ab4;" href="hh">feedback@seebiz.com</a> or <a style="color: #306ab4;" href="hh">unsubscribe</a> From this list</p> --}}
					<div style="float:left;width:100%;margin-bottom:10px !important">
						<a style="margin-right: 10px;text-decoration: none;" href="https://www.youtube.com/channel/UCj7JXSm9LqAGjbf6i0VeRWA">
							<img style="height: 26px; width:26px" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Youtube.png' }}">
						</a>
						<a style="text-decoration: none;" href="https://www.facebook.com/SeeBizInventory">
							<img style="margin-right: 10px;height: 26px;width:26px" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Fb.png' }}">
						</a>
						<a style="text-decoration: none;" href="https://www.instagram.com/seebizinventory/">
							<img style="height: 26px;width:26px" src="{{ env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/').'static/media/Insta.png' }}">
						</a>
					</div>
					<div
						style="float:left;width:100%;font-family: 'Roboto', sans-serif;font-weight: 500;font-style: italic;margin-bottom: 10px;">
						<a href="https://www.seebiz.com/inventory/" target="_blank" style="color: #444444;">Copyright &copy; {{date('Y')}} . All Right Reserved</a>
					</div>
					<div style="float: left;width: 100%;text-align: center;border-top: 1px solid #ebebeb">
						<p style="margin-bottom: 0;color:#929292;margin-top: 10px ">Powered by</p>
						<a href="https://www.seebiz.com/inventory/">
							<img style="width: 80px;" src="{{ config('app.email_logo') }}" alt="logo" >
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>
</body>

</html>