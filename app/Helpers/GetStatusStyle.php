<?php

/**
 * @param $status
 * @param $module
 * @return string
 */
function GetStatusStyle($status,$module = null)
{
    switch ($status) {
        case "draft":
            if ($module === 'sale-order'){
                $width = 'width:215px';
            } else if ($module === 'sale-return'){
                $width = 'width:223px';
            } else if ($module === 'estimate'){
                $width = 'width:165px';
            } else if ($module === 'return-receive'){
                $width = 'width:265px';
            } else if ($module === 'bill'){
                $width = 'width:115px';
            } else if ($module === 'credit-notes'){
                $width = 'width:205px';
            } else if ($module === 'purchase-order'){
                $width = 'width:262px';
            } else{
                $width = 'width:160px';
            }
            break;
        case "open":
            if ($module === 'bill'){
              $width = 'width:115px';
            }else{
              $width = 'width:210px';
            }
            break;
        case "confirmed":
            if ($module === 'sale-order'){
                $width = 'width:245px';
            } else if ($module === 'sale-return'){
                $width = 'width:255px';
            } else {
                $width = 'width:230px';
            }
            break;
        case "Active":
            $width = 'width:210px';
            break;
        case "Inactive":
            $width = 'width:210px';
            break;
        case "closed":
            if ($module === 'sale-order'){
                $width = 'width:225px';
            } else if ($module === 'sale-return'){
                $width = 'width:235px';
            } else if ($module === 'return-receive'){
              $width = 'width:265px';
            } else if ($module === 'purchase-order'){
                $width = 'width:275px';
            } else if ($module === 'estimate'){
                $width = 'width:180px';
            } else{
                $width = 'width:230px';
            }
            break;
        case "onhold":
            if ($module === 'sale-order'){
                $width = 'width:225px';
            }else{
                $width = 'width:210px';
            }
            break;
        case "received":
            if($module ===  'invoice_payment'){
                $width = 'width:195px';
            }elseif($module === 'sale-return'){
                $width = 'width:255px';
            }else if ($module === 'return-receive'){
                $width = 'width:265px';
            }else{
                $width = 'width:210px';
            }

            break;
        case "receiving":
            if($module === 'sale-return'){
                $width = 'width:255px';
            } else if ($module === 'return-receive'){
                $width = 'width:265px';
            } else {
                $width = 'width:255px';
            }
            break;
        case "cancelled":
            if($module === 'purchase-order'){
                $width = 'width:290px';
            } else {
                $width = 'width:210px';
            }
            break;
        case "partially received":
            $width = 'width:210px';
            break;
        case "issued":
            $width = 'width:267px';
            break;
        case "complete":
            $width = 'width:210px';
            break;
        case "unpaid":
            $width = 'width:210px';
            break;
        case "paid":
            if($module === 'bill'){
                $width = 'width:112px';
            } else if ($module === 'bill-payment'){
                $width = 'width:165px';
            } else {
                $width = 'width:150px';
            }
            break;
        case "partially paid":
            if ($module === 'bill'){
            $width = 'width:170px';
            }else{
            $width = 'width:210px';
            }
            break;
        case "overdue":
            if($module === 'bill'){
                $width = 'width:140px';
            } else{
                $width = 'width:180px';
            }
            break;
        case "not shipped":
            $width = 'width:215px';
            break;
        case "delivered":
            if ($module === 'shipment'){
                $width = 'width:203px';
            }else{
                $width = 'width:200px';
            }
            break;
        case "shipped":
            if ($module === 'shipment'){
                $width = 'width:195px';
            }else{
                $width = 'width:190px';
            }
            break;
        case "void":
            if ($module === 'sale-order'){
                $width = 'width:210px';
            }else{
                $width = 'width:210px';
            }
            break;
        case "sent":
            if ($module === 'invoice'){
                $width = 'width:150px';
            }else if ($module === 'estimate'){
            $width = 'width:165px';
            }else{
                $width = 'width:210px';
            }
            break;
        case "consumed":
            $width = 'width:240px';
            break;
        case "partially applied":
            $width = 'width:260px';
            break;
        case "accepted":
            $width = 'width:200px';
            break;
        case "rejected":
            $width = 'width:190px';
            break;
        case "expired":
            $width = 'width:190px';
            break;
        default:
            $width = 'width:210px';
    }
    return $width;
}
