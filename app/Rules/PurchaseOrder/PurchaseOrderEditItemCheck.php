<?php

namespace App\Rules\PurchaseOrder;

use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use Illuminate\Contracts\Validation\Rule;

class PurchaseOrderEditItemCheck implements Rule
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
        if (
            !isset($value['purchase_order_item_detail_id']) ||
            !isset($value['id'])
        ) {
            return;
        }
        $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $value['purchase_order_item_detail_id'])
            ->where('purchase_order_id', request()->instance()->id)
            ->where('item_id', $value['id'])
            ->first();
        if (!$purchaseOrderItemDetail) {
            $this->message = "Invalid purchase order item.";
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
