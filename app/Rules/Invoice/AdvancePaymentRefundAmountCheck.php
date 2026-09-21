<?php

namespace App\Rules\Invoice;

use App\Models\AdvancePayment\AdvancePayment;
use Illuminate\Contracts\Validation\Rule;

class AdvancePaymentRefundAmountCheck implements Rule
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
        $ap = AdvancePayment::where('organization_id', request()->_current_user->current_organization_id)
                        ->where('id', request()->advance_payment_id)
                        ->first();
        if($value > $ap->unused_amount)
        {
            $this->errorMessage = 'Payment Refund amount can not exceed remaining balance.';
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
