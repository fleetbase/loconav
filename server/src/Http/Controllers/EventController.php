<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\FleetOps\Models\Position;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Loconav\Adapters\Event;
use Fleetbase\Loconav\Support\Utils;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Grimzy\LaravelMysqlSpatial\Types\Point;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


class EventController extends Controller
{
    public function receiver(Request $request)
    {
        // Get incoming stream events
        $input = $request->all();

        // Get the loconav filtered events
        // $filteredEvents = Setting::lookup('loconav.filtered_events', []);

        // // Iterate stream events
        // foreach ($events as $event) {
        //     // get the device id the event is for
        //     $deviceId = Utils::getLoconavEventProperty($event, 'device.id');
        //     $code     = Utils::getLoconavEventProperty($event, 'report.code');

        //     // if no device id then we can't update
        //     if (!$deviceId) {
        //         continue;
        //     }

        //     // // If this event is not included in the filtered events then don't log it
        //     // if (!empty($filteredEvents) && !in_array($code, $filteredEvents)) {
        //     //     continue;
        //     // }

        //     // get critical parameters from the telematics
        //     // $deviceTypeId = Utils::getLoconavEventProperty($event, 'device.type.id');
        //     $latitude  = Utils::getLoconavEventProperty($event, 'position.latitude');
        //     $longitude = Utils::getLoconavEventProperty($event, 'position.longitude');
        //     $speed     =  Utils::getLoconavEventProperty($event, 'position.speed', '0');
        //     $online    = Utils::getLoconavEventProperty($event, 'engine.ignition.status') === true ? 1 : 0;
        //     $heading   = Utils::getLoconavEventProperty($event, 'position.direction');
        //     $altitude  = Utils::getLoconavEventProperty($event, 'position.altitude');
        //     $mileage   = Utils::getLoconavEventProperty($event, 'vehicle.mileage');
        //     $ident     = Utils::getLoconavEventProperty($event, 'ident');
        //     $protocol  = Utils::getLoconavEventProperty($event, 'protocol.id');
        //     $state     = Utils::getLoconavEventProperty($event, 'vehicle.state');
        //     $reason    = Utils::getLoconavEventProperty($event, 'report.reason');

        //     // Create the location point if latitude and longitude exists
        //     $location = new Point(0, 0);

        //     if ($latitude && $longitude) {
        //         $location = new Point($latitude, $longitude);
        //     }

        //     // Get each record of the vehicle device in the system
        //     $vehicleDevices = VehicleDevice::where('device_id', $deviceId)->with(['vehicle'])->get();

        //     // Update for each vehicle device registered
        //     foreach ($vehicleDevices as $vehicleDevice) {
        //         // Get company uuid
        //         $companyId = data_get($vehicleDevice, 'vehicle.company_uuid');

        //         // Set company session
        //         if ($companyId) {
        //             session(['company' => $companyId]);
        //         } else {
        //             // no company to set data for then skip
        //             continue;
        //         }

        //         // Create the vehicle device event
        //         VehicleDeviceEvent::create([
        //             'vehicle_device_uuid' => $vehicleDevice->uuid,
        //             'payload'             => $event,
        //             'meta'                => [],
        //             'location'            => $location,
        //             'ident'               => $ident,
        //             'protocol'            => $protocol,
        //             'provider'            => 'loconav',
        //             'mileage'             => $mileage,
        //             'state'               => $state,
        //             'code'                => $code,
        //             'reason'              => $reason,
        //         ]);

        //         // Update the vehicle device with relevant
        //         $vehicleDevice->update(['data' => $event, 'online' => $online]);

        //         // Next update vehicle with device data
        //         if ($vehicleDevice->vehicle) {
        //             $vehicleDevice->vehicle->update([
        //                 'online'   => $online,
        //                 'heading'  => $heading,
        //                 'altitude' => $altitude,
        //                 'location' => $location,
        //             ]);

        //             // If we have a valid locattion (latitude, longitude) we need to create a position record
        //             if ($latitude && $longitude) {
        //                 Position::create([
        //                     'company_uuid' => $vehicleDevice->vehicle->company_uuid,
        //                     'subject_uuid' => $vehicleDevice->vehicle_uuid,
        //                     'subject_type' => Utils::getModelClassName($vehicleDevice->vehicle),
        //                     'speed'        => $speed,
        //                     'heading'      => $heading,
        //                     'coordinates'  => $location,
        //                     'altitude'     => $altitude,
        //                 ]);
        //             }
        //         }
        //     }
        // }

        // Only log if development environment
        if (app()->environment(['development'])) {
            Log::info('From Loconav: ' . print_r($input, true));
        }

        return response()->json($input);
    }
}
