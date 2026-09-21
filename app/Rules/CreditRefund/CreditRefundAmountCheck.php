<?php

namespace App\Rules\CreditRefund;

use App\Models\SalesReturn\CreditNotes;
use Illuminate\Contracts\Validation\Rule;

class CreditRefundAmountCheck implements Rule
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
        $cr = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->where('id', request()->credit_note_id)
                        ->first();
        if($value > $cr->balance)
        {
            $this->errorMessage = 'Credit Refund amount can not exceed remaining credits.';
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
