<?php

/**
 * @param $organization
 * @return array
 */
function GetPdfSettings($organization)
{
    $showCountry = $showLicenseNumber = false;
    $showShipToAddress = true;
    $pdfSettings = \App\Models\Preference::where(['type'=>'pdf_settings','organization_id'=>$organization['id']])
        ->whereJsonContains('platform_type',config('app.platformtype_name'))->first();
    if($pdfSettings){
        $pdfSettings->preferences = json_decode($pdfSettings->preferences);
        $showCountry = $pdfSettings->preferences->country;
        $showLicenseNumber = $pdfSettings->preferences->license_no;
        $showShipToAddress = isset($pdfSettings->preferences->ship_to) ? $pdfSettings->preferences->ship_to : true;
    }
    if(!$organization['license_no']){
        $showLicenseNumber = false;
    }
    return ['country'=> $showCountry, 'license'=> $showLicenseNumber, 'showShipTo' => $showShipToAddress];
}
