import { MenuItem, ExtensionComponent } from '@fleetbase/ember-core/contracts';

export default {
    setupExtension(app, universe) {
        const menuService = universe.getService('menu');

        // LocoNav connects through Fleet-Ops' telematics. Its settings screen sits with
        // Fleet-Ops' settings and explains how to connect an account and its webhook.
        menuService.registerMenuItem(
            'engine:fleet-ops',
            new MenuItem({
                title: 'LocoNav',
                component: new ExtensionComponent('@fleetbase/loconav-engine', 'loconav-settings'),
                icon: 'satellite-dish',
                slug: 'loconav',
                section: 'settings',
            })
        );
    },
};
