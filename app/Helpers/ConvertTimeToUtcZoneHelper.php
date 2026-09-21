<?php

/**
 * @param $dateTimeString
 * @param $userTimezone
 * @param string $format
 * @return string
 */
function convertTimeToUtcZone($dateTimeString, $userTimezone, $format = 'Y-m-d H:i:s')
{
    $dateTime = new DateTime($dateTimeString, new DateTimeZone($userTimezone));
    $dateTime->setTimeZone(new DateTimeZone('UTC'));
    return $dateTime->format($format);
}