<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\Loconav\Adapters\Stream;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

class LoconavController extends Controller
{
    // public function test()
    // {
    //     // simple test
    //     $response = \Fleetbase\Loconav\Loconav::instance()->get('api/v1/vehicles');
    //     dd($response);
    // }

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
