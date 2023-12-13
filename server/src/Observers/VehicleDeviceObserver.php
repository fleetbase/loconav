<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Loconav\Loconav;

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
            $this->assignDevice($vehicleDevice);
        } catch (\Exception $e) {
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
            $this->unassignDevice($vehicleDevice);
        } catch (\Exception $e) {
        }
    }

    /**
     * Assign a device to a vehicle.
     *
     * @param VehicleDevice $vehicleDevice
     * @return void
     */
    private function assignDevice(VehicleDevice $vehicleDevice)
    {
        $deviceId = $vehicleDevice->device_id;
        $vehicleNumber = $vehicleDevice->vehicle_number;

        $data = [
            'vehicles' => [
                [
                    'vehicle_number' => $vehicleNumber,
                    'device_id' => $deviceId,
                    'action' => 'ASSIGN',
                ],
            ],
        ];

        $this->sendApiRequest('put', 'devices/action', $data);
    }

    /**
     * Unassign a device from a vehicle.
     *
     * @param VehicleDevice $vehicleDevice
     * @return void
     */
    private function unassignDevice(VehicleDevice $vehicleDevice)
    {
        $deviceId = $vehicleDevice->device_id;

        $data = [
            'vehicles' => [
                [
                    'device_id' => $deviceId,
                    'action' => 'UN_ASSIGN',
                ],
            ],
        ];

        $this->sendApiRequest('put', 'devices/action', $data);
    }

    /**
     * Send an API request to Loconav.
     *
     * @param string $method
     * @param string $endpoint
     * @param array $data
     * @return void
     */
    private function sendApiRequest(string $method, string $endpoint, array $data)
    {
        // Additional logic for authentication or headers if needed
        Loconav::instance()->{$method}($endpoint, $data);
    }
}
