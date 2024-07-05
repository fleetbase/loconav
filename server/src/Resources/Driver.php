<?php

namespace Fleetbase\Loconav\Resources;

use Fleetbase\Loconav\LoconavResource;

/**
 * @property \Fleetbase\Loconav\Adapters\Driver $adapter
 */
class Driver extends LoconavResource
{
    public function assignDriverToVehicle(string $vehicleId)
    {
        return $this->adapter->assignDriverToVehicle($this->id, $vehicleId);
    }

    public function unassignDriverToVehicle(string $vehicleId)
    {
        return $this->adapter->unassignDriverToVehicle($this->id, $vehicleId);
    }
}
