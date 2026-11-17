<h1 align="center">Fleetbase LocoNav</h1>

<p align="center">
    LocoNav fleet management and telematics for Fleetbase Fleet-Ops.
</p>

<p align="center">
    <a href="https://github.com/fleetbase/loconav/blob/main/LICENSE.md"><img src="https://img.shields.io/badge/license-AGPL--3.0--or--later-blue.svg" alt="License: AGPL-3.0-or-later" /></a>
    <a href="https://github.com/fleetbase/loconav/actions/workflows/server.yml"><img src="https://github.com/fleetbase/loconav/actions/workflows/server.yml/badge.svg" alt="PHP CI" /></a>
    <a href="https://github.com/fleetbase/loconav/actions/workflows/ember.yml"><img src="https://github.com/fleetbase/loconav/actions/workflows/ember.yml/badge.svg" alt="Ember CI" /></a>
    <a href="https://codecov.io/gh/fleetbase/loconav"><img src="https://codecov.io/gh/fleetbase/loconav/branch/main/graph/badge.svg" alt="Coverage" /></a>
</p>

## Overview

LocoNav is a telematics extension for Fleetbase. It adds [LocoNav](https://loconav.com) to Fleet-Ops' telematic provider registry, so an organisation connects its LocoNav account from Fleet-Ops and gets its LocoNav devices, positions and alerts in Fleet-Ops.

The extension ships as a Laravel package and an Ember engine. The Laravel package provides the LocoNav provider, which Fleet-Ops' telematics service uses to test credentials, discover devices and normalise webhook payloads. The Ember engine adds a LocoNav screen to Fleet-Ops' settings.

## Contents

- [Features](#features)
- [Architecture](#architecture)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Development](#development)
- [Documentation](#documentation)
- [Contributing](#contributing)
- [Security](#security)
- [License](#license)

## Features

### Connections

- LocoNav appears with Fleet-Ops' native telematics providers, under the key `loconav`.
- Each organisation connects its own LocoNav account with its admin authentication token and user ID. Fleet-Ops stores the credentials encrypted on the connection.
- A connection can set its own LocoNav API base URL; otherwise it uses the configured default, `https://marketplace.loconav.com`.
- Testing a connection lists one device from LocoNav with the connection's credentials and reports whether LocoNav accepted them.

### Device discovery

- Fleet-Ops discovers a connection's devices from LocoNav's `devices` endpoint, a page at a time (100 per page by default).
- Devices are identified by their serial number, falling back to the device ID or IMEI and then the LocoNav ID. The LocoNav ID and vehicle number are kept on the device.
- A device's active state, online flag, last position, speed, heading and last report time are mapped onto the Fleet-Ops device.

### Webhooks

- LocoNav webhooks are received by Fleet-Ops at `webhooks/telematics/loconav`.
- A delivery can be a single event, or a list of events under `data`. Each event links or updates the reporting device and is stored as a device event, with its alert type, position, speed, heading and time.
- Epoch-second and date-string times are both accepted. An event without a type is stored as a `location_update`.

### Console

- A LocoNav screen in Fleet-Ops' settings lists the credentials a connection needs, opens a new Fleet-Ops telematics connection, and shows the webhook URL to configure in LocoNav, with a copy button.

## Architecture

The extension is split into two packages:

| Package | Runtime | Description |
| --- | --- | --- |
| `fleetbase/loconav-integration` | Laravel / PHP | The LocoNav telematic provider, its registration with Fleet-Ops, configuration, and the internal API the console uses. |
| `@fleetbase/loconav-engine` | Ember | The LocoNav settings screen registered into Fleet-Ops. |

`Fleetbase\Loconav\Providers\LoconavServiceProvider` registers core-api and Fleet-Ops, merges `server/config/loconav.php` into the `loconav` config, and adds LocoNav to every `TelematicProviderRegistry` the container resolves. `Fleetbase\Loconav\Telematics\LoconavProvider` extends Fleet-Ops' `AbstractProvider` and implements its `TelematicProviderInterface`. It calls LocoNav's v1 API with the `Admin-Authentication` and `User-Id` headers, inside Fleet-Ops' per-connection rate limit.

| Route | Authentication | Purpose |
| --- | --- | --- |
| `GET /loconav/int/v1/provider` | Fleetbase session | The LocoNav provider as Fleet-Ops lists it, with its credential fields, webhook URL and the extension's API version. |
| `/webhooks/telematics/loconav` (Fleet-Ops) | Public | LocoNav webhook deliveries. |
| `/int/v1/telematics/*` (Fleet-Ops) | Fleetbase session | Creating, testing and discovering LocoNav connections. |

The engine mounts at the extension route `loconav`. Its `addon/extension.js` registers the `loconav-settings` component as the LocoNav item in Fleet-Ops' settings section. The engine's `assets/` are served from the engine's public tree; the provider icon is `/engines-dist/images/loconav-icon.svg`.

## Requirements

- PHP `^8.2`
- `fleetbase/core-api` `^2.0` (Laravel 12)
- `fleetbase/fleetops-api` `^0.7.0`
- Node.js `>= 18` (CI builds on Node.js 22)
- pnpm
- A LocoNav account with an admin authentication token and user ID

## Installation

Install the extension from the Fleetbase extensions registry in the console, or add both packages to a Fleetbase installation:

```bash
composer require fleetbase/loconav-integration
```

```bash
pnpm install @fleetbase/loconav-engine
```

The extension has no migrations. Fleet-Ops stores LocoNav connections, devices and events in its own telematics tables.

## Configuration

Connect an account in the console:

1. Open Fleet-Ops, then Connectivity > Telematics, and create a connection with the LocoNav provider. The LocoNav item in Fleet-Ops' settings links there too.
2. Enter the LocoNav **Admin Authentication Token** and **User ID**. Under the advanced fields, set **API Base URL** only if LocoNav gave you a different API host.
3. Test the connection, then save it and discover devices.
4. In LocoNav, point webhooks at the URL shown on the LocoNav settings screen (`<api-host>/webhooks/telematics/loconav`), adding `?telematic=<connection id>` so Fleet-Ops matches each delivery to the connection.

Server settings in `server/config/loconav.php`:

| Key | Environment variable | Default | Purpose |
| --- | --- | --- | --- |
| `loconav.base_url` | `LOCONAV_BASE_URL` | `https://marketplace.loconav.com` | LocoNav API host for connections that do not set their own. |
| `loconav.namespace` | | `api/v1` | Path of LocoNav's API under the host. |
| `loconav.per_page` | `LOCONAV_PER_PAGE` | `100` | Page size for device discovery. |
| `loconav.api.routing.prefix` | | `loconav` | Prefix of the extension's routes. |

## Development

### Fleetbase workspace linking

When working on LocoNav inside a full Fleetbase checkout, use Fleetbase's package linker from the repository root instead of hand-editing `console/package.json`, `api/composer.json`, or `console/pnpm-workspace.yaml`.

Install the linker once from the Fleetbase repository root:

```bash
npm link
```

Enable LocoNav as a local development package:

```bash
flb-package-linker enable loconav
flb-package-linker install loconav
```

Use `--install` to let the linker run the required package-manager commands immediately:

```bash
flb-package-linker enable loconav --install
```

Check link state with:

```bash
flb-package-linker status
flb-package-linker doctor
```

See the [Fleetbase development setup guide](https://www.fleetbase.io/docs/platform/quickstart/development-setup) for Docker mounts, local Ember dev server setup, package-linker details, and unlink/reset commands. Fleetbase runs Laravel Octane, so reload the API worker after PHP changes:

```bash
docker compose exec application php artisan octane:reload
```

### Package-level development

Install dependencies:

```bash
composer install
pnpm install
```

Frontend checks:

```bash
pnpm lint
pnpm test:ember
pnpm build
```

Backend checks:

```bash
composer test:lint
composer test:types
composer test:unit
composer audit
```

Coverage needs Xdebug or PCOV. `composer coverage:baseline` writes `coverage/clover.xml` and prints a summary; CI uploads it to Codecov.

```bash
XDEBUG_MODE=coverage composer coverage:baseline
```

The PHP tests run without `laravel/framework`. `server/tests/Support` boots the container, config, cache, logging, HTTP client and router the extension uses, with guarded stand-ins for the framework's global helpers.

## Documentation

- [Fleet-Ops telematics](https://www.fleetbase.io/docs/fleet-ops/connectivity/telematics/overview)
- [Fleetbase development setup](https://www.fleetbase.io/docs/platform/quickstart/development-setup)
- [Release notes](RELEASE.md)

## Contributing

Contributions are welcome. Please read the [contributing guide](CONTRIBUTING.md) before opening a pull request.

For local changes, keep frontend and backend checks focused on the area you touched and include relevant test output in your pull request.

## Security

Please do not report security issues in public GitHub issues. Contact Fleetbase at [hello@fleetbase.io](mailto:hello@fleetbase.io) with details so the team can coordinate a responsible fix.

## License

Fleetbase LocoNav is open-source software licensed under the [AGPL-3.0-or-later](LICENSE.md).
