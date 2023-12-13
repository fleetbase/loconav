<?php

namespace Fleetbase\Loconav\Adapters;

use Fleetbase\Loconav\LoconavAdapter;

/**
 * Class Vehicle.
 *
 * Represents a Vehicle resource in the Loconav API.
 */
class Vehicle extends LoconavAdapter
{
    /**
     * The endpoint URL segment for the Vehicle resource.
     */
    public string $endpoint = 'vehicles';

    /**
     * Fetch all vehicles with optional parameters.
     *
     * @param array $params optional parameters to filter the vehicles
     *
     * @return \Illuminate\Support\Collection the result from the Loconav API
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Vehicle::class, true)->get('/', $params);
    }

    /**
     * Update vehicle with provided data payload.
     *
     * @param string  $id the id of the vehicle to update
     * @param array  $data the data to use for updating the vehicle
     *
     * @return \Fleetbase\Loconav\Resources\Vehicle the response data from the Loconav API
     */
    public static function create(array $data = []): ?\Fleetbase\Loconav\Resources\Vehicle
    {
        $data = [
            'vehicles' => $data
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Vehicle::class, true)->post('/', $data);
    }

    /**
     * Update vehicle with provided data payload.
     *
     * @param string  $id the id of the vehicle to update
     * @param array  $data the data to use for updating the vehicle
     *
     * @return \Fleetbase\Loconav\Resources\Vehicle the response data from the Loconav API
     */
    public static function createOne(array $data = []): ?\Fleetbase\Loconav\Resources\Vehicle
    {
        $data = [
            'vehicles' => [$data]
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Vehicle::class)->post('/', $data);
    }

    /**
     * Update vehicle with provided data payload.
     *
     * @param string  $id the id of the vehicle to update
     * @param array  $data the data to use for updating the vehicle
     *
     * @return \Fleetbase\Loconav\Resources\Vehicle the response data from the Loconav API
     */
    public static function update(string $id, array $data = []): ?\Fleetbase\Loconav\Resources\Vehicle
    {
        $data = [
            'vehicles' => [
                array_merge(['id' => $id], $data)
            ]
        ];

        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Vehicle::class, true)->put('/', $data);
    }

    /**
     * Delete a vehicle by id
     *
     * @param string  $id the id of the vehicle to delete
     *
     * @return \Fleetbase\Loconav\Resources\Vehicle the response data from the Loconav API
     */
    public static function delete(string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Vehicle
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Vehicle::class)->delete('/', ['vehicle_number' => $vehicleNumber]);
    }

    /**
     * Fetch a vehicle by its ID.
     *
     * @param string $id the ID of the vehicle to fetch
     *
     * @return \Fleetbase\Loconav\Resources\Vehicle the response data from the Loconav API
     */
    public static function getById(string $id): ?\Fleetbase\Loconav\Resources\Vehicle
    {
        return static::all()->first(function ($vehicle) use ($id) {
            dd($vehicle);
            return data_get($vehicle, 'id') === $id;
        });
    }

    /**
     * Fetch a vehicle by its ID.
     *
     * @param string $id the ID of the vehicle to fetch
     *
     * @return \Fleetbase\Loconav\Resources\Vehicle the response data from the Loconav API
     */
    public static function getVehicleByNumber(string $id): ?\Fleetbase\Loconav\Resources\Vehicle
    {
        return static::all()->first(function ($vehicle) use ($id) {
            return data_get($vehicle, 'number') === strtoupper($id);
        });
    }
}
