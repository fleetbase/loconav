<?php

namespace Fleetbase\LocoNav\Http\Controllers;

use Fleetbase\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function list()
    {
        $response = \Fleetbase\LocoNav\LocoNav::instance()->get('api/v1/devices');
        dd($response);
    }
}
