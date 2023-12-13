<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Loconav\Adapters\Device;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

class LoconavController extends Controller
{
    public function test()
    {
        $deviceId = '0350612076405115';
        $vehicleNumber = 'FE1D41E1-7A95-4216-8F87-20C06D33E16E';
        // test unassign device
        $unassignResponse = Device::assign($deviceId, $vehicleNumber);
        dd($unassignResponse);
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

    public function getSettings()
    {
        $streamUrl = null;

        try {
            $stream = Stream::getPrimaryStream();
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        $streamUrl = data_get($stream, 'configuration.uri');

        // get events settings
        $eventSettings = Setting::lookup('loconav.event_settings', []);

        // get filtered events settings
        $filteredEvents = Setting::lookup('loconav.filtered_events', []);

        // get event devices
        $deviceCommands = Setting::lookup('loconav.device_commands', []);

        return response()->json([
            'streamUrl'      => $streamUrl,
            'stream'         => $stream,
            'eventSettings'  => $eventSettings,
            'filteredEvents' => $filteredEvents,
            'deviceCommands' => $deviceCommands,
        ]);
    }

    public function saveSettings(Request $request)
    {
        $streamUrl       = $request->input('streamUrl');
        $eventSettings   = $request->array('eventSettings');
        $deviceCommands  = $request->array('deviceCommands');
        $filteredEvents  = $request->array('filteredEvents');
        $primaryStream   = Stream::getPrimaryStream();

        if ($primaryStream) {
            $primaryStream->update([
                'configuration' => [
                    'uri' => $streamUrl,
                ],
            ]);
        }

        // save event settings
        Setting::configure('loconav.event_settings', $eventSettings);

        // save filtered events settings
        Setting::configure('loconav.filtered_events', $filteredEvents);

        // save events devices
        Setting::configure('loconav.device_commands', $deviceCommands);

        return response()->json([
            'streamUrl'      => $streamUrl,
            'stream'         => $primaryStream,
            'eventSettings'  => $eventSettings,
            'filteredEvents' => $filteredEvents,
            'deviceCommands' => $deviceCommands,
        ]);
    }
}
