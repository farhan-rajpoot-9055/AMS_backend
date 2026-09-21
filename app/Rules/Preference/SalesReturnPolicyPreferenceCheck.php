<?php

namespace App\Rules\Preference;

use Illuminate\Contracts\Validation\Rule;

class SalesReturnPolicyPreferenceCheck implements Rule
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
        if ($value['adjustement_criteria'] != "amount" && $value['adjustement_criteria'] != "percent")
        {
            $this->errorMessage = 'Trying to enter a wrong value against Adjustement Criteria. It should be "amount" or "percentage"';
            return false;
        }

        if($value['adjustement_criteria'] == "percent" && $value['adjustment'] > 100){
            $this->errorMessage = 'For Percentage, Sale Return Policy Value Can not be more than 100';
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
