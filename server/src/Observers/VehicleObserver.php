<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\Loconav\Loconav;
use Illuminate\Support\Facades\DB;

class VehicleObserver
{
    public function created(Vehicle $vehicle)
    {
        try {
            $response = Loconav::instance()->post('api/v1/vehicles', [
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
            // do nothing for now
        }
    }

    public function updated(Vehicle $vehicle)
    {
        $response = Loconav::instance()->put('api/v1/vehicles', [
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
            Loconav::instance()->delete('api/v1/vehicles?number=' . $vehicle->uuid);
        } catch (\Exception $e) {
            // fail in silence
            // do nothing for now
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
            return Loconav::instance()->post('api/v1/vehicles?number' . $vehicle->uuid)
                ->limit(10)->offset($pageno)
                ->get();
        } catch (\Exception $e) {
            // fail in silence
            // do nothing for now
        }
    }
}
