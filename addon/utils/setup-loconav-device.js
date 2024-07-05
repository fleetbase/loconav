import getLoconavDeviceFields from '../utils/get-loconav-device-fields';
import groupProperties from '../utils/group-properties';

export default function setupLoconavDevice(device) {
    device.fields = getLoconavDeviceFields(device.device_type);
    device.has_fields = Object.keys(device.fields).length > 0;
    device.dataGroup = groupProperties(device.data, {
        excludeGroups: ['report', 'timestamp', 'record', 'movement', 'server', 'message', 'din', 'dout'],
        excludeProperties: ['din', 'dout', 'timestamp'],
    });

    return device;
}
