import Component from '@glimmer/component';
import injectEngineService from '@fleetbase/ember-core/utils/inject-engine-service';

export default class LoconavDeviceManagementComponent extends Component {
    constructor() {
        super(...arguments);
        injectEngineService(this, '@fleetbase/flespi-engine', 'loconav');
    }

    addDevice() {
        this.loconav.addDevice(this.args.vehicle);
    }
}
