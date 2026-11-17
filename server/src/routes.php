<?php

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;

$prefix         = Config::get('loconav.api.routing.prefix', 'loconav');
$internalPrefix = Config::get('loconav.api.routing.internal_prefix', 'int');

/*
|--------------------------------------------------------------------------
| LocoNav Extension Routes
|--------------------------------------------------------------------------
|
| LocoNav webhooks are received by Fleet-Ops at `webhooks/telematics/loconav`, and
| connections are managed through Fleet-Ops' telematics API. The extension itself
| only exposes the provider details the console's LocoNav settings screen shows.
|
*/

Route::prefix(is_string($prefix) ? $prefix : 'loconav')->namespace('Fleetbase\Loconav\Http\Controllers')->group(
    function (Router $router) use ($internalPrefix) {
        $router->prefix(is_string($internalPrefix) ? $internalPrefix : 'int')->group(
            function (Router $router) {
                $router->group(
                    ['prefix' => 'v1', 'middleware' => ['fleetbase.protected']],
                    function (Router $router) {
                        $router->get('provider', 'LoconavController@provider');
                    }
                );
            }
        );
    }
);
