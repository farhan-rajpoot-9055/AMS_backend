<?php

namespace App\Rules\Invoice;

use App\Models\Estimates\Estimates;
use App\Models\Estimates\EstimatesItemDetail;
use Illuminate\Contracts\Validation\Rule;
use App\Models\Item\Item;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Invoice\InvoiceItemDetail;

class InvoiceUpdateItemCheck implements Rule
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
//        dd($value);
        if (
            !isset($value['id']) ||
            !isset($value['quantity']) ||
            !isset($value['rate'])
        ) {
            return;
        }
        $finalIndex = (int) str_replace("items.", "", $attribute) + 1;
        $item = Item::find($value['id']);
        if (!$item) {
            return;
        }
        if ($item->inventory_type == 'inventory' && !isset($value['warehouse_id'])) {
            $this->message = 'Warehouse id is required for this item.';
            return false;
        }
        if (isset($value['invoice_item_detail_id'])) {
            $invoiceItemDetail = InvoiceItemDetail::where('invoice_id', request()->instance()->id)
                ->where('item_id', $value['id'])
                ->where('id', $value['invoice_item_detail_id'])
                ->first();
            if(!$invoiceItemDetail){
                $this->message = 'Invoice item detail id is invalid.';
                return false;
            }
        }
        if (isset($value['sales_order_item_detail_id'])) {
            $salesOrderItemDetail = SalesOrderItemDetail::with(['salesOrder'])->where('id', $value['sales_order_item_detail_id'])->first();
            if (!$salesOrderItemDetail) {
                $this->message = 'Invalid sales order item id selected to invoice from sales order.';
                return false;
            }
            if ($salesOrderItemDetail->salesOrder->status == 'void') {
                $this->message = 'Cannot add a sales order item from a void sales order.';
                return false;
            }
            if ($salesOrderItemDetail->salesOrder->status == 'onhold') {
                $this->message = 'Cannot add a sales order item from a onhold sales order.';
                return false;
            }
            if ($salesOrderItemDetail->salesOrder->customer_id != request()->get('customer_id')) {
                $this->message = 'Item-' . $finalIndex . ' Cannot add a sales order item from a different customer\'s sales order.';
                return false;
            }
            /*if ($salesOrderItemDetail->salesOrder->warehouse_id != $value['warehouse_id']) {
                $this->message = 'Invalid warehouse for selected sales order item.';
                return false;
            }*/
            $invoiceItemDetail = InvoiceItemDetail::where('invoice_id', request()->instance()->id)
                ->where('item_id', $value['id'])
                ->where('sales_order_item_detail_id', $value['sales_order_item_detail_id'])
                ->first();
            $availAbleQuantity = $salesOrderItemDetail->quantity - $salesOrderItemDetail->invoiced + (isset($invoiceItemDetail->quantity) ? $invoiceItemDetail->quantity : 0);
            if ($value['quantity'] > $availAbleQuantity) {
                $this->message = 'Invoice quantity can not be more than available sales order quantity.';
                return false;
            }
        }
        if (isset($value['estimate_item_detail_id'])) {
            $estimateItemDetail = EstimatesItemDetail::where(['id'=>$value['estimate_item_detail_id'],
                'item_id'=> $value['item_id'], 'organization_id'=>request()->get('_current_organization')->id])->first();
            $estimate = Estimates::where('id', $value['estimate_id'])->first();
            if (!$estimateItemDetail) {
                $this->message = 'Some items may not be matched with estimate items.';
                return false;
            }
            if ($estimate->status == 'draft') {
                $this->message = 'Cannot add an estimate item from a draft estimate.';
                return false;
            }
            if ($estimate->status == 'sent') {
                $this->message = 'Cannot add an estimate item from a sent estimate.';
                return false;
            }
            if ($estimate->status == 'rejected') {
                $this->message = 'Cannot add an estimate item from a rejected estimate.';
                return false;
            }
           
            if ($estimate->customer_id != request()->get('customer_id')) {
                $this->message = 'Item-' . $finalIndex . ' Cannot add an estimate item from a different customer\'s estimate.';
                return false;
            }
            $invoiceItemDetail = InvoiceItemDetail::where('invoice_id', request()->instance()->id)
                ->where('item_id', $value['id'])
                ->where('estimate_item_detail_id', $value['estimate_item_detail_id'])
                ->first();
            $availAbleQuantity = $estimateItemDetail->quantity - $estimateItemDetail->invoiced + (isset($invoiceItemDetail->quantity) ? $invoiceItemDetail->quantity : 0);
            if ($value['quantity'] > $availAbleQuantity) {
                $this->message = 'Invoice quantity can not be more than available estimate quantity.';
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
