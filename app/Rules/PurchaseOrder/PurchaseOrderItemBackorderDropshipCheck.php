<?php

namespace App\Rules\PurchaseOrder;

use App\Models\Stock;
use App\Services\PreferenceService;
use Illuminate\Contracts\Validation\Rule;
use App\Models\BackorderDropship;
use App\Models\SalesOrder\SalesOrderItemDetail;

class PurchaseOrderItemBackorderDropshipCheck implements Rule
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
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (!in_array(request()->get('type'), ['backorder', 'dropship'])) {
            return true;
        }
        $salesOrderItemDetail = SalesOrderItemDetail::with(['salesOrder'])
            ->where('id', $value['sales_order_item_detail_id'])
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        $backorderDropship = BackorderDropship::where('sales_order_item_detail_id', $value['sales_order_item_detail_id'])->exists();
        if (
            !$salesOrderItemDetail ||
            $salesOrderItemDetail->item_id != $value['id'] ||
            !in_array($salesOrderItemDetail->salesOrder->status, ['draft', 'confirmed', 'onhold']) ||
            $backorderDropship
        ) {
            $this->message = request()->get('type') == 'dropship' ?
                'Invalid item id for drop shipping.' : 'Invalid item id for backorder.';
            return false;
        }
        if (request()->get('type') == 'dropship' && ($salesOrderItemDetail->invoiced || $salesOrderItemDetail->packed)) {
            $this->message = 'Invalid item id for drop shipping.';
            return false;
        }
        if (request()->get('type') == 'dropship' && $salesOrderItemDetail->quantity != $value['quantity']) {
            $this->message = 'Invalid item quantity for drop shipping.';
            return false;
        }
        if (request()->get('type') == 'backorder') {
            $stockPreferenceAccounting = with(new PreferenceService())->getStockPreference()->preferences->accounting;
            $itemStock = Stock::where('item_id', $value['id'])->where('warehouse_id', request()->get('warehouse_id'))->first();
            $itemCurrentQuantity = 0;
            if ($itemStock) {
                $itemCurrentQuantity = $stockPreferenceAccounting ? $itemStock->accounting_quantity : $itemStock->physical_quantity;
            }
            $allowedQuantityToBackorder = $salesOrderItemDetail->quantity - $itemCurrentQuantity;
            if ($allowedQuantityToBackorder != $value['quantity']) {
                $this->message = 'Invalid item quantity for backorder.';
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
        return $this->message;
    }
}
