<?php
use Illuminate\Support\Str;
/**
 * Created by PhpStorm.
 * User: Sb
 * Date: 6/6/2022
 * Time: 10:17 AM
 */
//if (! function_exists('str_random')) {
    /**
     * Generate a more truly "random" alpha-numeric string.
     *
     * @param  int  $length
     * @return string
     *
     * @throws \RuntimeException
     */
    function str_random($length = 16)
    {
        return Str::random($length);
    }
//}
