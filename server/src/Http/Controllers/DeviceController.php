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
        $devices = Loconav::instance()->get('api/v1/devices');

        return response()->json($devices);
    }

    public function create(array $id, Request $request)
    {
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

    if (!isset($data['vehicles']) || !is_array($data['vehicles'])) {
        return response()->json(['error' => 'Invalid request format.'], 400);
    }

    $vehicles = $data['vehicles'];

    foreach ($vehicles as $vehicle) {
        if (!isset($vehicle['vehicle_number'], $vehicle['action'])) {
            return response()->json(['error' => 'Invalid vehicle entry.'], 400);
        }

        $action = strtoupper($vehicle['action']);

        try {
            switch ($action) {
                case 'ASSIGN':
                    $device = Device::assign($id, $vehicle['device_id']);
                    break;

                case 'UN_ASSIGN':
                    $device = Device::unassign($id);
                    break;

                case 'ASSIGN_FORCE':
                    $device = Device::assignForce($id, $vehicle['device_id']);
                    break;

                default:
                    return response()->json(['error' => 'Invalid action.'], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    return response()->json(['message' => 'Devices updated successfully.']);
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
