<?php

namespace Fleetbase\Loconav\Expansions;

use Fleetbase\Build\Expansion;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Loconav\Adapters\Vehicle;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

class VehicleModelExpansion implements Expansion
{
    /**
     * Get the target class to expand.
     *
     * @return string|Class
     */
    public static function target()
    {
        return \Fleetbase\FleetOps\Models\Vehicle::class;
    }

    public function createLoconavLink()
    {
        return function () {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            try {
                $link = Vehicle::createOne([
                    'number' => $this->uuid,
                    'chassis_number' => $this->plate_number,
                    'make' => $this->make,
                    'model' => (int) $this->year,
                    'provider' => [
                        'name' => 'Fleetbase',
                        'enabled' => true,
                    ],
                ]);
            } catch (\Throwable $e) {
                $reason = $e->getMessage();
                // if the vehicle already exists in loconav then fetch the details
                // $reason = 'Validation failed: Registration Number Number already taken'
                if (Str::contains($reason, 'Number already taken')) {
                    // get the linked resouce from the vehicle adapter
                    $link = Vehicle::getVehicleByNumber($this->uuid);
                }
            }

            if ($link) {
                $this->updateMetaProperties([
                    'loconav_enabled' => true,
                    'loconav_id' => data_get($link, 'id'),
                    'loconav_number' => data_get($link, 'number'),
                ]);
            }

            $this->loconavInstance = $link;
            return $this;
        };
    }

    public function updateLoconavLink()
    {
        return function () {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            /** @var string|null $loconavId - the loconav id for the vehicle being updated */
            $loconavId = $this->getMeta('loconav_id');

            if ($loconavId) {
                // when a new vehicle is created in fleetbase also create a record of the vehicle in loconav
                Vehicle::update($loconavId, [
                    'number' => $this->uuid,
                    'chassis_number' => $this->plate_number,
                    'make' => $this->make,
                    'model' => (int) $this->year,
                    'provider' => [
                        'name' => 'Fleetbase',
                        'enabled' => true,
                    ],
                ]);
            } else {
                return $this->createLoconavLink();
            }

            return $this;
        };
    }

    public function deleteLoconavLink()
    {
        return function () {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            /** @var string|null $loconavNumber - the loconav id for the vehicle being deleted */
            $loconavNumber = $this->getMeta('loconav_number');

            // edge case if no loconav number is set, we know it should be vehicl uuid but uppercase
            if (!$loconavNumber) {
                $loconavNumber = strtoupper($this->uuid);
            }

            if ($loconavNumber) {
                Vehicle::delete($loconavNumber);
            }

            return $this;
        };
    }

    public function getLoconavInstance()
    {
        return function () {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            // check for existing loconav instance
            if ($this->loconavInstance) {
                return $this->loconavInstance;
            }

            // get the loconav id
            $loconavId = $this->getMeta('loconav_id');

            // if no loconav id create link and return it
            if ($loconavId) {
                $this->createLoconavLink();
                return $this->getLoconavInstance();
            }

            // if none existing fetch and then set and return
            $link = Device::getById($loconavId);

            if ($link) {
                $this->loconavInstance = $link;
                return $this;
            }

            return null;
        };
    }

    public function assignLoconavDevice()
    {
        return function (VehicleDevice $vehicleDevice) {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            /** @var string|null $loconavNumber */
            $loconavNumber = $this->getMeta('loconav_number');

            // edge case if no loconav number is set, we know it should be vehicl uuid but uppercase
            if (!$loconavNumber) {
                $loconavNumber = strtoupper($this->uuid);
            }

            if ($loconavNumber) {
                Device::assign($vehicleDevice->serial_number, $loconavNumber);
            }
        };
    }

    public function forceAssignLoconavDevice()
    {
        return function (VehicleDevice $vehicleDevice) {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            /** @var string|null $loconavNumber */
            $loconavNumber = $this->getMeta('loconav_number');

            // edge case if no loconav number is set, we know it should be vehicl uuid but uppercase
            if (!$loconavNumber) {
                $loconavNumber = strtoupper($this->uuid);
            }

            if ($loconavNumber) {
                Device::forceAssign($vehicleDevice->serial_number, $loconavNumber);
            }
        };
    }

    public function unassignLoconavDevice()
    {
        return function (VehicleDevice $vehicleDevice) {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            /** @var string|null $loconavNumber */
            $loconavNumber = $this->getMeta('loconav_number');

            // edge case if no loconav number is set, we know it should be vehicl uuid but uppercase
            if (!$loconavNumber) {
                $loconavNumber = strtoupper($this->uuid);
            }

            if ($loconavNumber) {
                Device::unassign($vehicleDevice->serial_number, $loconavNumber);
            }
        };
    }

    public function getActiveVehicleDevices()
    {
        return function () {
            /** @var \Fleetbase\FleetOps\Models\Vehicle $this */
            /** @var string|null $loconavNumber */
            $loconavNumber = $this->getMeta('loconav_number');

            // edge case if no loconav number is set, we know it should be vehicle UUID but uppercase
            if (!$loconavNumber) {
                $loconavNumber = strtoupper($this->uuid);
            }

            if ($loconavNumber) {
                // Fetch all devices associated with the Loconav vehicle
                $allDevices = Device::getBySerialNumber($loconavNumber);

                // Convert the array to a Collection
                $allDevices = new Collection($allDevices);

                // Log the retrieved devices (for debugging purposes)
                logger()->info('All Devices:', $allDevices->toArray());

                // Filter active devices based on your criteria (e.g., check device status)
                $activeDevices = $allDevices->filter(function ($device) {
                    // Log each device (for debugging purposes)
                    logger()->info('Device Status:', data_get($device, 'status'));

                    // Replace this condition with your actual check for active devices
                    return data_get($device, 'status') === 'active';
                });

                // Log the filtered devices (for debugging purposes)
                logger()->info('Active Devices:', $activeDevices->toArray());

                return $activeDevices;
            }

            return null;
        };
    }
}
