<?php

namespace App\Observers\Package;

use App\Models\Package\Shipment;
use App\Services\Package\ShipmentService;

class ShipmentObserver
{
    /**
     * Handle the shipment "created" event.
     *
     * @param  \App\Models\Package\Shipment  $shipment
     * @return void
     */
    public function created( Shipment $shipment)
    {
        // dd($shipment);
        with(new ShipmentService())->logActivity(
            $shipment,
            'created',
            'Shipment ' . $shipment->shipment_no . ' Created'
        );

        with(new ShipmentService())->handleShipmentCreated($shipment);
    }

    /**
     * Handle the shipment "updated" event.
     *
     * @param  \App\Models\Package\Shipment  $shipment
     * @return void
     */
    public function updated(Shipment $shipment)
    {
        // dd($shipment);
        if($shipment->status == 'delivered')
        {
            with(new ShipmentService())->logActivity(
                $shipment,
                'updated',
                'Shipment ' . $shipment->shipment_no . ' Delivered'
            );
            with(new ShipmentService())->handleShipmentDelivered($shipment);
        }
        if($shipment->status == 'shipped')
        {
            with(new ShipmentService())->logActivity(
                $shipment,
                'updated',
                'Shipment ' . $shipment->shipment_no . ' Undelivered'
            );
            with(new ShipmentService())-> handleShipmentUndelivered($shipment);
        }
    }

    /**
     * Handle the shipment "deleted" event.
     *
     * @param  \App\Models\Package\Shipment  $shipment
     * @return void
     */
    public function deleted(Shipment $shipment)
    {
        with(new ShipmentService())->logActivity(
            $shipment,
            'deleted',
            'Shipment ' . $shipment->shipment_no . ' Deleted'
        );
        with(new ShipmentService())->handleShipmentDeleted($shipment);
    }

    /**
     * Handle the shipment "restored" event.
     *
     * @param  \App\Models\Package\Shipment  $shipment
     * @return void
     */
    public function restored(Shipment $shipment)
    {
        //
    }

    /**
     * Handle the shipment "force deleted" event.
     *
     * @param  \App\Models\Package\Shipment  $shipment
     * @return void
     */
    public function forceDeleted(Shipment $shipment)
    {
        //
    }
}
