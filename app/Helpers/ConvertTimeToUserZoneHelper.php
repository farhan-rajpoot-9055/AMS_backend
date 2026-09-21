<?php

/**
 * @param $dateTimeString
 * @param $userTimezone
 * @param string $format
 * @return string
 */
function convertTimeToUserZone($dateTimeString, $userTimezone, $format = 'Y-m-d H:i:s')
{
    $dateTime = new DateTime($dateTimeString, new DateTimeZone('UTC'));
    $dateTime->setTimeZone(new DateTimeZone($userTimezone));
    return $dateTime->format($format);
}
