<?php

namespace Fleetbase\Loconav\Observers;

use Exception;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Loconav\Adapters\Stream;

class VehicleDeviceObserver
{
    /**
     * Handle the Vehicle "created" event.
     *
     * @return void
     */
    public function created(VehicleDevice $vehicleDevice)
    {
        if ($vehicleDevice->device_provider === 'loconav') {
            try {
                Stream::assignDevice($vehicleDevice->device_id);
            } catch (\Exception $e) {
                throw $e;
            }
        }
    }

    /**
     * Handle the Vehicle "created" event.
     *
     * @return void
     */
    public function deleted(VehicleDevice $vehicleDevice)
    {
        if ($vehicleDevice->device_provider === 'loconav') {
            try {
                Stream::removeDevice($vehicleDevice->device_id);
            } catch (\Exception $e) {
                // Silence the exception for now.
            }
        }
    }
}
