<?php

use Fleetbase\Loconav\Http\Controllers\LoconavController;
use Fleetbase\Loconav\Tests\Support\TestCase;

uses(TestCase::class);

test('the provider endpoint returns the descriptor, webhook URL and API version', function () {
    $data = (new LoconavController())->provider()->getData(true);

    expect($data)->toMatchArray([
        'key'               => 'loconav',
        'label'             => 'LocoNav',
        'supports_webhooks' => true,
        'version'           => '0.1.0',
    ])->and($data['webhook_url'])->toEndWith('webhooks/telematics/loconav')
        ->and(array_column($data['required_fields'], 'name'))->toBe(['admin_token', 'user_id', 'base_url'])
        ->and($data)->not->toHaveKey('driver_class');
});
