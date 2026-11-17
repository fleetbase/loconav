<?php

use Fleetbase\FleetOps\Contracts\TelematicProviderInterface;
use Fleetbase\Loconav\Telematics\LoconavProvider;
use Fleetbase\Loconav\Tests\Support\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(TestCase::class);

const CREDENTIALS = ['admin_token' => 'admin-token', 'user_id' => 'user-42'];

function loconav(array $credentials = CREDENTIALS): LoconavProvider
{
    // Stand in for Fleet-Ops connecting the provider to a telematic connection.
    $provider = new LoconavProvider();
    (fn () => [$this->credentials = $credentials, $this->prepareAuthentication()])->call($provider);

    return $provider;
}

afterEach(function () {
    Carbon::setTestNow();
});

test('it is a Fleet-Ops telematic provider that supports webhooks and discovery', function () {
    $provider = new LoconavProvider();

    expect($provider)->toBeInstanceOf(TelematicProviderInterface::class)
        ->and($provider->supportsWebhooks())->toBeTrue()
        ->and($provider->supportsDiscovery())->toBeTrue();
});

test('the API URL defaults to the configured base URL and v1 namespace', function () {
    expect(LoconavProvider::apiUrl())->toBe('https://marketplace.loconav.com/api/v1')
        ->and(LoconavProvider::apiUrl('https://eu.loconav.example/'))->toBe('https://eu.loconav.example/api/v1')
        ->and(LoconavProvider::apiUrl(''))->toBe('https://marketplace.loconav.com/api/v1');

    config(['loconav.base_url' => 'https://configured.example', 'loconav.namespace' => '/api/v2/']);

    expect(LoconavProvider::apiUrl())->toBe('https://configured.example/api/v2');
});

test('testing a connection lists a device with the admin token and user id headers', function () {
    Http::fake(['*' => Http::response(['data' => [['id' => 1, 'serial_number' => 'SN1']]])]);

    $result = (new LoconavProvider())->testConnection(CREDENTIALS);

    expect($result)->toBe(['success' => true, 'message' => 'Connection successful', 'metadata' => ['devices_count' => 1]]);
    Http::assertSent(function (Request $request) {
        return $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://marketplace.loconav.com/api/v1/devices')
            && $request['per_page'] === 1
            && $request->header('Admin-Authentication') === ['admin-token']
            && $request->header('User-Id') === ['user-42'];
    });
});

test('testing a connection uses the base URL a connection sets', function () {
    Http::fake(['*' => Http::response(['data' => []])]);

    (new LoconavProvider())->testConnection(CREDENTIALS + ['base_url' => 'https://partner.loconav.example']);

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://partner.loconav.example/api/v1/devices'));
});

test('testing a connection reports a rejected request as a failure', function () {
    Http::fake(['*' => Http::response(['error' => 'Unauthorized'], 401)]);

    $result = (new LoconavProvider())->testConnection(['admin_token' => 'wrong', 'user_id' => 'user-42']);

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('401')
        ->and($result['metadata'])->toBe([]);
});

test('the headers leave out blank credentials', function () {
    Http::fake(['*' => Http::response(['data' => []])]);

    (new LoconavProvider())->testConnection(['admin_token' => 'admin-token', 'user_id' => '']);

    Http::assertSent(fn (Request $request) => !$request->hasHeader('User-Id') && $request->hasHeader('Admin-Authentication'));
});

test('discovering devices pages by number and stops on a short page', function () {
    $provider = loconav();
    Http::fake([
        '*page=1*' => Http::response(['data' => [['serial_number' => 'A'], ['serial_number' => 'B']]]),
        '*page=2*' => Http::response(['data' => [['serial_number' => 'C']]]),
    ]);

    $first = $provider->fetchDevices(['limit' => 2]);
    expect($first['devices'])->toHaveCount(2)
        ->and($first['has_more'])->toBeTrue()
        ->and($first['next_cursor'])->toBe('2');

    $second = $provider->fetchDevices(['limit' => 2, 'cursor' => $first['next_cursor']]);
    expect($second['devices'])->toBe([['serial_number' => 'C']])
        ->and($second['has_more'])->toBeFalse()
        ->and($second['next_cursor'])->toBeNull();
});

test('discovering devices defaults to the configured page size', function () {
    $provider = loconav();
    config(['loconav.per_page' => 25]);
    Http::fake(['*' => Http::response(['data' => []])]);

    $result = $provider->fetchDevices();

    expect($result)->toBe(['devices' => [], 'next_cursor' => null, 'has_more' => false]);
    Http::assertSent(fn (Request $request) => $request['per_page'] === 25 && $request['page'] === 1);
});

test('a response that keys its records or is not a list yields its records', function () {
    $provider = loconav();
    Http::fake(['*' => Http::sequence()
        ->push(['data' => ['first' => ['serial_number' => 'A'], 'count' => 1]])
        ->push(['data' => 'unexpected'])
        ->push([['serial_number' => 'B']]),
    ]);

    expect($provider->fetchDevices(['limit' => 5])['devices'])->toBe([['serial_number' => 'A']])
        ->and($provider->fetchDevices(['limit' => 5])['devices'])->toBe([])
        ->and($provider->fetchDevices(['limit' => 5])['devices'])->toBe([['serial_number' => 'B']]);
});

test('device details match a device by serial number or LocoNav id', function () {
    $provider = loconav();
    Http::fake(['*' => Http::response(['data' => [['id' => 7, 'serial_number' => 'SN7'], ['id' => 8, 'serial_number' => 'SN8']]])]);

    expect($provider->fetchDeviceDetails('SN8'))->toBe(['id' => 8, 'serial_number' => 'SN8'])
        ->and($provider->fetchDeviceDetails('7'))->toBe(['id' => 7, 'serial_number' => 'SN7'])
        ->and($provider->fetchDeviceDetails('missing'))->toBe([]);

    Http::assertSent(fn (Request $request) => $request['serial_number'] === 'SN8');
});

test('a device is identified by its serial number and keeps its LocoNav id', function () {
    Carbon::setTestNow('2026-11-17 08:00:00');

    $device = (new LoconavProvider())->normalizeDevice([
        'id'             => 501,
        'serial_number'  => '0350544503407341',
        'vehicle_number' => 'KA01AB1234',
        'is_active'      => true,
        'latitude'       => '12.9716',
        'longitude'      => '77.5946',
        'speed'          => 42,
        'orientation'    => 180,
        'timestamp'      => 1795420800,
    ]);

    expect($device)->toMatchArray([
        'device_id'     => '0350544503407341',
        'external_id'   => '0350544503407341',
        'name'          => 'KA01AB1234',
        'provider'      => 'loconav',
        'serial_number' => '0350544503407341',
        'imei'          => null,
        'status'        => 'active',
        'online'        => true,
        'last_seen_at'  => Carbon::createFromTimestamp(1795420800)->toDateTimeString(),
        'location'      => ['lat' => 12.9716, 'lng' => 77.5946],
        'speed'         => 42,
        'heading'       => 180,
    ])->and($device['meta']['loconav_id'])->toBe(501)
        ->and($device['meta']['vehicle_number'])->toBe('KA01AB1234');
});

test('a device without a serial number falls back to its LocoNav id', function () {
    $device = (new LoconavProvider())->normalizeDevice(['id' => 9, 'name' => 'Truck 9', 'is_active' => false, 'status' => 'active']);

    expect($device['device_id'])->toBe('9')
        ->and($device['name'])->toBe('Truck 9')
        ->and($device['status'])->toBe('inactive')
        ->and($device['online'])->toBeNull()
        ->and($device['last_seen_at'])->toBeNull()
        ->and($device['location'])->toBe(['lat' => null, 'lng' => null]);
});

test('a device without any identifier is named generically and has no id', function () {
    $device = (new LoconavProvider())->normalizeDevice(['serial_number' => '', 'status' => 'Offline', 'location' => 'unknown']);

    expect($device['device_id'])->toBeNull()
        ->and($device['name'])->toBe('LocoNav Device')
        ->and($device['status'])->toBe('inactive')
        ->and($device['location'])->toBe(['lat' => null, 'lng' => null]);
});

test('a device reads its position, time and online flag from nested locations', function () {
    $device = (new LoconavProvider())->normalizeDevice([
        'imei'          => 356938035643809,
        'online'        => 'false',
        'last_location' => ['lat' => 1.3, 'long' => 103.8, 'timestamp' => '2026-11-17T08:30:00Z'],
    ]);

    expect($device['device_id'])->toBe('356938035643809')
        ->and($device['imei'])->toBe('356938035643809')
        ->and($device['status'])->toBe('active')
        ->and($device['online'])->toBeFalse()
        ->and($device['location'])->toBe(['lat' => 1.3, 'lng' => 103.8])
        ->and($device['last_seen_at'])->toBe('2026-11-17 08:30:00');
});

test('an event carries the reporting device, alert type and position', function () {
    $event = (new LoconavProvider())->normalizeEvent([
        'id'             => 'evt-1',
        'vehicle_number' => 'KA01AB1234',
        'alert_type'     => 'overspeed',
        'location'       => ['latitude' => 12.97, 'longitude' => 77.59, 'timestamp' => '2026-11-17 09:00:00'],
        'speed'          => 88,
        'heading'        => 90,
    ]);

    expect($event)->toMatchArray([
        'external_id' => 'evt-1',
        'device_id'   => 'KA01AB1234',
        'event_type'  => 'overspeed',
        'occurred_at' => '2026-11-17 09:00:00',
        'online'      => true,
        'location'    => ['lat' => 12.97, 'lng' => 77.59],
        'speed'       => 88,
        'heading'     => 90,
    ])->and($event['meta']['vehicle_number'])->toBe('KA01AB1234');
});

test('an event without a time or type is a location update stamped now', function () {
    Carbon::setTestNow('2026-11-17 10:00:00');

    $event = (new LoconavProvider())->normalizeEvent(['serial_number' => 'SN1', 'timestamp' => 'not a date']);

    expect($event['external_id'])->toBe('SN1')
        ->and($event['event_type'])->toBe('location_update')
        ->and($event['occurred_at'])->toBe('2026-11-17 10:00:00');
});

test('a sensor reading is normalised with its type, value and unit', function () {
    Carbon::setTestNow('2026-11-17 11:00:00');

    expect((new LoconavProvider())->normalizeSensor(['type' => 'fuel', 'value' => 55, 'unit' => '%']))->toMatchArray([
        'sensor_type' => 'fuel',
        'value'       => 55,
        'unit'        => '%',
        'recorded_at' => '2026-11-17 11:00:00',
    ])->and((new LoconavProvider())->normalizeSensor(['time' => '2026-11-16 12:00:00'])['sensor_type'])->toBe('generic');
});

test('a webhook with a single event reports its device and event', function () {
    $result = (new LoconavProvider())->processWebhook(['serial_number' => 'SN1', 'latitude' => 1.1, 'longitude' => 2.2]);

    expect($result['devices'])->toHaveCount(1)
        ->and($result['devices'][0]['device_id'])->toBe('SN1')
        ->and($result['events'])->toHaveCount(1)
        ->and($result['events'][0]['location'])->toBe(['lat' => 1.1, 'lng' => 2.2])
        ->and($result['sensors'])->toBe([]);
});

test('a webhook with a list of events skips entries that are not events or devices', function () {
    $result = (new LoconavProvider())->processWebhook(['data' => [
        ['serial_number' => 'SN1'],
        'noise',
        ['alert_type' => 'panic'],
    ]]);

    expect($result['devices'])->toHaveCount(1)
        ->and($result['events'])->toHaveCount(2)
        ->and($result['events'][1]['event_type'])->toBe('panic');
});

test('a webhook whose data is a single event object is handled as one event', function () {
    $result = (new LoconavProvider())->processWebhook(['data' => ['serial_number' => 'SN2']]);

    expect($result['devices'][0]['device_id'])->toBe('SN2')
        ->and($result['events'])->toHaveCount(1);
});

test('the credential schema asks for the admin token and user id, with an optional base URL', function () {
    $fields = collect((new LoconavProvider())->getCredentialSchema())->keyBy('name');

    expect($fields->keys()->all())->toBe(['admin_token', 'user_id', 'base_url'])
        ->and($fields['admin_token']['type'])->toBe('password')
        ->and($fields['admin_token']['required'])->toBeTrue()
        ->and($fields['user_id']['required'])->toBeTrue()
        ->and($fields['base_url']['required'])->toBeFalse()
        ->and($fields['base_url']['advanced'])->toBeTrue();
});

test('the descriptor names the provider class and its capabilities', function () {
    $descriptor = LoconavProvider::descriptor();

    expect($descriptor)->toMatchArray([
        'key'                => 'loconav',
        'label'              => 'LocoNav',
        'type'               => 'native',
        'driver_class'       => LoconavProvider::class,
        'icon'               => '/engines-dist/images/loconav-icon.svg',
        'supports_webhooks'  => true,
        'supports_discovery' => true,
    ])->and($descriptor['required_fields'])->toBe(LoconavProvider::credentialFields());
});
