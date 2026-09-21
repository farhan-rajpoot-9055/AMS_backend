<?php

namespace App\Rules\Receive;

use Illuminate\Contracts\Validation\Rule;
use App\Models\PurchaseOrder\PurchaseOrder;

class PurchaseOrderReceiveItemCheck implements Rule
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
        if (request()->get('type') == 'billed') {
            return true;
        }
        if (!isset($value['purchase_order_item_detail_id'])) {
            return;
        }
        $purchaseOrderItemListStat = PurchaseOrder::getPurchaseOrderItemListStat(request()->instance()->id, $value['purchase_order_item_detail_id'])->toArray();
        if (!$purchaseOrderItemListStat) {
            $this->message = 'Invalid purchase order item id to receive item from purchase order.';
            return false;
        }
        if (request()->instance()->id != $purchaseOrderItemListStat[0]['purchase_order_id']) {
            $this->message = 'Invalid purchase order item id to receive item from purchase order.';
            return false;
        }
        if ($value['quantity'] > $purchaseOrderItemListStat[0]['quantity_receivable_without_billed']) {
            $this->message = 'Receive quantity ('.$value['quantity'].') can not be more than purchase quantity('.$purchaseOrderItemListStat[0]['quantity_receivable_without_billed'].') to receive against item (SKU: '.$purchaseOrderItemListStat[0]['item_sku'].').';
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
        return $this->message;
    }
}
