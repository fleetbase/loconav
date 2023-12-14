<?php

namespace Fleetbase\Loconav\Adapters;

use Fleetbase\Loconav\LoconavAdapter;

/**
 * Class Driver.
 *
 * Represents a Driver resource in the Loconav API.
 */
class Driver extends LoconavAdapter
{
    /**
     * The endpoint URL segment for the Driver resource.
     */
    public string $endpoint = 'drivers';

    /**
     * Fetch all drivers with optional parameters.
     *
     * @param array $params optional parameters to filter the drivers
     *
     * @return \Illuminate\Support\Collection the result from the Loconav API
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Driver::class, true)->get('/', $params);
    }

    /**
     * Update driver with provided data payload.
     *
     * @param string  $id the id of the driver to update
     * @param array  $data the data to use for updating the driver
     *
     * @return \Fleetbase\Loconav\Resources\Driver the response data from the Loconav API
     */
    public static function create(array $data = []): ?\Fleetbase\Loconav\Resources\Driver
    {
        $data = [
            'drivers' => $data
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Driver::class, true)->post('/', $data);
    }

    /**
     * Update driver with provided data payload.
     *
     * @param string  $id the id of the driver to update
     * @param array  $data the data to use for updating the driver
     *
     * @return \Fleetbase\Loconav\Resources\Driver the response data from the Loconav API
     */
    public static function createOne(array $data = []): ?\Fleetbase\Loconav\Resources\Driver
    {
        $data = [
            'drivers' => [$data]
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Driver::class)->post('/', $data);
    }

    /**
     * Update driver with provided data payload.
     *
     * @param string  $id the id of the driver to update
     * @param array  $data the data to use for updating the driver
     *
     * @return \Fleetbase\Loconav\Resources\Driver the response data from the Loconav API
     */
    public static function update(string $id, array $data = []): ?\Fleetbase\Loconav\Resources\Driver
    {
        $data = [
            'drivers' => [
                array_merge(['id' => $id], $data)
            ]
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Driver::class, true)->put('/', $data);
    }

    /**
     * Delete a driver using the provided ID.
     *
     * @param string $id the ID of the device to delete
     *
     * @return \Fleetbase\Loconav\Resources\Driver the result from the Loconav API
     */
    public static function delete(string $id): ?\Fleetbase\Loconav\Resources\Driver
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Vehicle::class)->delete('/', ['driver_id' => $id]);
    }

    /**
     * Fetch a driver by its ID.
     *
     * @param string $id the ID of the driver to fetch
     *
     * @return \Fleetbase\Loconav\Resources\Driver the response data from the Loconav API
     */
    public static function getById(string $id): ?\Fleetbase\Loconav\Resources\Driver
    {
        return static::all()->first(function ($driver) use ($id) {
            return data_get($driver, 'id') === $id;
        });
    }

    /**
     * Fetch a driver by its name.
     *
     * @param string $driverName The name of the driver to fetch.
     *
     * @return \Fleetbase\Loconav\Resources\Driver|null The response data from the Loconav API or null if not found.
     */
    public static function getDriverByName(string $driverName): ?\Fleetbase\Loconav\Resources\Driver
    {
        return static::all()->first(function ($driver) use ($driverName) {
            $apiDriverName = data_get($driver, 'name');
            return strcasecmp($apiDriverName, $driverName) === 0;
        });
    }

    // /**
    //  * Fetch a driver by its name.
    //  *
    //  * @param string $driverName The name of the driver to fetch.
    //  *
    //  * @return \Fleetbase\Loconav\Resources\Driver|null The response data from the Loconav API or null if not found.
    //  */
    // public static function getDriverByName(string $driverName): ?\Fleetbase\Loconav\Resources\Driver
    // {
    //     return static::all()->first(function ($driver) use ($driverName) {
    //         return data_get($driver, 'name') === $driverName;
    //     });
    // }

    /**
     * assign a driver to a vehicle.
     *
     * @param string $driverId  the Driver Id of the driver to assign
     * @param string $vehicleId  the vehicle id to which the driver will be assigned
     *
     * @return \Fleetbase\Loconav\Resources\Driver the response data from the Loconav API
     */
    public static function assignDriverToVehicle(string $driverId, string $vehicleId): ?\Fleetbase\Loconav\Resources\Driver
    {
        $data =
            [
                'vehicle_id' => $vehicleId,
                'driver_id' => $driverId,
                'action' => 'ASSIGN_VEHICLE',
            ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);
    }

    /**
     * Unassign a driver from a vehicle.
     *
     * @param string $driverId  the Driver Id of the driver to assign
     * @param string $vehicleId  the vehicle id to which the device will be assigned
     *
     * @return \Fleetbase\Loconav\Resources\Device the response data from the Loconav API
     */
    public static function unassignDriverToVehicle(string $driverId, string $vehicleId): ?\Fleetbase\Loconav\Resources\Driver
    {
        $data =
            [
                'vehicle_id' => $vehicleId,
                'driver_id' => $driverId,
                'action' => 'UNASSIGN_VEHICLE',
            ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Device::class)->put('action', $data);
    }
}
