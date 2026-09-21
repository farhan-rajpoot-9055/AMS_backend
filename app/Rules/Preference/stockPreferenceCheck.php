<?php

namespace App\Rules\Preference;

use Illuminate\Contracts\Validation\Rule;

class stockPreferenceCheck implements Rule
{
    private $errorMessage;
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
        if ($value['physical'] == false && $value['accounting'] == false) 
        {
            $this->errorMessage = 'Physical and accounting both can not be false.';
            return false;
        }
        if ($value['physical'] == true && $value['accounting'] == true) 
        {
            $this->errorMessage = 'Physical and accounting both can not be true.';
            return false;
        }
        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return $this->errorMessage;
    }
}
