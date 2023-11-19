<?php

namespace Fleetbase\LocoNav\Observers;

use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\LocoNav\LocoNav;

class VehicleObserver
{
    public function created(Vehicle $vehicle)
    {
        $response = LocoNav::instance()->post('api/v1/vehicles', [
            'vehicles' => [
                [
                    'number' => $vehicle->uuid,
                    'chassis_number' => $vehicle->plate_number,
                    'make' => $vehicle->make,
                    'model' => (int) $vehicle->year,
                    'provider' => [
                        'name' => 'Fleetbase',
                        'enabled' => true
                    ]
                ]
            ]
        ]);

        if ($response && data_get($response, 'status') === true) {
            $loconavVehicle = data_get($response, 'data.vehicles.0');

            if ($loconavVehicle) {
                $vehicle->updateMeta([
                    'loconav_enabled' => true,
                    'loconav_id' => data_get($loconavVehicle, 'id')
                ]);
            }
        }
    }

    public function updated(Vehicle $vehicle){

        $response = LocoNav::instance()->put('api/v1/vehicles', [
            'vehicles' => [
                [
                    'id' => $vehicle->id,
                    'number' => $vehicle->uuid,
                    'chassis_number' => $vehicle->plate_number,
                    'make' => $vehicle->make,
                    'model' => (int) $vehicle->year,
                    'provider' => [
                        'name' => 'Fleetbase',
                        'enabled' => true
                    ]
                ]
            ]
        ]);

        // Get loconav vehicle from response
        if ($response && data_get($response, 'status') === true) {
            $loconavVehicle = data_get($response, 'data.vehicles.0');

            if ($loconavVehicle) {
                $vehicle->updateMeta([
                    'loconav_enabled' => true,
                    'loconav_id' => data_get($loconavVehicle, 'id')
                ]);
            }
        }
    }
    
    public function deleted(Vehicle $vehicle){
        if ($vehicle) {
            $response = LocoNav::instance()->delete('api/v1/vehicles?number='+ $vehicle->uuid);
            dd($response);
            return $response;
        }
    }
}
