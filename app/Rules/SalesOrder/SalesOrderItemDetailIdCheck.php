<?php

namespace App\Rules\SalesOrder;

use Illuminate\Contracts\Validation\Rule;

class SalesOrderItemDetailIdCheck implements Rule
{
    /**
     * @var
     */
    private $message;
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
        if (
            !isset($value['id']) ||
            !isset($value['sales_order_item_detail_id'])
        ) {
            return;
        }
        $item = Item::find($value['id']);
        if (!$item) {
            $this->message = 'item not exist.';
            return false;
        }
        if (isset($value['sales_order_item_detail_id'])) {
            $salesOrderItemDetail = SalesOrderItemDetail::with(['salesOrder'])->where('id', $value['sales_order_item_detail_id'])
                ->where('sales_order_id', request()->instance()->id)
                ->where('item_id', $value['id'])
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->whereNull('deleted_at')
                ->first();
            if (!$salesOrderItemDetail) {
                $this->message = 'Invalid sales order item id selected from sales order.';
                return false;
            }
            if ($salesOrderItemDetail->salesOrder->status == 'void') {
                $this->message = 'Cannot update void sales order.';
                return false;
            }
            if ($salesOrderItemDetail->salesOrder->status == 'onhold') {
                $this->message = 'Cannot update onhold sales order';
                return false;
            }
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
        return 'The validation error message.';
    }
}
