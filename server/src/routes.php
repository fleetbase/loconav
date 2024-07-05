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
                        $router->get('/', 'LoconavController@welcome');
                        $router->group(['middleware' => ['fleetbase.protected']], function ($router) {
                            $router->get('settings', 'LoconavController@getSettings');
                            $router->post('settings', 'LoconavController@saveSettings');
                        });
                        $router->group(
                            ['prefix' => 'devices', 'middleware' => ['fleetbase.protected']],
                            function ($router) {
                                $router->post('/', 'DeviceController@create');
                                $router->get('/', 'DeviceController@list');
                                $router->get('{id}', 'DeviceController@get');
                                $router->patch('{id}', 'DeviceController@update');
                                $router->delete('{id}', 'DeviceController@delete');
                                $router->get('{id}/messages', 'DeviceController@messages');
                                $router->get('{id}/commands', 'DeviceController@commands');
                                $router->get('{deviceTypeId}/commands-by-type', 'DeviceController@commandsByDeviceType');
                                $router->post('{id}/send-command', 'DeviceController@sendCommand');
                            }
                        );
                        $router->group(
                            ['prefix' => 'events'],
                            function ($router) {
                                // unprotected
                                $router->any('receiver', 'EventController@receiver');
                            }
                        );
                    }
                );
            }
        );
    }
);
