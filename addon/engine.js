import Engine from '@ember/engine';
import loadInitializers from 'ember-load-initializers';
import Resolver from 'ember-resolver';
import config from './config/environment';
import services from '@fleetbase/ember-core/exports/services';
import LoconavDeviceManagementComponent from './components/loconav-device-management';

const { modulePrefix } = config;
const externalRoutes = ['console', 'extensions'];

export default class LoconavEngine extends Engine {
    modulePrefix = modulePrefix;
    Resolver = Resolver;
    dependencies = {
        services,
        externalRoutes,
    };
    setupExtension = function (app, engine, universe) {
        // make something great
        // register device management component to the vehicle panel component registry
        universe.registerMenuItem('component:vehicle-panel', 'Devices', {
            component: LoconavDeviceManagementComponent,
            registerComponentToEngine: '@fleetbase/fleetops-engine',
            icon: 'hard-drive',
            slug: 'loconav-devices',
        });
    };
}

loadInitializers(LoconavEngine, modulePrefix);
