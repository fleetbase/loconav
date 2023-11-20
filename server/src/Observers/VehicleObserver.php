<?php

namespace Fleetbase\LocoNav\Observers;

use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\LocoNav\LocoNav;
use Illuminate\Support\Facades\DB;

class VehicleObserver
{
    public function created(Vehicle $vehicle)
    {
        try {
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
                    $this->updateVehicleMeta($vehicle, [
                        'loconav_enabled' => true,
                        'loconav_id' => data_get($loconavVehicle, 'id')
                    ]);
                }
            }
        } catch (\Exception $e) {
            dump($e);
        }
    }

    public function updated(Vehicle $vehicle)
    {
        $response = LocoNav::instance()->put('api/v1/vehicles', [
            'vehicles' => [
                [
                    'id' => $vehicle->getMeta('loconav_id'),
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
    
    public function deleted(Vehicle $vehicle)
    {
            try {
                LocoNav::instance()->delete('api/v1/vehicles?number=' . $vehicle->uuid);
            } catch (\Exception $e) {
                // fail in silence
                dump($e);
            }
    }

    public function updateVehicleMeta(Vehicle $vehicle, array $data = []) 
    {
        $currentMetaObject = data_get($vehicle, 'meta', []);
        $currentMetaObject = array_merge($currentMetaObject, $data);

        return DB::table('vehicles')->where('uuid', $vehicle->uuid)->update([
            'meta' => json_encode($currentMetaObject)
        ]);
    }

    public function getDetail(Vehicle $vehicle)
    {
        try {
            $pageno = $vehicle->pageno;
            return LocoNav::instance()->post('api/v1/vehicles?number' . $vehicle->uuid)
                ->limit(10)->offset($pageno)
                ->get();
        } catch (\Exception $e) {
            // fail in silence
            dump($e);
        }
       
    }
}
