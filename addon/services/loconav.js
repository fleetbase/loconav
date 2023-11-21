import Service from '@ember/service';
import { inject as service } from '@ember/service';

export default class LoconavService extends Service {
    @service fetch;

    addDevice(vehicle) {
        return this.fetch.post('devices', { vehicle: vehicle.id }, { namespace: 'loconav/int/v1' });
    }

    removeDevice(vehicle) {

    }
}
