<?php

namespace Fleetbase\LocoNav\Observers;

use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\LocoNav\LocoNav;

class VehicleObserver
{
    public function created(Vehicle $vehicle)
    {
        // Create a vehicle in loconav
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

    public function updated(Vehicle $vehicle){
        // Update a vehicle in loconav
        $response = LocoNav::instance()->put('api/v1/vehicles', [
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
    }
    
    public function deleted(Vehicle $vehicle){
        //to do  id will pass by param
        if ($vehicle) {
            $vehicle->provider()->callback('onDeleted', $vehicle);
        }
    }
}
