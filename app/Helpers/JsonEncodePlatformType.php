<?php

function json_encode_platform_type($str = 'ims,books')
{
    $arr = explode(",",$str);
    $encode_arr =json_encode($arr);
    return $encode_arr;
}

function json_decode_platform_type($json)
{
    if(!empty($json)) {
        $arr = json_decode($json);
        $arr_implode = implode(",", $arr);
        return $arr_implode;
    }else{
        return 'Incorrect Json Type';
    }
}