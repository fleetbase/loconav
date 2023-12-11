<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::prefix(config('loconav.api.routing.prefix', 'loconav'))->namespace('Fleetbase\Loconav\Http\Controllers')->group(
    function ($router) {
        /*
        |--------------------------------------------------------------------------
        | Internal Loconav Integration API Routes
        |--------------------------------------------------------------------------
        |
        | Primary internal routes for console.
        */
        $router->prefix(config('loconav.api.routing.internal_prefix', 'int'))->group(
            function ($router) {
                $router->group(
                    ['prefix' => 'v1'],
                    function ($router) {
                        $router->get('test', 'LoconavController@test');
                        $router->put('/vehicles', 'LoconavController@update');
                        $router->post('/create', 'LoconavController@create');
                        $router->delete('vehicles/{id}', 'LoconavController@delete');
                        $router->get('devices', 'DeviceController@list');
                    }
                );
            }
        );
    }
);
