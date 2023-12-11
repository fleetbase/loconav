<?php

namespace Fleetbase\Loconav\Observers;

use Fleetbase\FleetOps\Models\Driver;
use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\Loconav\Loconav;
use Illuminate\Support\Facades\DB;

class DriverObserver
{
    public function created(Driver $driver)
    {
        try {
            $response = Loconav::instance()->post('api/v1/drivers', [
                'drivers' => [
                    [
                        'name' => $driver->name,
                        'country_code' => $driver->country,
                        'phone_number' => $driver->phone,
                    ]
                ]
            ]);

            if ($response && data_get($response, 'status') === true) {
                $loconavDriver = data_get($response, 'data.dirvers.0');

                if ($loconavDriver) {
                    $this->updateDriverMeta($driver, [
                        'loconav_enabled' => true,
                        'loconav_id' => data_get($loconavDriver, 'id')
                    ]);
                }
            }
        } catch (\Exception $e) {
            dump($e);
        }
    }

    public function updated(Driver $driver)
    {
        $response = Loconav::instance()->put('api/v1/drivers', [
            'vehicles' => [
                [
                    'id' => $driver->getMeta('loconav_id'),
                    'name' => $driver->uuid,
                    'country_code' => $driver->country,
                    'phone_number' => $driver->phone,
                ]
            ]
        ]);
    }
    
    public function deleted(Vehicle $driver)
    {
            try {
                Loconav::instance()->delete('api/v1/drivers?id=' . $driver->uuid);
            } catch (\Exception $e) {
                // fail in silence
                dump($e);
            }
    }

    public function updateDriverMeta(Vehicle $driver, array $data = []) 
    {
        $currentMetaObject = data_get($driver, 'meta', []);
        $currentMetaObject = array_merge($currentMetaObject, $data);

        return DB::table('vehicles')->where('uuid', $driver->uuid)->update([
            'meta' => json_encode($currentMetaObject)
        ]);
    }
}
