<?php

use Fleetbase\FleetOps\Contracts\TelematicProviderDescriptor;
use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;
use Fleetbase\FleetOps\Support\Telematics\TelematicProviderRegistry;
use Fleetbase\Loconav\Providers\LoconavServiceProvider;
use Fleetbase\Loconav\Telematics\LoconavProvider;
use Fleetbase\Loconav\Tests\Support\TestCase;
use Fleetbase\Providers\CoreServiceProvider;
use Illuminate\Support\Facades\Route;

uses(TestCase::class);

test('registering the extension registers core-api and Fleet-Ops and merges its config', function () {
    $this->app['config']->set('loconav', ['per_page' => 10]);

    (new LoconavServiceProvider($this->app))->register();

    expect($this->app->registered)->toBe([CoreServiceProvider::class, FleetOpsServiceProvider::class])
        ->and(config('loconav.per_page'))->toBe(10)
        ->and(config('loconav.base_url'))->toBe('https://marketplace.loconav.com')
        ->and(config('loconav.api.routing.prefix'))->toBe('loconav');
});

test('every resolved telematic provider registry lists LocoNav', function () {
    (new LoconavServiceProvider($this->app))->register();

    $registry = $this->app->make(TelematicProviderRegistry::class);

    expect($registry->has('loconav'))->toBeTrue()
        ->and($registry->findByKey('loconav')->driverClass)->toBe(LoconavProvider::class)
        ->and($registry->resolve('loconav'))->toBeInstanceOf(LoconavProvider::class)
        ->and($this->app->make(TelematicProviderRegistry::class)->has('loconav'))->toBeTrue();
});

test('LocoNav is registered once and a provider already registered is kept', function () {
    $registry = new TelematicProviderRegistry();
    $existing = new TelematicProviderDescriptor(['key' => 'loconav', 'label' => 'Configured LocoNav']);
    $registry->register($existing);

    LoconavServiceProvider::registerTelematicProvider($registry);

    expect($registry->all())->toHaveCount(1)
        ->and($registry->findByKey('loconav'))->toBe($existing);
});

test('booting the extension loads its internal route', function () {
    $provider = new LoconavServiceProvider($this->app);
    $provider->register();
    $provider->boot();

    $route = Route::getRoutes()->match(Illuminate\Http\Request::create('/loconav/int/v1/provider', 'GET'));

    expect($route->getActionName())->toBe('Fleetbase\Loconav\Http\Controllers\LoconavController@provider')
        ->and($route->middleware())->toContain('fleetbase.protected');
});
