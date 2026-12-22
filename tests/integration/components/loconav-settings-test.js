import { module, test } from 'qunit';
import { setupRenderingTest } from 'dummy/tests/helpers';
import { render, click } from '@ember/test-helpers';
import { setupIntl } from 'ember-intl/test-support';
import { hbs } from 'ember-cli-htmlbars';
import Service from '@ember/service';

const WEBHOOK = 'https://api.fleetbase.test/webhooks/telematics/loconav';

const PROVIDER = {
    key: 'loconav',
    label: 'LocoNav',
    description: 'LocoNav provides GPS tracking, vehicle telematics and fleet management for commercial fleets.',
    docs_url: 'https://loconav.com',
    webhook_url: WEBHOOK,
    required_fields: [
        { name: 'admin_token', label: 'Admin Authentication Token', required: true },
        { name: 'user_id', label: 'User ID', required: true },
        { name: 'base_url', label: 'API Base URL', required: false },
    ],
};

const CONNECTIONS = [
    { public_id: 'telematic_a1', name: 'Fleet A', status: 'connected', meta: { last_sync_total: 12 } },
    { public_id: 'telematic_b2', name: 'Fleet B', status: 'error', meta: {} },
];

module('Integration | Component | loconav-settings', function (hooks) {
    setupRenderingTest(hooks);
    setupIntl(hooks, 'en-us');

    hooks.beforeEach(function () {
        const calls = (this.calls = { fetch: [], query: [], transitions: [], success: [], error: [] });
        this.response = () => Promise.resolve(PROVIDER);
        this.connections = CONNECTIONS;
        this.permissions = ['fleet-ops list telematic', 'fleet-ops create telematic'];

        const test = this;
        this.owner.register(
            'service:fetch',
            class extends Service {
                get(path, query, options) {
                    calls.fetch.push({ path, query, options });
                    return test.response();
                }
            }
        );
        this.owner.register(
            'service:store',
            class extends Service {
                query(model, query) {
                    calls.query.push({ model, query });
                    return Promise.resolve(test.connections);
                }
            }
        );
        this.owner.register(
            'service:abilities',
            class extends Service {
                can(permission) {
                    return test.permissions.includes(permission);
                }
            }
        );
        this.owner.register(
            'service:host-router',
            class extends Service {
                transitionTo(...args) {
                    calls.transitions.push(args);
                }
            }
        );
        this.owner.register(
            'service:notifications',
            class extends Service {
                success(message) {
                    calls.success.push(message);
                }
                error(message) {
                    calls.error.push(message);
                }
            }
        );
    });

    function stubClipboard(writeText) {
        const original = Object.getOwnPropertyDescriptor(window.navigator, 'clipboard');
        Object.defineProperty(window.navigator, 'clipboard', { configurable: true, value: { writeText } });

        return () => {
            if (original) {
                Object.defineProperty(window.navigator, 'clipboard', original);
            } else {
                delete window.navigator.clipboard;
            }
        };
    }

    test('it loads the provider and the LocoNav connections', async function (assert) {
        await render(hbs`<LoconavSettings />`);

        assert.deepEqual(this.calls.fetch, [{ path: 'provider', query: {}, options: { namespace: 'loconav/int/v1' } }]);
        assert.deepEqual(this.calls.query, [{ model: 'telematic', query: { provider: 'loconav', sort: '-created_at' } }]);
        assert.dom('[data-test-loconav-description]').hasText(PROVIDER.description);
        assert.dom('[data-test-loconav-credential]').exists({ count: 3 });
        assert.dom('[data-test-loconav-credential="admin_token"]').includesText('Admin Authentication Token');
        assert.dom('[data-test-loconav-webhook-url]').hasText(WEBHOOK);
    });

    test('each connection lists its status, devices and its own webhook URL', async function (assert) {
        await render(hbs`<LoconavSettings />`);

        assert.dom('[data-test-loconav-connection]').exists({ count: 2 });
        assert.dom('[data-test-loconav-connection="telematic_a1"]').includesText('Fleet A');
        assert.dom('[data-test-loconav-connection="telematic_a1"]').includesText('12');
        assert.dom('[data-test-loconav-connection="telematic_a1"] [data-test-loconav-connection-status]').hasClass('is-success');
        assert.dom('[data-test-loconav-connection="telematic_b2"] [data-test-loconav-connection-status]').hasClass('is-warning');
        assert.dom('[data-test-loconav-connection="telematic_a1"] [data-test-loconav-connection-webhook]').hasText(`${WEBHOOK}?telematic=telematic_a1`);
    });

    test('opening a connection goes to its Fleet-Ops telematics sheet', async function (assert) {
        await render(hbs`<LoconavSettings />`);
        await click('[data-test-loconav-connection="telematic_b2"]');

        assert.deepEqual(this.calls.transitions, [['console.fleet-ops.connectivity.telematics.index.details', 'telematic_b2']]);
    });

    test('connecting opens a new Fleet-Ops telematic with LocoNav chosen', async function (assert) {
        await render(hbs`<LoconavSettings />`);
        await click('[data-test-loconav-connect]');

        assert.deepEqual(this.calls.transitions, [['console.fleet-ops.connectivity.telematics.index.new', { queryParams: { setupProvider: 'loconav' } }]]);
    });

    test("copying a connection's webhook URL copies it without opening the connection", async function (assert) {
        const written = [];
        const restore = stubClipboard(async (text) => written.push(text));

        try {
            await render(hbs`<LoconavSettings />`);
            await click('[data-test-loconav-connection="telematic_a1"] [data-test-loconav-copy-connection-webhook]');
        } finally {
            restore();
        }

        assert.deepEqual(written, [`${WEBHOOK}?telematic=telematic_a1`]);
        assert.strictEqual(this.calls.success.length, 1);
        assert.deepEqual(this.calls.transitions, []);
    });

    test('a clipboard that refuses the write reports an error', async function (assert) {
        const restore = stubClipboard(async () => {
            throw new Error('denied');
        });

        try {
            await render(hbs`<LoconavSettings />`);
            await click('[data-test-loconav-copy-webhook]');
        } finally {
            restore();
        }

        assert.strictEqual(this.calls.error.length, 1);
    });

    test('without connections it shows the empty state with Connect', async function (assert) {
        this.connections = [];

        await render(hbs`<LoconavSettings />`);

        assert.dom('[data-test-loconav-empty]').exists();
        assert.dom('[data-test-loconav-connection]').doesNotExist();
    });

    test('without permission to list telematics the connections are not loaded or shown', async function (assert) {
        this.permissions = [];

        await render(hbs`<LoconavSettings />`);

        assert.deepEqual(this.calls.query, []);
        assert.dom('[data-test-loconav-connection]').doesNotExist();
        assert.dom('[data-test-loconav-connect]').doesNotExist();
        assert.dom('[data-test-loconav-webhook-url]').hasText(WEBHOOK);
    });

    test('a provider without a webhook URL hides the webhook section and URLs', async function (assert) {
        this.response = () => Promise.resolve({ ...PROVIDER, webhook_url: null });

        await render(hbs`<LoconavSettings />`);

        assert.dom('[data-test-loconav-webhook-url]').doesNotExist();
        assert.dom('[data-test-loconav-connection-webhook]').doesNotExist();
    });

    test('a failed request shows the error', async function (assert) {
        this.response = () => Promise.reject(new Error('Unauthenticated.'));

        await render(hbs`<LoconavSettings />`);

        assert.dom('[data-test-loconav-error]').includesText('Unauthenticated.');
        assert.dom('[data-test-loconav-connection]').doesNotExist();
    });
});
