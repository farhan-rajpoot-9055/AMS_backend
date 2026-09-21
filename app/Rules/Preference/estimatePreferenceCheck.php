<?php

namespace App\Rules\Preference;

use Illuminate\Contracts\Validation\Rule;

class estimatePreferenceCheck implements Rule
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
        if($value['estimate_to_invoice_status']==false && $value['estimate_to_saleorders_status']== false)
        {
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
        return 'Convert To Invoice and Convert To SalesOrder both can not be false.';
    }
}
