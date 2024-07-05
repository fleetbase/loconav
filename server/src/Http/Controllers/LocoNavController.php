<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Loconav\Adapters\Driver;
use Fleetbase\Support\Utils;


class LoconavController extends Controller
{
    public function test()
    {
        $driverIds = [];
        $result = [];
        $responses = [];
        foreach ($driverIds as $id) {
            try {
                $responses[] = Driver::destroy($id);
                $result[] = 'Deleted driver ID: ' . $id;
            } catch (\Throwable $e) {
                dd($e->getMessage());
            }
        }

        return response()->json(['status' => 'ok', 'result' => implode("\n", $result), 'responses' => $responses]);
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
