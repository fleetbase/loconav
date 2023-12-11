<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LoconavController extends Controller
{
    public function test()
    {
        // simple test
        $response = \Fleetbase\Loconav\Loconav::instance()->get('api/v1/vehicles');
        dd($response);
    }
}
