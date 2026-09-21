<?php

namespace App\Rules\Contact;

use Illuminate\Contracts\Validation\Rule;

class CountryValidation implements Rule
{

    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        return strtolower($value) == "united states";
    }

    /**
     * Get the validation error message.
     *
     * @return string|array
     */
    public function message()
    {
        return 'The :attribute must be united states only.';
    }
}