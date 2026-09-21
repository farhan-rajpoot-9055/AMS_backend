<?php

function dateFormatReactToPhp($date){
    if(empty($date)){
        abort(400, 'required correct date format.');
    }
    $date=date_create($date);
    $convertDate = date_format($date,"Y-m-d H:i:s");
    return $convertDate;
}