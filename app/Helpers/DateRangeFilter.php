<?php

/**
 * @param $date_range
 * @param $currentDate
 * @param $startDate
 * @param $endDate
 */
function DateRangeFilter($date_range, $currentDate, $startDate = null, $endDate = null)
{

    $start = null;
    $end = null;
    switch ($date_range) {
        case 'custom':
            $start = $startDate;
            $end = $endDate;
            break;
        case 'today':
            $start = $currentDate;
            $end = $currentDate;
            break;
        case 'yesterday':
            $start = date("Y-m-d", strtotime("-1 day", strtotime($currentDate)));
            $end = $start;
            break;
        case 'this_week':
            $start = date("Y-m-d", strtotime('monday this week', strtotime($currentDate)));
            $end = date("Y-m-d", strtotime('sunday this week', strtotime($currentDate)));
            break;
        case 'this_month':
            $start = date("Y-m-01", strtotime($currentDate));
            $end = date("Y-m-t", strtotime($currentDate));
            break;
        case 'this_quarter':
            $start = date(sprintf('Y-%s-01', floor((date('n') - 1) / 3) * 3 + 1));
            $end = date(sprintf('Y-%s-t', floor((date('n') + 2) / 3) * 3));
            break;
        case 'this_year':
            $start = date("Y-01-01", strtotime($currentDate));
            $end = date("Y-12-31", strtotime($currentDate));
            break;
        case 'last_week':
            $start = date("Y-m-d", strtotime("last week monday", strtotime($currentDate)));
            $end = date("Y-m-d", strtotime("last week Sunday", strtotime($currentDate)));
            break;
        case 'last_month':
            $start = date("Y-m-d", strtotime('first day of previous month'));
            $end = date("Y-m-d", strtotime('last day of previous month'));
            break;
        case 'last_year':
            $startOfYear = date("Y-01-01", strtotime($currentDate));
            $endOfYear = date("Y-12-31", strtotime($currentDate));
            $start = date("Y-m-d", strtotime("-1 year", strtotime($startOfYear)));
            $end = date("Y-m-d", strtotime("-1 year", strtotime($endOfYear)));
            break;
        case 'last_quarter':
            $start = (new DateTime('first day of -' . (((date('n') - 1) % 3) + 3) . ' month'))->format('Y-m-d'); # first day of previous quarter
            $end = (new DateTime('last day of -' . (((date('n') - 1) % 3) + 1) . ' month'))->format('Y-m-d'); # last day of previous quarter
            break;
        case 'last_365_days':
            $start = date("Y-m-d", strtotime("-365 days", strtotime($currentDate)));
            $end = $currentDate;
            break;
    }
    return ['start' => date("Y-m-d", strtotime($start)).' 00:00:00', 'end'=> date("Y-m-d", strtotime($end)).' 23:59:59'];
}
