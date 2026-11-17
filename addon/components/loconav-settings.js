import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';

/**
 * Explains how to connect a LocoNav account to Fleet-Ops.
 *
 * The provider details, credential fields and webhook URL come from the extension's
 * API, which describes LocoNav as Fleet-Ops' telematic provider registry lists it.
 */
export default class LoconavSettingsComponent extends Component {
    @service fetch;
    @service hostRouter;
    @service notifications;
    @tracked provider = null;
    @tracked error = null;

    constructor() {
        super(...arguments);
        this.loadProvider.perform();
    }

    get credentialFields() {
        return this.provider?.required_fields ?? [];
    }

    get webhookUrl() {
        return this.provider?.webhook_url ?? null;
    }

    @task *loadProvider() {
        try {
            this.provider = yield this.fetch.get('provider', {}, { namespace: 'loconav/int/v1' });
            this.error = null;
        } catch (error) {
            this.error = error?.message ?? 'Unable to load the LocoNav provider.';
        }
    }

    @action connect() {
        return this.hostRouter.transitionTo('console.fleet-ops.connectivity.telematics.new');
    }

    @action async copyWebhookUrl() {
        try {
            await navigator.clipboard.writeText(this.webhookUrl);
            this.notifications.success('Webhook URL copied.');
        } catch (error) {
            this.notifications.error('Unable to copy the webhook URL.');
        }
    }
}
