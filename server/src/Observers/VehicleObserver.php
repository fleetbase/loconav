<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\Loconav\Loconav;
use Illuminate\Support\Facades\DB;

class VehicleObserver
{
    /**
     * Handle the Vehicle "created" event.
     *
     * @param Vehicle $vehicle
     * @return void
     */
    public function created(Vehicle $vehicle)
    {
        try {
            $loconavId = $vehicle->getMeta('loconav_id');

            if (!$loconavId) {
                // If loconav_id is not present, create a new record
                $response = $this->sendApiRequest('post', 'api/v1/vehicles', [
                    'vehicles' => [
                        [
                            'number' => $vehicle->uuid,
                            'chassis_number' => $vehicle->plate_number,
                            'make' => $vehicle->make,
                            'model' => (int) $vehicle->year,
                            'provider' => [
                                'name' => 'Fleetbase',
                                'enabled' => true,
                            ],
                        ],
                    ],
                ]);

                if ($response) {
                    $loconavVehicle = data_get($response, 'vehicles.0');
                    if ($loconavVehicle) {
                        $this->updateVehicleMeta($vehicle, [
                            'loconav_enabled' => true,
                            'loconav_id' => data_get($loconavVehicle, 'id'),
                            'loconav_number' => data_get($loconavVehicle, 'number'),
                        ]);
                    }
                }
            } else {
                // If loconav_id is present, update the existing record
                $this->updated($vehicle);
            }
        } catch (\Exception $e) {
            // Log or handle the exception based on your strategy.
        }
    }

    /**
     * Handle the Vehicle "updated" event.
     *
     * @param Vehicle $vehicle
     * @return void
     */
    public function updated(Vehicle $vehicle)
    {
        try {
            $loconavId = $vehicle->getMeta('loconav_id');

            if ($loconavId) {
                $this->sendApiRequest('put', 'api/v1/vehicles', [
                    'vehicles' => [
                        [
                            'id' => $loconavId,
                            'number' => $vehicle->uuid,
                            'chassis_number' => $vehicle->plate_number,
                            'make' => $vehicle->make,
                            'model' => (int) $vehicle->year,
                            'provider' => [
                                'name' => 'Fleetbase',
                                'enabled' => true,
                            ],
                        ],
                    ],
                ]);
            }
        } catch (\Exception $e) {
            // Log or handle the exception based on your strategy.
        }
    }

    // Original method name is updatevehiclemeta
    private function updateVehicleMeta(Vehicle $vehicle, array $data = [])
    {
        $currentMetaObject = data_get($vehicle, 'meta', []);
        $currentMetaObject = array_merge($currentMetaObject, $data);

        return DB::table('vehicles')->where('uuid', $vehicle->uuid)->update([
            'meta' => json_encode($currentMetaObject)
        ]);
    }

    /**
     * Send an API request.
     *
     * @param string $method
     * @param string $endpoint
     * @param array $data
     * @return mixed
     */
    private function sendApiRequest(string $method, string $endpoint, array $data)
    {
        // Additional logic for authentication or headers if needed
        return Loconav::instance()->{$method}($endpoint, $data);
    }
}
