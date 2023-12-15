<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\Driver;

class DriverObserver
{
    /**
     * Handle the Driver "created" event.
     *
     * @param Driver $driver
     * @return void
     */
    public function created(Driver $driver)
    {
        $driver->createLoconavLink();
        // try {
        //     $driver->createLoconavLink();
        // } catch (\Throwable $e) {
        //     // Delete driver without triggering events
        //     Driver::withoutEvents(function () use ($driver) {
        //         $driver->delete();
        //     });

        //     throw $e;
        // }
    }


    /**
     * Handle the Driver "updated" event.
     *
     * @param Driver $driver
     * @return void
     */
    public function updated(Driver $driver)
    {
        $driver->updateLoconavLink();
    }

    /**
     * Handle the Driver "deleted" event.
     *
     * @param Driver $driver
     * @return void
     */
    public function deleted(Driver $driver)
    {
        $driver->deleteLoconavLink();
    }
}
