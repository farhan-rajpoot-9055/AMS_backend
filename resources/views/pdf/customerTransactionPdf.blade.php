<!DOCTYPE html>
@php
    $symbol = $myOrganization->baseCurrency->symbol;
    $organization = $myOrganization->toArray();
    $pdfSettingsPreference = GetPdfSettings( $organization);
    $defaultLogoPDF = config('constants.DEFAULT_LOGO_PDF');
@endphp
<html>
<head>
    <title> {{ $contact->contactType == 'customer' ? 'Customer' : 'Supplier' }} Statement</title>
    <style>
        @font-face {
            font-family: "Roboto";
            src: url({{storage_path('fonts/Roboto-Regular.ttf')}}) format("truetype");
        }
        #symbol{
            font-family: 'DejaVu Sans', sans-serif;
        }
    </style>
</head>

<body style="padding: 0px; font-family:'Roboto', sans-serif; color: #333;margin: 0; font-size: 12px;">
<table width="100%">
    <tr>
        <td style="font-size: 14px; line-height:16px; width:50%">
            @if(!empty($myOrganization->logo))
                @if($myOrganization->created_by_platform == config('app.platformtype_name'))
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_BUCKET_URL') . $myOrganization->logo }}">
                @else
                    <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') . $myOrganization->logo }}">
                @endif
            @else
                <img style="max-height: 70px;" src="{{ config('constants.AWS_S3_URL_IMS') .$defaultLogoPDF }}">
            @endif
            <br>
            <b>{{ $myOrganization->name }}</b>
                <div>{{ $myOrganization->company_street }}</div>
                @php /*<div>{{ $myOrganization->company_city }} {{ ($myOrganization->company_province) ? ', '.getStateName($myOrganization->company_province,'short') : '' }} {{ $myOrganization->company_postal_code }} {{ ($myOrganization->company_country) ? ', '.$myOrganization->company_country : ', United States' }}</div> */@endphp
                <div>{{ $myOrganization->company_city }} {{ ($myOrganization->company_province) ? ', '.$myOrganization->company_province : '' }} {{ $myOrganization->company_postal_code }}
                    @if($pdfSettingsPreference['country'])
                        {{ ($myOrganization->company_country) ? ', '.$myOrganization->company_country : ', United States' }}
                    @endif
                </div>
        </td>
        <td style="text-align: right; vertical-align: top; width: 50%;">
            <h1 style="margin-bottom: 0px; font-size: 35px; font-weight: normal;">{{ $contact->contactType == 'customer' ? 'Customer' : 'Supplier' }} Statement</h1>
            <b>From: {{ App\Helpers\formatDate($date['from'], $myOrganization) }}</b>
            <b>To: {{ App\Helpers\formatDate($date['to'], $myOrganization) }}</b>
        </td>
    </tr>
    <tr>
        <td style="width:50%">
            <div style="margin-top:10px;">
                <div><b>To</b></div>
                <div>{{ $contact->display_name }}</div>
                <div>{{ $contact->company_name }}</div>
            </div>
        </td>
        <td style="width:50%">
            <table align="right" style="border-collapse: collapse; border-spacing: 0;">
                <tr>
                    <td colspan="2" style="background-color: #dcdcdc;"><b>Account Summary</b></td>
                </tr>
                <tr>
                    <td>Opening Balance:</td>
                    <td style="text-align:right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $openingBalance}}</td>
                </tr>
                <tr>
                    <td>Invoiced Amount:</td>
                    <td style="text-align:right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $totalAmount }}</td>
                </tr>
                <tr>
                    <td>Amount Paid:</td>
                    <td style="text-align:right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $totalPaid}}</td>
                </tr>
                <tr>
                    <td style="border-top: 1px solid #000;">Balance Due:</td>
                    <td style="border-top: 1px solid #000; text-align:right;"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $totalDue}}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<table cellpadding="10" width="100%" style="margin-top:50px;">
    <thead>
    <tr style="background-color: #333; color: #fff; font-weight: bold;">
        <td>Date</td>
        <td>Transaction</td>
        <td>Details</td>
        <td>Amount</td>
        <td>Payments</td>
        <td>Balance</td>
    </tr>
    </thead>
    @foreach( $statement as $index => $state )
        @php
            $details = $state['details'];
            if (strpos($details, 'due on') !== false) {
                $explodeDetails = explode("on ",$details);
                $date = App\Helpers\formatDate($explodeDetails[1], $myOrganization);
                $details = $explodeDetails[0] .' on ' .$date;
            }
        @endphp
        <tr>
            <td>{{ App\Helpers\formatDate($state['date'], $myOrganization) }}</td>
            <td>{{ $state['transaction'] }}</td>
            <td>{{ $details }}</td>
            <td style="text-align: right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $state['total']}}</td>
            <td style="text-align: right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $state['payments'] }}</td>
            <td style="text-align: right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $state['balance'] }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="6">
            <div style="border-bottom: 2px solid #ccc;"></div>
        </td>
    </tr>
    <tr style="font-weight: bold;">
        <td colspan="5" style="text-align: right">Balance Due</td>
        <td style="text-align: right"><span id="symbol">{!! htmlentities($symbol) !!}</span>{{ $totalDue }} </td>
    </tr>
</table>
</body>

</html>