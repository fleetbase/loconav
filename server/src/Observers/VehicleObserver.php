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

            if ($response && data_get($response, 'status') === true) {
                $loconavVehicle = data_get($response, 'data.vehicles.0');

                if ($loconavVehicle) {
                    $this->updateVehicleMeta($vehicle, [
                        'loconav_enabled' => true,
                        'loconav_id' => data_get($loconavVehicle, 'id'),
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Log or handle the exception based on your strategy.
        }
    }

    // Original method name is updatevehiclemeta
    public function updateVehicleMeta(Vehicle $vehicle, array $data = [])
    {
        $currentMetaObject = data_get($vehicle, 'meta', []);
        $currentMetaObject = array_merge($currentMetaObject, $data);

        return DB::table('vehicles')->where('uuid', $vehicle->uuid)->update([
            'meta' => json_encode($currentMetaObject)
        ]);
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
            $this->sendApiRequest('put', 'api/v1/vehicles', [
                'vehicles' => [
                    [
                        'id' => $vehicle->getMeta('loconav_id'),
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
        } catch (\Exception $e) {
            // Log or handle the exception based on your strategy.
        }
    }

    // Other methods remain unchanged...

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
