<?php

namespace App\Rules\Package;

use Illuminate\Contracts\Validation\Rule;
use App\Models\Package\PackageItemDetail;
use App\Models\SalesOrder\SalesOrderItemDetail;

class PackageUpdateItemQuantityCheck implements Rule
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
        if (empty($value['sales_order_item_detail_id'])) {
            return;
        }
        $salesItemDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if( !$salesItemDetail )
        {
            $this->errorMessage = 'Invalid sales order item id selected to package from sales order.';
            return false;
        }
        $packageItemDetail = PackageItemDetail::where('package_id', request()->instance()->id)
            ->where('sales_order_item_detail_id', $value['sales_order_item_detail_id'])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        /*if(!$packageItemDetail)
        {
            $this->errorMessage = 'package details not found.';
            return false;
        }*/
        $packed_quantity = (($packageItemDetail) ? $packageItemDetail->quantity : 0);
        $availAbleQuantity = $salesItemDetail->quantity - $salesItemDetail->packed + $packed_quantity;
        if( $value['quantity'] > $availAbleQuantity)
        {
            $this->errorMessage = 'Package quantity of '.$salesItemDetail->item_name.' shouldn\'t be greater then sale order quantity';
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
        return $this->errorMessage;
    }
}
