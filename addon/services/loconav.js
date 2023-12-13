import Service from '@ember/service';
import { inject as service } from '@ember/service';
import { action, setProperties } from '@ember/object';
import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';
import setupLoconavDevice from '../utils/setup-loconav-device';

export default class LoconavService extends Service {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @service universe;

    @action async loadDevicesForVehicle(vehicleUuid) {
        let responseDevices = [];

        await this.store.query('vehicle-device', { vehicle_uuid: vehicleUuid }).then((devices) => {
            responseDevices = devices.toArray().map(setupLoconavDevice);
        });

        return responseDevices;
    }

    // @action sendCommand(device) {
    //     const assignedCommands = getWithDefault(device, 'meta.assignedCommands', []);

    //     this.modalsManager.show('modals/send-command-form', {
    //         title: 'Send Command',
    //         acceptButtonText: 'Execute',
    //         acceptButtonIcon: 'play',
    //         modalClass: 'modal-sm',
    //         selectedCommand: null,
    //         device,
    //         assignedCommands,
    //         confirm: async (modal) => {
    //             modal.startLoading();

    //             const selectedCommand = modal.getOption('selectedCommand');
    //             return this.sendCommandToServer(device, selectedCommand);
    //         },
    //     });
    // }

    // @action assignCommandsToVehicle(vehicle, options = {}) {
    //     this.modalsManager.show('modals/assign-commands-to-vehicle', {
    //         title: `Assign Commands to ${vehicle.displayName}`,
    //         acceptButtonText: 'Assign Commands',
    //         modalClass: 'modal-md',
    //         selectedDevice: null,
    //         assignedCommands: [],
    //         deviceCommands: [],
    //         vehicle,
    //         onDeviceSelection: async (device) => {
    //             // start loading
    //             this.modalsManager.startLoading();
    //             // load commands from settings
    //             const assignedCommands = getWithDefault(device, 'meta.assignedCommands', []);
    //             const deviceCommands = await this.loadDeviceCommands(device, assignedCommands);
    //             // stop loading
    //             this.modalsManager.stopLoading();
    //             // set the selected device commands
    //             this.modalsManager.setOption('deviceCommands', deviceCommands);
    //             // set the selected device
    //             this.modalsManager.setOption('selectedDevice', device);
    //             // Set the selected device
    //             this.modalsManager.setOption('assignedCommands', assignedCommands);
    //         },
    //         assignCommand: (command, selected) => {
    //             const assignedCommands = this.modalsManager.getOption('assignedCommands');
    //             const assignedCommand = assignedCommands.find((matchingCommand) => matchingCommand.name === command.name);

    //             if (assignedCommand) {
    //                 setProperties(assignedCommand, { selected });
    //             }

    //             setProperties(command, { selected });

    //             if (selected) {
    //                 assignedCommands.pushObject(command);
    //             } else {
    //                 assignedCommands.removeObject(assignedCommand);
    //             }
    //         },
    //         createCommand: () => {
    //             const assignedCommands = this.modalsManager.getOption('assignedCommands');
    //             const command = { name: null, payload: null, wait_ack: false };
    //             assignedCommands.pushObject(command);
    //         },
    //         removeCommand: (index) => {
    //             const assignedCommands = this.modalsManager.getOption('assignedCommands');
    //             assignedCommands.removeAt(index);
    //         },
    //         confirm: (modal, done) => {
    //             // Get the selected device
    //             const selectedDevice = this.modalsManager.getOption('selectedDevice');

    //             // If no device selected just close modal
    //             if (!selectedDevice) {
    //                 return done();
    //             }

    //             // Get assigned commands
    //             const assignedCommands = this.modalsManager.getOption('assignedCommands');

    //             // Start loading indicator
    //             modal.startLoading();

    //             // Save the selected commands to the selected device
    //             selectedDevice.set('meta', { assignedCommands });

    //             // Save changes to server
    //             return selectedDevice
    //                 .save()
    //                 .then((device) => {
    //                     this.notifications.success(`Commands assigned to (${device.device_name} [${device.device_id}]) on vehicle ${vehicle.displayName}.`);
    //                     // rebuild the vehicle context menu
    //                     // only if options.layer and options.contextmenuService is provided
    //                     const { layer, contextmenuService } = options;

    //                     // Rebing contextmenu with new commands assigned to device
    //                     if (layer && contextmenuService) {
    //                         this.bindDeviceCommandsToContextmenu(layer, device, contextmenuService);
    //                     }
    //                 })
    //                 .catch((error) => {
    //                     this.notifications.serverError(error);
    //                 });
    //         },
    //     });
    // }

    getAllDevices(params = {}) {
        return this.fetch.get('devices', params, { namespace: 'loconav/int/v1' });
    }

    createDevice(data = {}) {
        return this.fetch.get('devices', data, { namespace: 'loconav/int/v1' });
    }

    updateDevice(id, data = {}) {
        return this.fetch.get(`devices/${id}`, data, { namespace: 'loconav/int/v1' });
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
