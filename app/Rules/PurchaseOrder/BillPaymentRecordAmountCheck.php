<?php

namespace App\Rules\PurchaseOrder;

use App\Models\Bill\Bill;
use Illuminate\Contracts\Validation\Rule;

class BillPaymentRecordAmountCheck implements Rule
{
    /**
     * @var
     */
    private $billId;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct($billId)
    {
        $this->billId = $billId;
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
        $bill = Bill::where('id', $this->billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if(!$bill) {
            return true;
        }
        if($bill->balance_due < $value) {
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
        return 'Payments made can not be greater than balance due.';
    }
}
