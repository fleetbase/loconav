<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Loconav\Adapters\Device;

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
        if ($vehicleDevice->device_provider === 'loconav') {
            $vehicleNumber = $vehicleDevice->vehicle->uuid;
            $deviceId = $vehicleDevice->device_id;

            // Assign the device to the vehicle
            try {
                $device = Device::assign($deviceId, $vehicleNumber);
            } catch (\Exception $e) {
                // Handle the exception based on your strategy
            }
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
        if ($vehicleDevice->device_provider === 'loconav') {
            $deviceId = $vehicleDevice->device_id;

            // Unassign the device from the vehicle
            try {
                $device = Device::unassign($deviceId);
            } catch (\Exception $e) {
                // Handle the exception based on your strategy
            }
        }
    }
}
