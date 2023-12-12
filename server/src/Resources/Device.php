<?php

namespace Fleetbase\Loconav\Resources;

use Fleetbase\Loconav\LoconavResource;

/**
 * @property \Fleetbase\Loconav\Adapters\Device $adapter
 */
class Device extends LoconavResource
{
    public string $device_type_id = '';

    public function update(array $data)
    {
        return $this->adapter->update($this->id, $data);
    }

    public function getCommands()
    {
        return $this->adapter->commands($this->getAttribute('device_type_id'));
    }

    public function sendCommand(Command $command, array $properties = [])
    {
        return $command->send($this, $properties);
    }

    /**
     * Checks if a stream with the specified ID exists for the given device.
     *
     * This method utilizes the `streams` method to obtain a collection of streams
     * for this device, and then employs the `contains` method on the
     * collection to determine if a stream with the specified stream ID exists within
     * that collection.
     *
     * @param string $streamId the ID of the stream to look for
     *
     * @return bool true if a stream with the specified ID exists for the given device, false otherwise
     */
    public function hasStream(string $streamId): bool
    {
        return $this->adapter->hasStream($this->id, $streamId);
    }

    public function assign(string $vehicleNumber)
    {
        return $this->adapter->assign($this->id, $vehicleNumber);
    }

    public function unassign()
    {
        return $this->adapter->unassign($this->id);
    }

    public function assignForce(string $vehicleNumber)
    {
        return $this->adapter->assignForce($this->id, $vehicleNumber);
    }
    
}
