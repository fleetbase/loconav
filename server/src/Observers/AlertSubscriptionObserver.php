<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\VehicleDevice;

class AlertSubscriptionObserver
{
    /**
     * Handle the AlertSubscription "created" event.
     *
     * @param AlertSubscription $alertSubscription
     * @return void
     */
    public function created(AlertSubscription $alertSubscription)
    {
        // Add any logic needed when an AlertSubscription is created
    }

    /**
     * Handle the AlertSubscription "deleted" event.
     *
     * @param AlertSubscription $alertSubscription
     * @return void
     */
    public function deleted(AlertSubscription $alertSubscription)
    {
        // Add any logic needed when an AlertSubscription is deleted
    }
}