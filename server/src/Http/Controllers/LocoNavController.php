<?php

namespace Fleetbase\LocoNav\Http\Controllers;

class LocoNavController extends Controller
{
    public function welcome()
    {
        return response()->json(
            [
                'message' => 'LocoNav API',
                'version' => config('loconav.api.version'),
            ]
        );
    }
}
