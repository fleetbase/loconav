<?php

namespace Fleetbase\Loconav\Tests\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\CachesConfiguration;
use Illuminate\Contracts\Foundation\CachesRoutes;

/**
 * The few Application methods the extension's service provider calls, on a plain container.
 */
class TestApplication extends Container implements CachesConfiguration, CachesRoutes
{
    /**
     * Service providers passed to register().
     *
     * @var array<int, string>
     */
    public array $registered = [];

    public function register($provider)
    {
        $this->registered[] = is_string($provider) ? $provider : get_class($provider);

        return $provider;
    }

    public function environment(...$environments)
    {
        $environments = is_array($environments[0] ?? null) ? $environments[0] : $environments;

        return $environments === [] ? 'testing' : in_array('testing', $environments, true);
    }

    public function configurationIsCached()
    {
        return false;
    }

    public function getCachedConfigPath()
    {
        return '';
    }

    public function getCachedServicesPath()
    {
        return '';
    }

    public function routesAreCached()
    {
        return false;
    }

    public function getCachedRoutesPath()
    {
        return '';
    }
}
