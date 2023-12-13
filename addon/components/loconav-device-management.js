import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, get } from '@ember/object';
import injectEngineService from '@fleetbase/ember-core/utils/inject-engine-service';
import getDeviceLocations from '../utils/get-device-locations';
import setupLoconavDevice from '../utils/setup-loconav-device';
export default class LoconavDeviceManagementComponent extends Component {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @service universe;
    @service loconav;
    @tracked devices = [];
    @tracked deviceLocations = getDeviceLocations();

    constructor() {
        super(...arguments);
        injectEngineService(this, '@fleetbase/loconav-engine', 'loconav');
        this.loadDevicesForVehicle();
    }

    loadDevicesForVehicle() {
        const { vehicle } = this.args;
        const deviceProvider = 'loconav'

        this.loconav.loadDevicesForVehicle(vehicle.id).then((devices) => {
            this.devices = devices.filter(device => device.device_provider === deviceProvider);
        });
    }

    @action createDevice() {
        const device = this.store.createRecord('vehicle-device', {
            vehicle_uuid: this.args.vehicle.id,
            device_provider: 'loconav',
        });

        this.modalsManager.show('modals/loconav-device-form', {
            title: 'Add Device',
            acceptButtonText: 'Save Changes',
            acceptButtonIcon: 'save',
            modalClass: 'modal-sm',
            deviceLocations: this.deviceLocations,
            device,
            selectedDeviceLocation: this.deviceLocations.objectAt(0),
            onSelectDeviceLocation: (deviceLocation) => {
                this.modalsManager.setOption('selectedDeviceLocation', deviceLocation);
                device.set('device_location', deviceLocation.slug);
            },
            onDeviceSelected: (loconavDevice) => {
                device.setProperties({
                    device_name: get(loconavDevice, 'device_type.name'),
                    device_id: get(loconavDevice, 'id'),
                    serial_number: get(loconavDevice, 'serial_number'),
                    device_type: get(loconavDevice, 'device_type.id'),
                    action : []
                });
            },
            deviceLocationSelect: this.deviceLocationSelect,
            confirm: (modal) => {
                modal.startLoading();

                return device
                    .save()
                    .then((device) => {
                        this.notifications.success(`New device (${device.device_name} [${device.device_id}]) added to vehicle.`);
                        this.devices.pushObject(setupLoconavDevice(device));
                        this.loconav.assignDevice(device);
                        this.loadDevicesForVehicle();
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }

    @action deleteDevice(device) {
        this.modalsManager.confirm({
            title: `Delete Device (${device.device_name})`,
            body: 'Are you sure you want to delete this device? All of your data associated with this device will become inaccessible. This action cannot be undone.',
            confirm: (modal) => {
                modal.startLoading();

                return device
                    .destroyRecord()
                    .then(() => {
                        this.notifications.success(`Device ${device.device_name} deleted.`);
                        this.loconav.unassignDevice(device);
                        this.devices.removeObject(device);
                        this.loadDevicesForVehicle();
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }
}
