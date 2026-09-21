<?php


function convertScientificNotationToNumber($credit){
    // we need to use this method due to issue created in ticket BMS-3103
    if (stripos($credit, 'e') !== false) {
        list($base, $exponent) = preg_split('/e/i', $credit);
        $zeros = (int)$exponent;
        $base = str_replace('.', '', $base);
        $numericValue = $base . str_repeat(0, $zeros);
    } else {
        $numericValue = $credit;
    }
    return $numericValue;
}