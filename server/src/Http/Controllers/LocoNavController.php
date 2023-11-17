<?php

namespace Fleetbase\LocoNav\Http\Controllers;

use Fleetbase\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocoNavController extends Controller
{
    public function test()
    {
        // simple test
        $response = \Fleetbase\LocoNav\LocoNav::instance()->get('api/v1/vehicles');
        dd($response);
    }
}
