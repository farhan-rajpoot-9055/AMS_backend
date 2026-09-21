<?php

namespace App\Rules\PurchaseOrder;

use App\Models\Item\Item;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use Illuminate\Contracts\Validation\Rule;

class PurchaseOrderBillStoreItemCheck implements Rule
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
        if (
            !isset($value['id']) ||
            !isset($value['account_id']) ||
            !isset($value['quantity']) ||
            !isset($value['rate'])
        ) {
            return;
        }
        $item = Item::find($value['id']);
        if (!$item) {
            return;
        }
        if ($item->inventory_type == 'inventory' && !isset($value['warehouse_id']) && !isset($value['purchase_order_item_detail_id'])) {
            $this->message = 'Warehouse id is required for this item.';
            return false;
        }
        if (isset($value['purchase_order_item_detail_id'])) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::with(['purchaseOrder'])
                ->where('id', $value['purchase_order_item_detail_id'])
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if (!$purchaseOrderItemDetail) {
                $this->message = 'Invalid purchase order item id selected to bill from purchase order.';
                return false;
            }
            if ($purchaseOrderItemDetail->item_id != $value['id']) {
                $this->message = 'Item id does not belong to this purchase order item detail.';
                return false;
            }
            if ($purchaseOrderItemDetail->purchaseOrder->type != 'dropship' && $item->inventory_type == 'inventory' && !isset($value['warehouse_id'])) {
                $this->message = 'Warehouse required for this item.';
                return false;
            }
            if (
                $purchaseOrderItemDetail->purchaseOrder->type != 'dropship' &&
                $item->inventory_type == 'inventory' &&
                $purchaseOrderItemDetail->purchaseOrder->warehouse_id != $value['warehouse_id']) {
                $this->message = 'Invalid warehouse for this purchase order item.';
                return false;
            }
            if ($purchaseOrderItemDetail->purchaseOrder->status == 'cancelled') {
                $this->message = 'Cannot add a purchase order item from a cancelled purchase order.';
                return false;
            }
            if ($purchaseOrderItemDetail->purchaseOrder->vendor_id != request()->get('vendor_id')) {
                $this->message = 'Cannot add a purchase order item from a different vendor\'s purchase order.';
                return false;
            }
            $purchaseOrderItemListStat = PurchaseOrder::getPurchaseOrderItemListStat($purchaseOrderItemDetail->purchase_order_id, $value['purchase_order_item_detail_id'])
                ->toArray();
            if ($value['quantity'] > $purchaseOrderItemListStat[0]['quantity_billable_without_received']) {
                $this->message = 'Bill quantity ('.$value['quantity'].') can not be more than ('.$purchaseOrderItemListStat[0]['quantity_billable_without_received'].') to bill against item ('.$item->name.') for purchase order.';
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
