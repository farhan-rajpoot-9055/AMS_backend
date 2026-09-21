<?php

namespace App\Rules\Invoice;

use Illuminate\Contracts\Validation\Rule;
use App\Models\SalesOrder\SalesOrder;
use DB;

class invoiceUpdateSalesOrderIdCheck implements Rule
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
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        return SalesOrder::select('sales_orders.*')
            ->leftJoin('sales_order_item_details', 'sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
            ->where('sales_order_item_details.deleted_at', null)
            ->groupBy('sales_orders.id')
            ->havingRaw(DB::raw( "sum(sales_order_item_details.invoiced) > 0"))
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->where('sales_orders.status', '!=', 'onhold')
            ->where('sales_orders.status', '!=', 'void')
            ->where('sales_orders.status', '!=', 'closed')
            ->where('sales_orders.id', $value)
            ->first();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Can not update invoice for this sales order.';
    }
}
