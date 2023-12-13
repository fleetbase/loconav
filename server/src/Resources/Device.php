<?php

namespace Fleetbase\Loconav\Resources;

use Fleetbase\Loconav\LoconavResource;

/**
 * @property \Fleetbase\Loconav\Adapters\Device $adapter
 */
class Device extends LoconavResource
{
    public function assign(string $vehicleNumber)
    {
        return $this->adapter->assign($this->id, $vehicleNumber);
    }

    public function unassign(string $vehicleNumber)
    {
        return $this->adapter->unassign($this->id, $vehicleNumber);
    }

    public function assignForce(string $vehicleNumber)
    {
        return $this->adapter->assignForce($this->id, $vehicleNumber);
    }
}
