<?php

namespace App\Rules\Package;

use App\Models\SalesOrder\SalesOrder;
use Illuminate\Contracts\Validation\Rule;

class SalesOrderPackageDateCheck implements Rule
{
    /**
     * @var
     */
    private $salesOrderId;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct($salesOrderId)
    {
        $this->salesOrderId = $salesOrderId;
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
        $salesOrder = SalesOrder::find($this->salesOrderId);
        if($value < $salesOrder->order_date) {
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
        return 'Package date should be after sales order date.';
    }
}
