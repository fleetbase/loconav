<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\VehicleDevice;
use Illuminate\Support\Str;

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
            $reason = $e->getMessage();

            // check if error is that the device is already "installed" to this vehicle
            if (Str::contains($reason, 'Installable is already installed')) {
                return;
            }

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
