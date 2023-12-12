<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Loconav\Resources\Command;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Loconav\Loconav;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function list()
    {
        $devices = Loconav::instance()->setBaseUrl('https://marketplace.loconav.com')->get('api/v1/devices');

        return response()->json($devices);
    }

    public function create(array $id, Request $request) {
        $data = $request->all();

        try {
            $device = Device::create($id, $data);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    public function update(string $id, Request $request)
    {
        $data = $request->all();

        try {
            $device = Device::update($id, $data);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    public function delete(string $id)
    {
        try {
            $device = Device::delete($id);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

}
