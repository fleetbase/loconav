<?php

namespace Fleetbase\Loconav\Http\Controllers;

use Fleetbase\FleetOps\Contracts\TelematicProviderDescriptor;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Loconav\Telematics\LoconavProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;

class LoconavController extends Controller
{
    /**
     * The LocoNav provider as Fleet-Ops lists it, with the extension's API version.
     *
     * The descriptor carries the webhook URL to configure in LocoNav and the
     * credential fields a connection needs.
     */
    public function provider(): JsonResponse
    {
        $descriptor = new TelematicProviderDescriptor(LoconavProvider::descriptor());

        return new JsonResponse(array_merge($descriptor->toArray(), [
            'version' => Config::get('loconav.api.version'),
        ]));
    }
}
