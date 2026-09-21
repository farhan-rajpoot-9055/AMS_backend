<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class CountNewlinesAsOne implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (is_null($value)) {
            return true;
        }
        $normalizedValue = str_replace("\r\n", "\n", $value);

        // Count the number of characters in the normalized value
        $length = mb_strlen($normalizedValue, 'UTF-8');

        // Count total newlines (\n and \r\n) as 1 character each
        $newlineCount = substr_count($normalizedValue, "\n");
        $crlfCount = substr_count($normalizedValue, "\r\n");
        $totalNewlines = $newlineCount + $crlfCount;
        // Adjusted length considering newlines as 1 character each
        $adjustedLength = $length - $totalNewlines + $totalNewlines * 1;

        return $adjustedLength <= 1000;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'The text exceeds the maximum allowed length.';
    }
}
