import injectEngineService from '@fleetbase/ember-core/utils/inject-engine-service';
import Component from '@glimmer/component';
import contextComponentCallback from '../utils/context-component-callback';
import { inject as service } from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';

export default class LoconavDeviceManagementComponent extends Component {
    /**
     * @service store
     */
    @service store;

    /**
     * @service store
     */
    @service fetch;

    /**
     * @service store
     */
    @service modalsManager;

    /**
     * @service notifications
     */
    @service notifications;

    /**
     * @service hostRouter
     */
    @service hostRouter;

    /**
     * Constructs the component and applies initial state.
     */
    constructor() {
        super(...arguments);
        this.vehicle = this.args.vehicle;
        injectEngineService(this, '@fleetbase/flespi-engine', 'loconav');
    }

    @action createDevice() {
        // test devices request
        this.fetch.get('devices', {}, { namespace: 'loconav/int/v1' }).then((response) => {
            console.log(response);
        });
        this.modalsManager.show('modals/select-loconav-device', {
            title: 'Add new device',
            onSelectDeviceLocation: (selectedDevice) => {},
            confirm: (modal) => {
                modal.startLoading();

                return this.loconav.addDevice(this.vehicle);
            },
        });
    }
}
