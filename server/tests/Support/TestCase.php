<?php

namespace Fleetbase\Loconav\Tests\Support;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase as BaseTestCase;
use Psr\Log\AbstractLogger;

require_once __DIR__ . '/helpers.php';

/**
 * Boots the parts of a Laravel application the extension uses: config, cache, logging,
 * the HTTP client, the router and JSON responses.
 */
abstract class TestCase extends BaseTestCase
{
    protected TestApplication $app;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app = new TestApplication();
        Container::setInstance($this->app);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('config', new Repository([
            'loconav'    => require __DIR__ . '/../../config/loconav.php',
            'telematics' => ['providers' => []],
        ]));
        $this->app->instance('cache', new CacheRepository(new ArrayStore()));
        $this->app->instance('log', new class extends AbstractLogger {
            public array $records = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->records[] = [$level, (string) $message, $context];
            }
        });
        $this->app->instance(HttpFactory::class, new HttpFactory());
        $this->app->instance('events', new Dispatcher($this->app));
        $this->app->instance('router', new Router($this->app->make('events'), $this->app));
        $this->app->instance(ResponseFactory::class, new class {
            public function json($data = [], $status = 200, array $headers = [], $options = 0): JsonResponse
            {
                return new JsonResponse($data, $status, $headers, $options);
            }
        });
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}
