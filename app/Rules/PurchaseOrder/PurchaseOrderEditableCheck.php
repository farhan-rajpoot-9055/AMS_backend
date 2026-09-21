<?php

namespace App\Rules\PurchaseOrder;

use App\Models\PurchaseOrder\PurchaseOrder;
use Illuminate\Contracts\Validation\Rule;

class PurchaseOrderEditableCheck implements Rule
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
     * @param  string $attribute
     * @param  mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $purchaseOrder = PurchaseOrder::where('id', request()->instance()->id)->whereNull('type')->exists();
        if (!$purchaseOrder) {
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
        return 'Purchase order not editable.';
    }
}
