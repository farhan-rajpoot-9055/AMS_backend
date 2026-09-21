<?php
/**
 * Created by PhpStorm.
 * User: Muhammad Ahsan
 * Date: 11/09/2020
 * Time: 2:20 PM
 */

function getItemTotalAmount($discountType, $discount, $total)
{
//    dd($discountType,$discount,$total);
//    echo '<br>';
    if ($discountType === 'percent') {
        $totalDiscount = (($total * $discount) / 100);
        $amount = $total - $totalDiscount;
        return number_format($amount, 2, '.', '');
    }
    else if ($discountType === 'amount') {
         $amount = $total - $discount;
        return number_format($amount, 2, '.', '');
    }
}

function getItemDiscount($discountType, $discount, $total)
{
    if ($discountType === 'percent') {
        $totalDiscount = (($total * $discount) / 100);
        return number_format($totalDiscount, 2, '.', '');
    }
    else if ($discountType === 'amount') {
        return number_format($discount, 2, '.', '');
    }
}