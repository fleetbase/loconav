import Service from '@ember/service';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { isArray } from '@ember/array';

export default class LoconavService extends Service {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @service universe;

    @action async loadDevicesForVehicle(vehicle) {
        let devices = await this.store.query('vehicle-device', { vehicle_uuid: vehicle.id, device_provider: 'loconav' });

        if (isArray(devices)) {
            return devices.toArray();
        }

        return devices;
    }

    getAllDevices(params = {}) {
        return this.fetch.get('devices', params, { namespace: 'loconav/int/v1' });
    }

    async assignDevice(vehicleDevice) {
        try {
            const deviceId = vehicleDevice.device_id;
            const vehicleNumber = vehicleDevice.vehicle_number;

            const data = {
                vehicles: [
                    {
                        vehicle_number: vehicleNumber,
                        device_id: deviceId,
                        action: 'ASSIGN',
                    },
                ],
            };

            await this.sendApiRequest('put', 'devices/action', data);
        } catch (error) {
            console.error('Error assigning device:', error);
            throw error;
        }
    }

    async unassignDevice(vehicleDevice) {
        try {
            const deviceId = vehicleDevice.device_id;

            const data = {
                vehicles: [
                    {
                        device_id: deviceId,
                        action: 'UN_ASSIGN',
                    },
                ],
            };

            await this.sendApiRequest('put', 'devices/action', data);
        } catch (error) {
            console.error('Error unassigning device:', error);
            throw error;
        }
    }
}
