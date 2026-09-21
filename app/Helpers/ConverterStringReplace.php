<?php

function stringReplace($string)
{
    if (!strlen($string)) return '';

    $extracted = preg_replace('/Package/', '', $string);

    return $extracted;
}