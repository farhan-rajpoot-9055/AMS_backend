<?php

namespace App\Rules\Preference;

use Illuminate\Contracts\Validation\Rule;

class discountPreferenceCheck implements Rule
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
        if ($value['no_discount'] == true && $value['at_transaction_level'] == true) 
        {
            $this->errorMessage = 'No discount and transaction discount both can not be true.';
            return false;
        }
        if ($value['no_discount'] == true && $value['at_individual_item_level'] == true) 
        {
            $this->errorMessage = 'No discount and item discount both can not be true.';
            return false;
        }
        if ($value['at_transaction_level'] == true && $value['at_individual_item_level'] == true) 
        {
            $this->errorMessage = 'Transaction and item discount both can not be true.';
            return false;
        }
        if ( $value['no_discount'] == false && $value['at_transaction_level'] == false && $value['at_individual_item_level'] == false) 
        {
            $this->errorMessage = 'Transaction, item and no discount all can not be false.';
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
