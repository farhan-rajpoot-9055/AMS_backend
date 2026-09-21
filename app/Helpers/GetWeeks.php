<?php

/**
 * Created by PhpStorm.
 * User: SeeBiz
 * Date: 12/13/2021
 * Time: 12:51 PM
 */

function GetWeeks($year, $month){
  $days_in_month = date("t", mktime(0, 0, 0, $month, 1, $year));
  $weeks_in_month = 1;
  $weeks = array();
  //loop through month
  for ($day=1; $day<=$days_in_month; $day++) {
    $week_day = date("N", mktime(0, 0, 0, $month, $day, $year));//1..7 starting monday
    $weeks[$weeks_in_month][$week_day] = $day;
    if ($week_day == 7) {
      $weeks_in_month++;
    }
  }
  return $weeks;
}

// Used Example

//$weeks = $this->GetWeeks(2021, 12);
//var_dump("Weeks ---> ");
//print_r(count($weeks));