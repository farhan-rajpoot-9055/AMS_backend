<?php

namespace App\Rules\InvoicePaymentRecord;

use Illuminate\Contracts\Validation\Rule;
use App\Models\Invoice\Invoice;

class InvoicePaymentRecordAmountCheck implements Rule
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
        $invoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->where('id', request()->invoice_id)
                        ->first();
        if($value > $invoice->payment_due)
        {
            $this->errorMessage = 'Invoice payment amount can not exceed due amount.';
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
