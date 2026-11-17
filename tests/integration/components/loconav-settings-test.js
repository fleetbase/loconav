import { module, test } from 'qunit';
import { setupRenderingTest } from 'dummy/tests/helpers';
import { render, click } from '@ember/test-helpers';
import { hbs } from 'ember-cli-htmlbars';
import Service from '@ember/service';

const PROVIDER = {
    key: 'loconav',
    label: 'LocoNav',
    description: 'LocoNav provides GPS tracking, vehicle telematics and fleet management for commercial fleets.',
    webhook_url: 'https://api.fleetbase.test/webhooks/telematics/loconav',
    required_fields: [
        { name: 'admin_token', label: 'Admin Authentication Token', required: true },
        { name: 'user_id', label: 'User ID', required: true },
        { name: 'base_url', label: 'API Base URL', required: false },
    ],
};

module('Integration | Component | loconav-settings', function (hooks) {
    setupRenderingTest(hooks);

    hooks.beforeEach(function () {
        const calls = (this.calls = { fetch: [], transitions: [], success: [], error: [] });
        this.response = Promise.resolve(PROVIDER);

        const test = this;
        this.owner.register(
            'service:fetch',
            class extends Service {
                get(path, query, options) {
                    calls.fetch.push({ path, query, options });
                    return test.response;
                }
            }
        );
        this.owner.register(
            'service:host-router',
            class extends Service {
                transitionTo(route) {
                    calls.transitions.push(route);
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

    test('it loads the LocoNav provider from the extension API', async function (assert) {
        await render(hbs`<LoconavSettings />`);

        assert.deepEqual(this.calls.fetch, [{ path: 'provider', query: {}, options: { namespace: 'loconav/int/v1' } }]);
        assert.dom('[data-test-loconav-description]').hasText(PROVIDER.description);
        assert.dom('[data-test-loconav-credential]').exists({ count: 3 });
        assert.dom('[data-test-loconav-credential="admin_token"]').hasText('Admin Authentication Token');
        assert.dom('[data-test-loconav-credential="base_url"]').includesText('(optional)');
        assert.dom('[data-test-loconav-webhook-url]').hasText(PROVIDER.webhook_url);
    });

    test('connecting opens a new Fleet-Ops telematic connection', async function (assert) {
        await render(hbs`<LoconavSettings />`);
        await click('[data-test-loconav-connect]');

        assert.deepEqual(this.calls.transitions, ['console.fleet-ops.connectivity.telematics.new']);
    });

    test('copying the webhook URL puts it on the clipboard', async function (assert) {
        const written = [];
        const original = Object.getOwnPropertyDescriptor(window.navigator, 'clipboard');
        Object.defineProperty(window.navigator, 'clipboard', { configurable: true, value: { writeText: async (text) => written.push(text) } });

        try {
            await render(hbs`<LoconavSettings />`);
            await click('[data-test-loconav-copy-webhook]');
        } finally {
            if (original) {
                Object.defineProperty(window.navigator, 'clipboard', original);
            } else {
                delete window.navigator.clipboard;
            }
        }

        assert.deepEqual(written, [PROVIDER.webhook_url]);
        assert.deepEqual(this.calls.success, ['Webhook URL copied.']);
    });

    test('a clipboard that refuses the write reports an error', async function (assert) {
        const original = Object.getOwnPropertyDescriptor(window.navigator, 'clipboard');
        Object.defineProperty(window.navigator, 'clipboard', {
            configurable: true,
            value: {
                writeText: async () => {
                    throw new Error('denied');
                },
            },
        });

        try {
            await render(hbs`<LoconavSettings />`);
            await click('[data-test-loconav-copy-webhook]');
        } finally {
            if (original) {
                Object.defineProperty(window.navigator, 'clipboard', original);
            } else {
                delete window.navigator.clipboard;
            }
        }

        assert.deepEqual(this.calls.error, ['Unable to copy the webhook URL.']);
    });

    test('a provider without a webhook URL hides the webhook section', async function (assert) {
        this.response = Promise.resolve({ ...PROVIDER, webhook_url: null, description: null });

        await render(hbs`<LoconavSettings />`);

        assert.dom('[data-test-loconav-webhook-url]').doesNotExist();
        assert.dom('[data-test-loconav-description]').hasText('Connect a LocoNav account to bring its devices and positions into Fleet-Ops.');
    });

    test('a failed request shows the error', async function (assert) {
        this.response = Promise.reject(new Error('Unauthenticated.'));

        await render(hbs`<LoconavSettings />`);

        assert.dom('[data-test-loconav-error]').hasText('Unauthenticated.');
        assert.dom('[data-test-loconav-connect]').doesNotExist();
    });
});
