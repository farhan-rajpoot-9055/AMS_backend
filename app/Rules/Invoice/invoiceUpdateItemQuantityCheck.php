<?php

namespace App\Rules\Invoice;

use Illuminate\Contracts\Validation\Rule;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Invoice\InvoiceItemDetail;

class invoiceUpdateItemQuantityCheck implements Rule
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
        $salesItemDetail = SalesOrderItemDetail::where('sales_order_id', request()->sales_order_id)
                ->where('item_id', $value['id'])
                ->first();
        if( $salesItemDetail )
        {
            $invoiceItemDetail = InvoiceItemDetail::where('invoice_id', request()->instance()->id)
                                ->where('item_id', $value['id'])
                                ->first();
            
            if($invoiceItemDetail)
            {
                // dd( $invoiceItemDetail);
                $availAbleQuantity = $salesItemDetail->quantity - $salesItemDetail->invoiced + $invoiceItemDetail->quantity;
                // dd(availAbleQuantity)
                if( $value['quantity'] > $availAbleQuantity)
                {
                    $this->errorMessage = 'Invoice quantity can not be more than available sales order quantity.';
                    return false;
                }
                return true;
            }
        }
        // $this->errorMessage = 'Item not exist in given sales order.';
        // return false;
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
