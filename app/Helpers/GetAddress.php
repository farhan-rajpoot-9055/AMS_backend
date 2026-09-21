<?php

/**
 * @param $address
 * @param $pdfSettings
 * @param $wareHouseAddress
 * @return string
 */
function GetAddress($address, $wareHouseAddress = false, $pdfSettings = [])
{
    $street = null;
    $city = null;
    $state = null;
    $zip_code = null;
    $country_name = null;
    $showCountry = isset($pdfSettings['country']) ? $pdfSettings['country'] : false;

    if($wareHouseAddress){
        if(isset($address['address']) && $address['address']) {
            $street = $address['address'] . "\n";
        }
    }else{
        if(isset($address['street']) && $address['street']) {
            $street = $address['street'] . "\n";
        }
    }
    if(isset($address['city']) && $address['city']){
        $city = $address['city'] . (( $address['state'] || $address['zip_code']) ? ', ':'');
    }
    if(isset($address['state']) && $address['state']) {
        //$state = getStateName($address[ 'state' ],'short').' ';
        $state = $address[ 'state' ].' ';
    }
    if(isset($address['zip_code']) && $address['zip_code']){
        $zip_code = $address['zip_code'] . (($showCountry && $address['zip_code']) ? ', ':'');
    }
    if($showCountry){
        if($wareHouseAddress){
            if (isset($address['country']['country_name']) && $address['country']['country_name']) {
                $country_name = $address['country']['country_name'];
            }
        }else {
            if (isset($address['country_name']) && $address['country_name']) {
                $country_name = $address['country_name'];
            }
        }
    }

    return $street.$city.$state.$zip_code.$country_name;
}
