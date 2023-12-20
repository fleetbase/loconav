<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\VehicleDeviceEvent;

class AlertSubscriptionObserver
{
    /**
     * Handle the VehicleDeviceEvent "created" event.
     *
     * @param VehicleDevice $vehicleDevice
     * @return void
     */
    public function created(VehicleDeviceEvent $vehicleDeviceEvent)
    {
        // do code
    }

    /**
     * Handle the VehicleDevice "created" event.
     *
     * @param VehicleDeviceEvent $vehicleDevice
     * @return void
     */
    public function updated(VehicleDeviceEvent $vehicleDeviceEvent)
    {
        // do code
    }

    /**
     * Handle the VehicleDevice "deleted" event.
     *
     * @param VehicleDeviceEvent $vehicleDevice
     * @return void
     */
    public function deleted(VehicleDeviceEvent $vehicleDeviceEvent)
    {
        // do code
    }
}
