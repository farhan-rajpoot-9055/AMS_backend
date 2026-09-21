<?php

namespace App\Rules\Invoice;

use Illuminate\Contracts\Validation\Rule;
use App\Models\SalesOrder\SalesOrderItemDetail;

class invoiceItemQuantityCheck implements Rule
{
    private $errorMessage;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        // $this->errorMessage;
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
        // dd($value);
        $salesItemDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])->first();
        if( $salesItemDetail )
        {
            $availAbleQuantity = $salesItemDetail->quantity - $salesItemDetail->invoiced;
            if( $value['quantity'] > $availAbleQuantity)
            {
                $this->errorMessage = 'Invoice quantity can not be more than available sales order quantity.';
                return false;
            }
            return true;
        }
        $this->errorMessage = 'Item not exist in given sales order.';
        return false;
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
