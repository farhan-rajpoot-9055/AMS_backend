<?php

namespace App\Rules\Package;

use Illuminate\Contracts\Validation\Rule;
use App\Models\SalesOrder\SalesOrderItemDetail;

class packageCreateItemQuantityCheck implements Rule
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
        if(empty($value['sales_order_item_detail_id']))
        {
            return;
        }
        $salesItemDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if ($salesItemDetail) {
                $availAbleQuantity = $salesItemDetail->quantity - $salesItemDetail->packed;
                if ($value['quantity'] > $availAbleQuantity) {
                        $this->errorMessage = 'Package quantity of '.$salesItemDetail->item_name.'  shouldn\'t be greater then sale order quantity.';
                        return false;
                    }
                return true;
            }
        $this->errorMessage = 'Item '.$salesItemDetail->item_name.' not available in given sales order.';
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
