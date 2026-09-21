<?php

namespace App\Observers\PurchaseOrder;

use App\Models\Currency\Currency;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Services\PurchaseOrder\PurchaseOrderService;

class PurchaseOrderObserver
{

    /**
     * Handle the purchase order "created" event.
     *
     * @param PurchaseOrder $purchaseOrder
     */
    public function created(PurchaseOrder $purchaseOrder)
    {
        with(new PurchaseOrderService())->logActivity(
            $purchaseOrder,
            'created',
            'Purchase Order '.$purchaseOrder->purchase_order_no.' created of amount ' .Currency::find($purchaseOrder->currency_id)->symbol.$purchaseOrder->total
        );
    }

    /**
     * Handle the purchase order "updated" event.
     *
     * @param PurchaseOrder $purchaseOrder
     */
    public function updated(PurchaseOrder $purchaseOrder)
    {
        with(new PurchaseOrderService())->logActivity(
            $purchaseOrder,
            'updated',
            'Purchase Order ' . $purchaseOrder->purchase_order_no . ' updated'
        );
        with(new PurchaseOrderService())->handlePurchaseOrderUpdated($purchaseOrder);
    }

    /**
     * Handle the purchase order "deleted" event.
     *
     * @param PurchaseOrder $purchaseOrder
     */
    public function deleted(PurchaseOrder $purchaseOrder)
    {
        with(new PurchaseOrderService())->logActivity(
            $purchaseOrder,
            'deleted',
            'Purchase Order ' . $purchaseOrder->purchase_order_no . ' deleted'
        );
    }

    /**
     * Handle the purchase order "restored" event.
     *
     * @param PurchaseOrder $purchaseOrder
     */
    public function restored(PurchaseOrder $purchaseOrder)
    {
        //
    }

    /**
     * Handle the purchase order "force deleted" event.
     *
     * @param PurchaseOrder $purchaseOrder
     */
    public function forceDeleted(PurchaseOrder $purchaseOrder)
    {
        //
    }
}
