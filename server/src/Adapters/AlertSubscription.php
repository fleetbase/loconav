<?php

namespace Fleetbase\Loconav\Adapters;

use Fleetbase\Loconav\LoconavAdapter;

/**
 * Class Device.
 *
 * Represents a Device resource in the Loconav API.
 */
class AlertSubscription extends LoconavAdapter
{
    /**
     * The endpoint URL segment for the Device resource.
     */
    public string $endpoint = 'alerts/subscriptions';

    /**
     * Fetch all devices with optional parameters.
     *
     * @param array $params optional parameters to filter the devices
     *
     * @return \Illuminate\Support\Collection the result from the Loconav API
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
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
}
