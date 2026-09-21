<?php

namespace App\Helpers;

use App\Http\Requests;

function formatDate($value, $organization)
{
    $dateFormat = $organization['date_format'];
    $separator = $organization['date_separator'];
    
    switch ($dateFormat) {
        case "short1":
            return date('m' . $separator . 'd' . $separator . 'y', strtotime($value));
            break;
        case "short2":
            return date('d' . $separator . 'm' . $separator . 'y', strtotime($value));
            break;
        case "short3":
            return date('y' . $separator . 'm' . $separator . 'd', strtotime($value));
            break;
        case "medium1":
            return date('m' . $separator . 'd' . $separator . 'Y', strtotime($value));
            break;
        case "medium2":
            return date('d' . $separator . 'm' . $separator . 'Y', strtotime($value));
            break;
        case "medium3":
            return date('Y' . $separator . 'm' . $separator . 'd', strtotime($value));
            break;
        case "long1":
            return date('d M Y', strtotime($value));
            break;
        case "long2":
            return date('d F Y', strtotime($value));
            break;
        case "long3":
            return date('F d,Y', strtotime($value));
            break;
        case "long4":
            return date('D, F d, Y', strtotime($value));
            break;
        case "long5":
            return date('l, F d, Y', strtotime($value));
            break;
        case "long6":
            return date('M d, y', strtotime($value));
            break;
        default:
            //return date('m/d/Y', strtotime($value));
            // 15-03-2020 current date format in organization which s disabled to long 6 so default date format is
            return date('M d, y', strtotime($value));
    }
}