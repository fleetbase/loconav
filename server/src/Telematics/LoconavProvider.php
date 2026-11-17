<?php

namespace Fleetbase\Loconav\Telematics;

use Fleetbase\FleetOps\Support\Telematics\Providers\AbstractProvider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

/**
 * LocoNav telematics provider for Fleet-Ops.
 *
 * Fleet-Ops' telematics service resolves this class from its provider registry,
 * connects it to an organisation's LocoNav telematic connection, and calls it to test
 * credentials, discover devices and normalise webhook payloads.
 *
 * Requests go to LocoNav's marketplace API and authenticate with the
 * `Admin-Authentication` and `User-Id` headers.
 */
class LoconavProvider extends AbstractProvider
{
    public const KEY = 'loconav';

    public const DEFAULT_BASE_URL = 'https://marketplace.loconav.com';

    protected int $requestsPerMinute = 60;

    /**
     * Set the base URL and authentication headers from the connection's credentials.
     */
    protected function prepareAuthentication(): void
    {
        $this->baseUrl = static::apiUrl($this->stringOrNull($this->credentials['base_url'] ?? null));
        $this->headers = array_filter([
            'Admin-Authentication' => $this->stringOrNull($this->credentials['admin_token'] ?? null),
            'User-Id'              => $this->stringOrNull($this->credentials['user_id'] ?? null),
            'Accept'               => 'application/json',
        ], fn (?string $value) => $value !== null);
    }

    /**
     * The URL of LocoNav's v1 API, without a trailing slash.
     */
    public static function apiUrl(?string $baseUrl = null): string
    {
        $configured = Config::get('loconav.base_url');
        $namespace  = Config::get('loconav.namespace');

        if ($baseUrl === null || $baseUrl === '') {
            $baseUrl = is_string($configured) && $configured !== '' ? $configured : self::DEFAULT_BASE_URL;
        }

        $namespace = is_string($namespace) ? trim($namespace, '/') : 'api/v1';

        return rtrim($baseUrl, '/') . '/' . $namespace;
    }

    /**
     * Check that LocoNav accepts the credentials by listing a single device.
     *
     * @param array<string, mixed> $credentials
     *
     * @return array{success: bool, message: string, metadata: array<string, mixed>}
     */
    public function testConnection(array $credentials): array
    {
        try {
            $this->credentials = $credentials;
            $this->prepareAuthentication();

            $response = $this->request('GET', '/devices', ['per_page' => 1]);

            return [
                'success'  => true,
                'message'  => 'Connection successful',
                'metadata' => [
                    'devices_count' => count($this->extractList($response)),
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'success'  => false,
                'message'  => $e->getMessage(),
                'metadata' => [],
            ];
        }
    }

    /**
     * Fetch one page of LocoNav devices.
     *
     * LocoNav pages by number, so the cursor is the next page number.
     *
     * @param array<string, mixed> $options
     *
     * @return array{devices: list<array<mixed>>, next_cursor: string|null, has_more: bool}
     */
    public function fetchDevices(array $options = []): array
    {
        $perPage = max(1, $this->intOr($options['limit'] ?? Config::get('loconav.per_page'), 100));
        $page    = max(1, $this->intOr($options['cursor'] ?? null, 1));

        $response = $this->request('GET', '/devices', ['per_page' => $perPage, 'page' => $page]);
        $devices  = $this->extractList($response);
        $hasMore  = count($devices) >= $perPage;

        return [
            'devices'     => $devices,
            'next_cursor' => $hasMore ? (string) ($page + 1) : null,
            'has_more'    => $hasMore,
        ];
    }

    /**
     * Fetch a single device by its LocoNav id or serial number.
     *
     * LocoNav lists devices filtered by serial number, so the lookup asks for that
     * filter and then matches either identifier.
     *
     * @return array<mixed>
     */
    public function fetchDeviceDetails(string $externalId): array
    {
        $response = $this->request('GET', '/devices', ['serial_number' => $externalId, 'per_page' => 100]);

        foreach ($this->extractList($response) as $device) {
            if ($this->stringOrNull($device['id'] ?? null) === $externalId || $this->stringOrNull($device['serial_number'] ?? null) === $externalId) {
                return $device;
            }
        }

        return [];
    }

    /**
     * @param array<mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function normalizeDevice(array $payload): array
    {
        $serialNumber = $this->stringOrNull($payload['serial_number'] ?? $payload['device_id'] ?? $payload['imei'] ?? null);
        $externalId   = $serialNumber ?? $this->stringOrNull($payload['id'] ?? null);

        return [
            'device_id'     => $externalId,
            'external_id'   => $externalId,
            'name'          => $this->stringOrNull($payload['name'] ?? null) ?? $this->stringOrNull($payload['vehicle_number'] ?? null) ?? $serialNumber ?? 'LocoNav Device',
            'provider'      => self::KEY,
            'model'         => $payload['model'] ?? $payload['device_type'] ?? null,
            'serial_number' => $serialNumber,
            'imei'          => $this->stringOrNull($payload['imei'] ?? null),
            'status'        => $this->normalizeStatus($payload),
            'online'        => $this->resolveOnline($payload),
            'last_seen_at'  => $this->parseTimestamp($this->extractTimestamp($payload)),
            'location'      => $this->extractPosition($payload),
            'speed'         => $payload['speed'] ?? null,
            'heading'       => $payload['heading'] ?? $payload['orientation'] ?? null,
            'meta'          => [
                'raw'            => $payload,
                'loconav_id'     => $payload['id'] ?? null,
                'vehicle_number' => $payload['vehicle_number'] ?? null,
            ],
        ];
    }

    /**
     * @param array<mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function normalizeEvent(array $payload): array
    {
        $deviceId = $this->stringOrNull($payload['serial_number'] ?? $payload['device_id'] ?? $payload['imei'] ?? $payload['vehicle_number'] ?? null);

        return [
            'external_id' => $this->stringOrNull($payload['id'] ?? null) ?? $deviceId,
            'device_id'   => $deviceId,
            'event_type'  => $payload['alert_type'] ?? $payload['event_type'] ?? $payload['type'] ?? 'location_update',
            'occurred_at' => $this->parseTimestamp($this->extractTimestamp($payload)) ?? Carbon::now()->toDateTimeString(),
            'online'      => $this->resolveOnline($payload),
            'location'    => $this->extractPosition($payload),
            'speed'       => $payload['speed'] ?? null,
            'heading'     => $payload['heading'] ?? $payload['orientation'] ?? null,
            'meta'        => [
                'raw'            => $payload,
                'vehicle_number' => $payload['vehicle_number'] ?? null,
            ],
        ];
    }

    /**
     * @param array<mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function normalizeSensor(array $payload): array
    {
        return [
            'sensor_type' => $payload['sensor_type'] ?? $payload['type'] ?? 'generic',
            'value'       => $payload['value'] ?? null,
            'unit'        => $payload['unit'] ?? null,
            'recorded_at' => $this->parseTimestamp($this->extractTimestamp($payload)) ?? Carbon::now()->toDateTimeString(),
            'meta'        => $payload,
        ];
    }

    /**
     * Normalise a LocoNav webhook delivery.
     *
     * A delivery is either a single event object or a list of events under `data`.
     * Each event also reports the device that sent it.
     *
     * @param array<mixed> $payload
     * @param array<mixed> $headers
     *
     * @return array{devices: list<array<string, mixed>>, events: list<array<string, mixed>>, sensors: list<array<string, mixed>>}
     */
    public function processWebhook(array $payload, array $headers = []): array
    {
        $items = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : [$payload];
        $items = array_is_list($items) ? $items : [$items];

        $devices = [];
        $events  = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $device = $this->normalizeDevice($item);
            if ($device['device_id'] !== null) {
                $devices[] = $device;
            }

            $events[] = $this->normalizeEvent($item);
        }

        return [
            'devices' => $devices,
            'events'  => $events,
            'sensors' => [],
        ];
    }

    public function supportsWebhooks(): bool
    {
        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getCredentialSchema(): array
    {
        return static::credentialFields();
    }

    /**
     * The credential fields Fleet-Ops asks for when connecting a LocoNav account.
     *
     * @return list<array<string, mixed>>
     */
    public static function credentialFields(): array
    {
        return [
            [
                'name'        => 'admin_token',
                'label'       => 'Admin Authentication Token',
                'type'        => 'password',
                'placeholder' => 'Enter your LocoNav admin authentication token',
                'required'    => true,
                'validation'  => 'string',
            ],
            [
                'name'        => 'user_id',
                'label'       => 'User ID',
                'type'        => 'text',
                'placeholder' => 'Enter your LocoNav user ID',
                'required'    => true,
                'validation'  => 'string',
            ],
            [
                'name'        => 'base_url',
                'label'       => 'API Base URL',
                'type'        => 'text',
                'placeholder' => self::DEFAULT_BASE_URL,
                'required'    => false,
                'advanced'    => true,
                'validation'  => 'nullable|url',
            ],
        ];
    }

    /**
     * The descriptor Fleet-Ops' telematic provider registry lists LocoNav with.
     *
     * @return array<string, mixed>
     */
    public static function descriptor(): array
    {
        return [
            'key'                => self::KEY,
            'label'              => 'LocoNav',
            'type'               => 'native',
            'driver_class'       => static::class,
            'icon'               => '/engines-dist/images/loconav-icon.svg',
            'description'        => 'LocoNav provides GPS tracking, vehicle telematics and fleet management for commercial fleets.',
            'docs_url'           => 'https://loconav.com',
            'required_fields'    => static::credentialFields(),
            'supports_webhooks'  => true,
            'supports_discovery' => true,
            'metadata'           => [
                'pagination' => 'page',
                'auth_type'  => 'headers',
            ],
        ];
    }

    /**
     * The records in a LocoNav response, which wraps them in `data`.
     *
     * @return list<array<mixed>>
     */
    protected function extractList(mixed $response): array
    {
        $data = is_array($response) && array_key_exists('data', $response) ? $response['data'] : $response;

        if (!is_array($data)) {
            return [];
        }

        // A response may key its records rather than list them.
        return array_values(array_filter($data, 'is_array'));
    }

    /**
     * @param array<mixed> $payload
     *
     * @return array{lat: float|null, lng: float|null}
     */
    protected function extractPosition(array $payload): array
    {
        $position = $payload['location'] ?? $payload['last_location'] ?? $payload['position'] ?? $payload;
        if (!is_array($position)) {
            $position = [];
        }

        $lat = $position['latitude'] ?? $position['lat'] ?? null;
        $lng = $position['longitude'] ?? $position['lng'] ?? $position['long'] ?? null;

        return [
            'lat' => is_numeric($lat) ? (float) $lat : null,
            'lng' => is_numeric($lng) ? (float) $lng : null,
        ];
    }

    /**
     * @param array<mixed> $payload
     */
    protected function extractTimestamp(array $payload): mixed
    {
        return $payload['timestamp']
            ?? $payload['time']
            ?? $payload['received_at']
            ?? $payload['updated_at']
            ?? data_get($payload, 'location.timestamp')
            ?? data_get($payload, 'last_location.timestamp');
    }

    protected function parseTimestamp(mixed $value): ?string
    {
        try {
            // LocoNav reports epoch seconds; strings are parsed as dates.
            if (is_numeric($value)) {
                return Carbon::createFromTimestamp((int) $value)->toDateTimeString();
            }

            if (is_string($value) && $value !== '') {
                return Carbon::parse($value)->toDateTimeString();
            }
        } catch (\Throwable) {
            // An unparseable time is treated as no time.
        }

        return null;
    }

    /**
     * @param array<mixed> $payload
     */
    protected function resolveOnline(array $payload): ?bool
    {
        $value = $payload['online'] ?? $payload['is_online'] ?? null;

        if ($value === null) {
            $position = $this->extractPosition($payload);

            return $position['lat'] !== null && $position['lng'] !== null ? true : null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    /**
     * @param array<mixed> $payload
     */
    protected function normalizeStatus(array $payload): string
    {
        if (array_key_exists('is_active', $payload)) {
            return filter_var($payload['is_active'], FILTER_VALIDATE_BOOLEAN) ? 'active' : 'inactive';
        }

        $status = strtolower($this->stringOrNull($payload['status'] ?? null) ?? 'active');

        return in_array($status, ['inactive', 'offline', 'deactivated', 'disabled'], true) ? 'inactive' : 'active';
    }

    protected function stringOrNull(mixed $value): ?string
    {
        if (is_string($value)) {
            return $value === '' ? null : $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return null;
    }

    protected function intOr(mixed $value, int $default): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }
}
