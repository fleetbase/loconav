<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function list()
    {
        $devices = Device::all();

        return response()->json($devices);
    }
}
