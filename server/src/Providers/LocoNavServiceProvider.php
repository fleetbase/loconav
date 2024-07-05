<?php

namespace Fleetbase\Loconav\Providers;

use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;
use Fleetbase\Providers\CoreServiceProvider;

if (!class_exists(CoreServiceProvider::class)) {
    throw new \Exception('Loconav cannot be loaded without `fleetbase/core-api` installed!');
}

if (!class_exists(FleetOpsServiceProvider::class)) {
    throw new \Exception('Loconav cannot be loaded without `fleetbase/fleetops-api` installed!');
}

/**
 * Loconav extension service provider.
 */
class LoconavServiceProvider extends CoreServiceProvider
{
    /**
     * The observers registered with the service provider.
     *
     * @var array
     */
    public $observers = [
        \Fleetbase\FleetOps\Models\Vehicle::class => \Fleetbase\Loconav\Observers\VehicleObserver::class,
        \Fleetbase\FleetOps\Models\VehicleDevice::class => \Fleetbase\Loconav\Observers\VehicleDeviceObserver::class,
        \Fleetbase\FleetOps\Models\Driver::class => \Fleetbase\Loconav\Observers\DriverObserver::class,
        \Fleetbase\FleetOps\Models\VehicleDeviceEvent::class => \Fleetbase\Loconav\Observers\AlertSubscriptionObserver::class,
    ];

    /**
     * Register any application services.
     *
     * Within the register method, you should only bind things into the
     * service container. You should never attempt to register any event
     * listeners, routes, or any other piece of functionality within the
     * register method.
     *
     * More information on this can be found in the Laravel documentation:
     * https://laravel.com/docs/8.x/providers
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(CoreServiceProvider::class);
        $this->app->register(FleetOpsServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerObservers();
        $this->registerExpansionsFrom(__DIR__ . '/../Expansions');
        $this->loadRoutesFrom(__DIR__ . '/../routes.php');
        $this->mergeConfigFrom(__DIR__ . '/../../config/loconav.php', 'loconav');
    }
}
