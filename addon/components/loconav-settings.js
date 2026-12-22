import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';

const TELEMATICS_ROUTE = 'console.fleet-ops.connectivity.telematics.index';

/** How each telematic status reads in a connection's tag. */
const STATUS_TONES = {
    connected: 'is-success',
    active: 'is-success',
    synchronizing: 'is-info',
    error: 'is-warning',
    degraded: 'is-warning',
    disconnected: 'is-warning',
};

/**
 * Fleet-Ops › Settings › LocoNav.
 *
 * Lists the organization's LocoNav connections (Fleet-Ops telematics whose provider is
 * LocoNav), each with the webhook URL to configure in LocoNav, and explains what a new
 * connection asks for. Connections are created, tested and synced in Fleet-Ops'
 * telematics sheet; this page opens it.
 *
 * The provider details, credential fields and webhook URL come from the extension's API,
 * which describes LocoNav as Fleet-Ops' telematic provider registry lists it.
 */
export default class LoconavSettingsComponent extends Component {
    @service fetch;
    @service store;
    @service hostRouter;
    @service notifications;
    @service abilities;
    @service intl;
    @tracked provider = null;
    @tracked connections = [];
    @tracked error = null;

    constructor() {
        super(...arguments);
        this.load.perform();
    }

    get canList() {
        return this.abilities.can('fleet-ops list telematic');
    }

    get canCreate() {
        return this.abilities.can('fleet-ops create telematic');
    }

    get description() {
        return this.provider?.description ?? this.intl.t('loconav.settings.description-fallback');
    }

    get credentialFields() {
        return this.provider?.required_fields ?? [];
    }

    get webhookUrl() {
        return this.provider?.webhook_url ?? null;
    }

    get webhookSub() {
        return this.connections.length ? this.intl.t('loconav.settings.webhook-url-sub') : this.intl.t('loconav.settings.webhook-url-sub-short');
    }

    get rows() {
        return this.connections.map((telematic) => ({
            telematic,
            id: telematic.public_id,
            name: telematic.name || telematic.public_id,
            status: telematic.status ?? 'initialized',
            statusTone: STATUS_TONES[telematic.status] ?? '',
            devices: telematic.meta?.last_sync_total ?? null,
            webhookUrl: this.connectionWebhookUrl(telematic),
        }));
    }

    /** The webhook URL for one connection: the provider's URL with the connection's ID, so Fleet-Ops matches each delivery to it. */
    connectionWebhookUrl(telematic) {
        const url = this.webhookUrl;
        const id = telematic?.public_id;

        if (!url || !id) {
            return null;
        }

        return `${url}${url.includes('?') ? '&' : '?'}telematic=${id}`;
    }

    @task *load() {
        try {
            const [provider, connections] = yield Promise.all([
                this.fetch.get('provider', {}, { namespace: 'loconav/int/v1' }),
                this.canList ? this.store.query('telematic', { provider: 'loconav', sort: '-created_at' }) : [],
            ]);

            this.provider = provider;
            this.connections = connections?.toArray?.() ?? Array.from(connections ?? []);
            this.error = null;
        } catch (error) {
            this.error = error?.message ?? this.intl.t('loconav.settings.load-error');
        }
    }

    @action connect() {
        return this.hostRouter.transitionTo(`${TELEMATICS_ROUTE}.new`, { queryParams: { setupProvider: 'loconav' } });
    }

    @action open(row) {
        return this.hostRouter.transitionTo(`${TELEMATICS_ROUTE}.details`, row.id);
    }

    @action async copy(value, event) {
        event?.stopPropagation?.();

        try {
            await navigator.clipboard.writeText(value);
            this.notifications.success(this.intl.t('loconav.settings.copied'));
        } catch {
            this.notifications.error(this.intl.t('loconav.settings.copy-failed'));
        }
    }
}
