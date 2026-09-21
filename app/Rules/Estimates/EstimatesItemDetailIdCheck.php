<?php

namespace App\Rules\Estimates;

use App\Models\Estimates\EstimatesItemDetail;
use Illuminate\Contracts\Validation\Rule;

class EstimatesItemDetailIdCheck implements Rule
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
            !isset($value['estimates_item_detail_id'])
        ) {
            return;
        }
        $item = Item::find($value['id']);
        if (!$item) {
            $this->message = 'item not exist.';
            return false;
        }
        if (isset($value['sales_order_item_detail_id'])) {
            $estimatesItemDetail = EstimatesItemDetail::with(['estimates'])->where('id', $value['estimates_item_detail_id'])
                ->where('estimates_id', request()->instance()->id)
                ->where('item_id', $value['id'])
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->whereNull('deleted_at')
                ->first();
            if (!$estimatesItemDetail) {
                $this->message = 'Invalid Estimates item id selected from sales order.';
                return false;
            }
            if ($estimatesItemDetail->estimates->status == 'void') {
                $this->message = 'Cannot update void estimates.';
                return false;
            }
            if ($estimatesItemDetail->estimates->status == 'onhold') {
                $this->message = 'Cannot update onhold estimates';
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
