<?php
/**
 * Number format helper
 *
 * Takes a number and formats it with the specified number of decimal places
 *
 * @param double $number any number
 * @param string $type type of modification
 * @return double
 */
function formatNumber($number, $type)
{
    $number = (double)$number;
    switch ($type) {
        case 'quantity':
            return (double)number_format($number, 6, '.', '');
        case 'quantityPdf':
            return (double)number_format($number, 2, '.', '');
        case 'price':
            return (double)number_format($number, 2, '.', '');
        case 'percent':
            return (double)number_format($number, 2, '.', '');
        case 'tax_rate':
            return (double)number_format($number, 6, '.', '');
        case 'item_rate':
            return (double)number_format($number, 6, '.', '');
        case 'exchange_rate':
            return (double)number_format($number, 6, '.', '');
        case 'dashboard_percent':
            return (double)number_format($number, 1, '.', '');
    }
}
