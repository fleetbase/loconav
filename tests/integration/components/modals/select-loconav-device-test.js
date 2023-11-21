import { module, test } from 'qunit';
import { setupRenderingTest } from 'dummy/tests/helpers';
import { render } from '@ember/test-helpers';
import { hbs } from 'ember-cli-htmlbars';

module('Integration | Component | modals/select-loconav-device', function (hooks) {
  setupRenderingTest(hooks);

  test('it renders', async function (assert) {
    // Set any properties with this.set('myProperty', 'value');
    // Handle any actions with this.set('myAction', function(val) { ... });

    await render(hbs`<Modals::SelectLoconavDevice />`);

    assert.dom(this.element).hasText('');

    // Template block usage:
    await render(hbs`
      <Modals::SelectLoconavDevice>
        template block text
      </Modals::SelectLoconavDevice>
    `);

    assert.dom(this.element).hasText('template block text');
  });
});
