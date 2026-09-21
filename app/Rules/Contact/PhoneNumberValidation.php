<?php

namespace App\Rules\Contact;

use Illuminate\Contracts\Validation\Rule;

class PhoneNumberValidation implements Rule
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
        return strlen(preg_replace('/\D/', '', $value)) == 10;
    }

    /**
     * Get the validation error message.
     *
     * @return string|array
     */
    public function message()
    {
        return 'The :attribute must be 10 digits.';
    }
}