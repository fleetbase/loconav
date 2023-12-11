import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, get } from '@ember/object';
import injectEngineService from '@fleetbase/ember-core/utils/inject-engine-service';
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
     * @service universe
     */
    @service universe;

    @tracked devices = [];

    @tracked deviceLocations = getDeviceLocations();

    /**
     * Constructs the component and applies initial state.
     */
    constructor() {
        super(...arguments);
        this.vehicle = this.args.vehicle;
        injectEngineService(this, '@fleetbase/flespi-engine', 'loconav');
        // this.loadDevicesForVehicle();
    }

    loadDevicesForVehicle() {
        const { vehicle } = this.args;

        this.flespi.loadDevicesForVehicle(vehicle.id).then((devices) => {
            this.devices = devices;
        });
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

    // @action createDevice() {
    //     const device = this.store.createRecord('vehicle-device', {
    //         vehicle_uuid: this.args.vehicle.id,
    //         device_provider: 'loconav',
    //     });

    //     this.modalsManager.show('modals/flespi-device-form', {
    //         title: 'Add Device',
    //         acceptButtonText: 'Save Changes',
    //         acceptButtonIcon: 'save',
    //         modalClass: 'modal-sm',
    //         deviceLocations: this.deviceLocations,
    //         device,
    //         selectedDeviceLocation: this.deviceLocations.objectAt(0),
    //         onSelectDeviceLocation: (deviceLocation) => {
    //             this.modalsManager.setOption('selectedDeviceLocation', deviceLocation);
    //             device.set('device_location', deviceLocation.slug);
    //         },
    //         onDeviceSelected: (flespiDevice) => {
    //             device.setProperties({
    //                 device_name: get(flespiDevice, 'name'),
    //                 device_id: get(flespiDevice, 'id'),
    //                 serial_number: get(flespiDevice, 'configuration.ident'),
    //                 device_type: get(flespiDevice, 'device_type_id'),
    //             });
    //         },
    //         deviceLocationSelect: this.deviceLocationSelect,
    //         confirm: (modal) => {
    //             modal.startLoading();

    //             return device
    //                 .save()
    //                 .then((device) => {
    //                     this.notifications.success(`New device (${device.device_name} [${device.device_id}]) added to vehicle.`);
    //                     this.devices.pushObject(setupFlespiDevice(device));
    //                 })
    //                 .catch((error) => {
    //                     this.notifications.serverError(error);
    //                 });
    //         },
    //     });
    // }

    // @action deleteDevice(device) {
    //     this.modalsManager.confirm({
    //         title: `Delete Device (${device.device_name})`,
    //         body: 'Are you sure you want to delete this device? All of your data associated with this device will become inaccessible. This action cannot be undone.',
    //         confirm: (modal) => {
    //             modal.startLoading();

    //             return device
    //                 .destroyRecord()
    //                 .then(() => {
    //                     this.notifications.success(`Device ${device.device_name} deleted.`);
    //                     this.devices.removeObject(device);
    //                     this.loadDevicesForVehicle();
    //                 })
    //                 .catch((error) => {
    //                     this.notifications.serverError(error);
    //                 });
    //         },
    //     });
    // }
}
