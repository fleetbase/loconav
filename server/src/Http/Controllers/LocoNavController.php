<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Support\Utils;


class LoconavController extends Controller
{
    public function test()
    {
        $deviceId = '0350612076405115';
        $vehicleNumber = 'FE1D41E1-7A95-4216-8F87-20C06D33E16E';
        // test unassign device
        $unassignResponse = Device::assign($deviceId, $vehicleNumber);
        // dd($unassignResponse);
        Utils::sqlDump($unassignResponse);
    }

    public function welcome()
    {
        return response()->json(
            [
                'message' => 'Loconav Integration API',
                'version' => config('loconav.api.version'),
            ]
        );
    }
}
