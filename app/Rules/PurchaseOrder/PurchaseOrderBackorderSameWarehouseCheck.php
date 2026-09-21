<?php

namespace App\Rules\PurchaseOrder;

use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use Illuminate\Contracts\Validation\Rule;

class PurchaseOrderBackorderSameWarehouseCheck implements Rule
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
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (request()->get('type') != 'backorder') {
            return true;
        }
        $salesOrderIds = SalesOrderItemDetail::whereIn('id', collect($value)->pluck('sales_order_item_detail_id')->toArray())->pluck('sales_order_id')->toArray();
        $warehouseIds = SalesOrder::whereIn('id', $salesOrderIds)->pluck('warehouse_id')->toArray();
        if (count(array_unique($warehouseIds)) > 1) {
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
        return 'Sales orders with the same warehouse can only be chosen for bulk backorder.';
    }
}
