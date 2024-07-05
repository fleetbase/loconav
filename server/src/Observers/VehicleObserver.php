<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\Vehicle;

class VehicleObserver
{
    /**
     * Handle the Vehicle "created" event.
     *
     * @param Vehicle $vehicle
     * @return void
     */
    public function created(Vehicle $vehicle)
    {
        $vehicle->createLoconavLink();
    }

    /**
     * Handle the Vehicle "updated" event.
     *
     * @param Vehicle $vehicle
     * @return void
     */
    public function updated(Vehicle $vehicle)
    {
        $vehicle->updateLoconavLink();
    }

    /**
     * Handle the Vehicle "deleted" event.
     *
     * @param Vehicle $vehicle
     * @return void
     */
    public function deleted(Vehicle $vehicle)
    {
        $vehicle->deleteLoconavLink();
    }
}
