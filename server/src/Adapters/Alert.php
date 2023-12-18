<?php

namespace Fleetbase\Loconav\Adapters;

use Fleetbase\Loconav\LoconavAdapter;

/**
 * Class Device.
 *
 * Represents a Device resource in the Loconav API.
 */
class Alert extends LoconavAdapter
{
    /**
     * The endpoint URL segment for the Device resource.
     */
    public string $endpoint = 'alerts/subscription';

    /**
     * Fetch all device events with optional parameters.
     *
     * @param array $params optional parameters to filter the device events
     *
     * @return \Illuminate\Support\Collection the result from the Loconav API
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Alert::class, true)->get('/', $params);
    }

    /**
     * Fetch a Device Event by its ID.
     *
     * @param string $id the ID of the Webhook to fetch
     *
     * @return \Fleetbase\Loconav\Resources\Event the response data from the Flespi API
     */
    public static function getById(string $id): ?\Fleetbase\Loconav\Resources\Alert
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Alert::class)->get($id);
    }

    /**
     * Get a event by vehicle number
     *
     * @param string  $id the id of the vehicle to get
     *
     * @return \Fleetbase\Loconav\Resources\Event the response data from the Loconav API
     */
    public static function getByVehicleNumber(string $vehicleNumber): ?\Fleetbase\Loconav\Resources\Alert
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Alert::class)->get('/', ['vehicle_number' => $vehicleNumber]);
    }
    
    /**
     * Create device events with provided data payload.
     *
     * @param array  $data the data to use for updating the device event
     *
     * @return \Fleetbase\Loconav\Resources\Event the response data from the Loconav API
     */
    public static function create(array $data = []): ?\Fleetbase\Loconav\Resources\Alert
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Alert::class, true)->post('/', $data);
    }

    /**
     * Update devices with provided data payload.
     *
     * @param array  $data the data to use for updating the device event
     *
     * @return \Fleetbase\Loconav\Resources\Event the response data from the Loconav API
     */
    public static function update(array $data = []): ?\Fleetbase\Loconav\Resources\Alert
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Alert::class, true)->put('/', $data);
    }

    /**
     * Delete a Webhook using the provided ID.
     *
     * @param string $id the ID of the Webhook to delete
     *
     * @return \Fleetbase\Flespi\Resources\Webhook the result from the Flespi API
     */
    public static function delete(string $id): ?\Fleetbase\Loconav\Resources\Alert
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Loconav\Resources\Alert::class)->delete($id);
    }
}
