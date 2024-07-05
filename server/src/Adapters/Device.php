<?php

namespace Fleetbase\Loconav\Adapters;

use Fleetbase\Loconav\LoconavAdapter;

/**
 * Class Device.
 *
 * Represents a Device resource in the Loconav API.
 */
class Device extends LoconavAdapter
{
    /**
     * The endpoint URL segment for the Device resource.
     */
    public string $endpoint = 'devices';

    /**
     * Fetch all devices with optional parameters.
     *
     * @param array $params optional parameters to filter the devices
     *
     * @return \Illuminate\Support\Collection the result from the Loconav API
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
        $params['serial_number'] = '0350544503407341'; // temporary
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class, true)->get('/', $params);
    }

    /**
     * Update devices with provided data payload.
     *
     * @param array  $data the data to use for updating the device
     *
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function update(array $data = []): ?\Fleetbase\Loconav\Resources\Device
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class, true)->put('/', $data);
    }

    /**
     * Fetch a device by its ID.
     *
     * @param string $id the ID of the device to fetch
     *
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function getById(string $id): ?\Fleetbase\Loconav\Resources\Device
    {
        return static::all()->first(function ($device) use ($id) {
            return data_get($device, 'id') === $id;
        });
    }

    /**
     * Get a device by its Serial Number.
     *
     * @param string $serialNumber the Serial Number of the device to fetch
     *
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function getBySerialNumber(string $serialNumber): ?\Fleetbase\Loconav\Resources\Device
    {
        return static::all()->first(function ($device) use ($serialNumber) {
            return data_get($device, 'serial_number') === $serialNumber;
        });
    }

    /**
     * Assign a device to a vehicle.
     *
     * @param string $deviceSerialNumber  the Serial Number of the device to assign
     * @param string $vehicleNumber  the vehicle number to which the device will be assigned
     *
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function assign(string $deviceSerialNumber, string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Device
    {
        $data = [
            'vehicles' => [
                [
                    'vehicle_number' => $vehicleNumber,
                    'device_id' => $deviceSerialNumber,
                    'action' => 'ASSIGN',
                ],
            ],
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);
    }

    /**
     * Unassign a device from a vehicle.
     *
     * @param string $deviceSerialNumber  the Serial Number of the device to assign
     * @param string $vehicleNumber  the vehicle number to which the device will be assigned
     *
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function unassign(string $deviceSerialNumber, string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Device
    {
        $data = [
            'vehicles' => [
                [
                    'vehicle_number' => $vehicleNumber,
                    'device_id' => $deviceSerialNumber,
                    'action' => 'UN_ASSIGN',
                ],
            ],
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);
    }

    // /**
    //  * Assign a device to a vehicle forcefully, deleting any active devices.
    //  *
    //  * @param string $deviceSerialNumber  the Serial Number of the device to assign
    //  * @param string $vehicleNumber  the vehicle number to which the device will be forcefully assigned
    //  *
    //  * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
    //  */
    // public static function forceAssign(string $deviceSerialNumber, string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Device
    // {
    //     $currentDevice = static::getByVehicleNumber($vehicleNumber);
    //     if ($currentDevice) {
    //         static::unassignDevice(data_get($currentDevice, 'serial_number'));
    //     }

    //     $data = [
    //         'vehicles' => [
    //             [
    //                 'vehicle_number' => $vehicleNumber,
    //                 'device_id' => $deviceSerialNumber,
    //                 'action' => 'ASSIGN_FORCE',
    //             ],
    //         ],
    //     ];

    //     return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);
    // }

    /**
     * Assign a device to a vehicle forcefully, deleting any active devices.
     *
     * @param string $deviceSerialNumber  the Serial Number of the device to assign
     * @param string $vehicleNumber  the vehicle number to which the device will be forcefully assigned
     *
     * @return \Fleetbase\Loconav\Resources\Device|null the response data from the Loconav API
     */
    public static function forceAssign(string $deviceSerialNumber, string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Device
    {
        // Check if there is any active device on the vehicle
        $currentDevice = static::getByVehicleNumber($vehicleNumber);

        if ($currentDevice) {
            // Unassign the current device if present
            static::unassignDevice(data_get($currentDevice, 'serial_number'));
        }

        // Continue with the forceAssign logic, even if the device is not active
        $data = [
            'vehicles' => [
                [
                    'vehicle_number' => $vehicleNumber,
                    'device_id' => $deviceSerialNumber,
                    'action' => 'ASSIGN_FORCE',
                ],
            ],
        ];

        // Perform the API request
        $response = static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);

        // Check if the response is valid
        if (is_array($response) && isset($response['data']) && is_array($response['data'])) {
            // Return the first item in the 'data' array (assuming it's the device)
            $deviceData = reset($response['data']);

            // Create a Device resource object and return it
            return new \Fleetbase\Loconav\Resources\Device($deviceData);
        } else {
            // Handle the case where force assignment failed
            // Log an error, throw an exception, or take appropriate action

            // Log additional information for debugging
            $errorDetails = [
                'device_serial_number' => $deviceSerialNumber,
                'vehicle_number' => $vehicleNumber,
                'response' => $response,
            ];

            // Log the error details
            error_log("Force Assign Error: " . json_encode($errorDetails));

            // If the device is inactive, you may want to perform additional actions here
            $device = static::getBySerialNumber($deviceSerialNumber);
            if ($device && !data_get($device, 'is_active')) {
                // Handle inactive device scenario
                // You may want to log this information or take other actions
            }

            return null;
        }
    }


    /**
     * Get the device associated with a vehicle by vehicle number.
     *
     * @param string $vehicleNumber  the vehicle number to get the device for
     *
     * @return \Fleetbase\Loconav\Resources\Device|null the device associated with the specified vehicle
     */
    public static function getByVehicleNumber(string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Device
    {
        return static::all()->first(function ($device) use ($vehicleNumber) {
            return data_get($device, 'vehicle_number') === $vehicleNumber;
        });
    }

    /**
     * Unassign a device from its current installation.
     *
     * @param string $deviceSerialNumber  the Serial Number of the device to unassign
     * 
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function unassignDevice(string $deviceSerialNumber): ?\Fleetbase\Loconav\Resources\Device
    {
        $data = [
            'devices' => [
                [
                    'device_id' => $deviceSerialNumber,
                    'action' => 'UN_ASSIGN',
                ],
            ],
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);
    }
}
