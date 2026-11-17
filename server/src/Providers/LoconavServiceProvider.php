<?php

namespace Fleetbase\Loconav\Providers;

use Fleetbase\FleetOps\Contracts\TelematicProviderDescriptor;
use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;
use Fleetbase\FleetOps\Support\Telematics\TelematicProviderRegistry;
use Fleetbase\Loconav\Telematics\LoconavProvider;
use Fleetbase\Providers\CoreServiceProvider;

// @codeCoverageIgnoreStart
if (!class_exists(CoreServiceProvider::class)) {
    throw new \Exception('LocoNav cannot be loaded without `fleetbase/core-api` installed!');
}

if (!class_exists(FleetOpsServiceProvider::class)) {
    throw new \Exception('LocoNav cannot be loaded without `fleetbase/fleetops-api` installed!');
}
// @codeCoverageIgnoreEnd

/**
 * LocoNav extension service provider.
 *
 * Adds LocoNav to Fleet-Ops' telematic provider registry, so organisations connect
 * their LocoNav accounts from Fleet-Ops' telematics screens, and loads the
 * extension's routes and configuration.
 */
class LoconavServiceProvider extends CoreServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(CoreServiceProvider::class);
        $this->app->register(FleetOpsServiceProvider::class);
        $this->mergeConfigFrom(__DIR__ . '/../../config/loconav.php', 'loconav');

        // Fleet-Ops builds a new registry each time one is resolved, so register on every resolution.
        $this->app->afterResolving(TelematicProviderRegistry::class, function (TelematicProviderRegistry $registry): void {
            static::registerTelematicProvider($registry);
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes.php');
    }

    /**
     * Add LocoNav to a telematic provider registry, unless it is already there.
     */
    public static function registerTelematicProvider(TelematicProviderRegistry $registry): void
    {
        if ($registry->has(LoconavProvider::KEY)) {
            return;
        }

        $registry->register(new TelematicProviderDescriptor(LoconavProvider::descriptor()));
    }
}
