import { module, test } from 'qunit';
import extension from '@fleetbase/loconav-engine/extension';

module('Unit | extension', function () {
    test('it registers the LocoNav settings screen with Fleet-Ops', function (assert) {
        const registered = [];
        const universe = {
            getService(name) {
                assert.strictEqual(name, 'menu');
                return {
                    registerMenuItem(registry, menuItem) {
                        registered.push({ registry, menuItem });
                    },
                };
            },
        };

        extension.setupExtension({}, universe);

        assert.strictEqual(registered.length, 1);

        const [{ registry, menuItem }] = registered;
        assert.strictEqual(registry, 'engine:fleet-ops');
        assert.strictEqual(menuItem.title, 'LocoNav');
        assert.strictEqual(menuItem.slug, 'loconav');
        assert.strictEqual(menuItem.section, 'settings');
        assert.strictEqual(menuItem.component.engine, '@fleetbase/loconav-engine');
        assert.strictEqual(menuItem.component.name, 'loconav-settings');
    });
});
