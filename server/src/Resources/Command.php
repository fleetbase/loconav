<?php

namespace Fleetbase\Loconav\Resources;

use Fleetbase\Loconav\LoconavAdapter;
use Fleetbase\Loconav\LoconavResource;
use Fleetbase\Support\Utils;

/**
 * @property \Fleetbase\Loconav\LoconavAdapter $adapter
 */
class Command extends LoconavResource
{
    public string $name = '';

    public function send(Device $device, array $properties = [])
    {
        return $this->adapter->post('gw/devices/' . $device->id . '/commands', [
            [
                'name'       => $this->name,
                'properties' => Utils::createObject($properties),
            ],
        ]);
    }

    public static function execute(string $deviceId, string $commandName, array $properties = [])
    {
        $adapter = new LoconavAdapter();

        return $adapter->post('gw/devices/' . $deviceId . '/commands', [
            [
                'name'       => $commandName,
                'properties' => Utils::createObject($properties),
            ],
        ]);
    }
}
