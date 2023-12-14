<?php

namespace Fleetbase\Loconav\Expansions;

use Fleetbase\Build\Expansion;
use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Loconav\Adapters\Driver;
use Fleetbase\Support\Utils;
use Illuminate\Support\Str;

class DriverModelExpansion implements Expansion
{
    /**
     * Get the target class to expand.
     *
     * @return string|Class
     */
    public static function target()
    {
        return \Fleetbase\FleetOps\Models\Driver::class;
    }

    public function updateMetaProperties(array $properties)
    {
        return function () use ($properties) {
            /** @var \Fleetbase\FleetOps\Models\Driver $this */
            foreach ($properties as $key => $value) {
                $this->setAttribute($key, $value);
            }
            $this->save();

            return $this;
        };
    }

    public function createLoconavLink()
    {
        return function () {
            $link = null;
            /** @var \Fleetbase\FleetOps\Models\Driver $this */
            try {
                $link = Driver::createOne([
                    'name' => $this->name,
                    'country_code' => Utils::getModelCountry($this),
                    'phone_number' => $this->phone,
                ]);
            } catch (\Throwable $e) {
                $reason = $e->getMessage();
                // if the driver already exists in loconav then fetch the details
                if (Str::contains($reason, 'Driver already created')) {
                    // get the linked resouce from the driver adapter
                    $link = Driver::getDriverByName($this->name);
                } else {
                    throw $e;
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
            /** @var \Fleetbase\FleetOps\Models\Driver $this */
            $loconavId = $this->loconav_id;

            if ($loconavId) {
                // when a new driver is created in fleetbase also create a record of the driver in loconav
                Driver::update($loconavId, [
                    'name' => $this->name,
                    'country_code' => Utils::getModelCountry($this),
                    'phone_number' => $this->phone_number,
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
            /** @var \Fleetbase\FleetOps\Models\Driver $this */
            /** @var string|null $loconavNumber - the loconav id for the driver being deleted */
            $loconavNumber = $this->getMeta('loconav_number');

            // edge case if no loconav number is set, we know it should be vehicl uuid but uppercase
            if (!$loconavNumber) {
                $loconavNumber = strtoupper($this->uuid);
            }

            if ($loconavNumber) {
                Driver::delete($loconavNumber);
            }

            return $this;
        };
    }

    public function getLoconavInstance()
    {
        return function () {
            /** @var \Fleetbase\FleetOps\Models\Driver $this */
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
}
