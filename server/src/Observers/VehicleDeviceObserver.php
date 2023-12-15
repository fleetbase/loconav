<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\VehicleDevice;

class VehicleDeviceObserver
{
    /**
     * Handle the VehicleDevice "created" event.
     *
     * @param VehicleDevice $vehicleDevice
     * @return void
     */
    public function created(VehicleDevice $vehicleDevice)
    {
        try {
            $vehicleDevice->getVehicle(function ($vehicle) use ($vehicleDevice) {
                $vehicle->forceAssignLoconavDevice($vehicleDevice);
            });
        } catch (\Throwable $e) {
            VehicleDevice::withoutEvents(function () use ($vehicleDevice) {
                $vehicleDevice->delete();
            });

            throw $e;
        }
    }

    /**
     * Handle the VehicleDevice "deleted" event.
     *
     * @param VehicleDevice $vehicleDevice
     * @return void
     */
    public function deleted(VehicleDevice $vehicleDevice)
    {
        try {
            $vehicleDevice->getVehicle(function ($vehicle) use ($vehicleDevice) {
                $vehicle->unassignLoconavDevice($vehicleDevice);
            });
        } catch (\Throwable $e) {
            // do nothing
        }
    }
}
