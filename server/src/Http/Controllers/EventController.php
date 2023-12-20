<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Http\Controllers\Controller;
use Grimzy\LaravelMysqlSpatial\Types\Point;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function receiver(Request $request)
    {
        // Get incoming event
        $input = $request->all();
        // dd($input);

        $latitude = data_get($input, 'latitude');
        $longitude = data_get($input, 'longitude');


        // Create the location point if latitude and longitude exist
        $location = new Point(0, 0);

        if ($latitude && $longitude) {
            $location = new Point($latitude, $longitude);
            // dd($location);
            // }

            // Get the first vehicle with associated devices
            $vehicle = Vehicle::where('uuid')->whereHas('devices')->first();
            // dd($vehicle);

            if ($vehicle) {
                $speed = $vehicle->speed;
                // dd($speed);
                // Create the vehicle device event for each device associated with the vehicle
                foreach ($vehicle->devices as $device) {
                    VehicleDeviceEvent::create([
                        'vehicle_device_uuid' => $device->uuid,
                        'event_time' => now(),
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'vehicle_number' => $vehicle->uuid,
                        'created_at' => now(),
                        'speed' => $speed,
                        'payload' => $input,
                        'meta' => [],
                        'provider' => 'loconav',
                        // 'kind' => $kind
                    ]);
                }
            }
            return response()->json($input);
        }
    }
}
