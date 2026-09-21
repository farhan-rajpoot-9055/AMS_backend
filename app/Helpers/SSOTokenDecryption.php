<?php

function stringDecode($hash){
    $encryptionArrayKeys = config('keys');
    /* this makes keys as values and values as keys */
    $encryptionArray = array_flip($encryptionArrayKeys['encryptionArray']);
    $hash = (string)$hash;
    $len = strlen($hash);
    // echo $len;
    $string = '';

    for ($i=0; $i<$len; $i=$i+8) {

        if(
            isset($hash[$i]) && isset($hash[$i+1]) && isset($hash[$i+2]) && isset($hash[$i+3]) &&
            isset($hash[$i+4]) && isset($hash[$i+5]) && isset($hash[$i+6]) && isset($hash[$i+7]) &&
            isset($encryptionArray[$hash[$i].$hash[$i+1].$hash[$i+2].$hash[$i+3].$hash[$i+4].$hash[$i+5].$hash[$i+6].$hash[$i+7]]))
        {
            $string .= $encryptionArray[$hash[$i].$hash[$i+1].$hash[$i+2].$hash[$i+3].$hash[$i+4].$hash[$i+5].$hash[$i+6].$hash[$i+7]];
        }
    }
    return $string;
}