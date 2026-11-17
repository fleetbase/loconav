> v0.1.0 ~ "LocoNav as a Fleet-Ops telematics provider, on Laravel 12"

---
## Highlights

- **A Fleet-Ops telematics provider.** LocoNav now registers with Fleet-Ops' telematic provider registry. Each organisation connects its own LocoNav account from Fleet-Ops (Connectivity > Telematics) with its admin authentication token and user ID; Fleet-Ops stores the credentials encrypted on the connection, tests them, discovers the account's devices, and ingests LocoNav webhooks at `webhooks/telematics/loconav`.
- **LocoNav settings in Fleet-Ops.** The engine adds a LocoNav screen to Fleet-Ops' settings that lists the credentials a connection needs, links to a new connection, and shows the webhook URL to configure in LocoNav.
- **Laravel 12.** The server package runs on Laravel 12 with Carbon 3 and requires `fleetbase/core-api` ^2.0 and `fleetbase/fleetops-api` ^0.7.0. Laravel 10 installs stay on the v0.0.1 line.
- **No security advisory exceptions.** `composer audit` reports no advisories, and CI runs it on every build.
- **Tested.** Pest tests cover the server package and report coverage to Codecov, and the Ember tests run in CI.

---
## Breaking Changes

- **Global LocoNav credentials are gone.** `LOCONAV_AUTH_TOKEN`, `LOCONAV_ADMIN_TOKEN`, `LOCONAV_USER_ID`, `LOCONAV_PRIMARY_STREAM` and `LOCONAV_WEBHOOK_URL` are no longer read. Connect each LocoNav account from Fleet-Ops' telematics instead. `LOCONAV_BASE_URL` still sets the default API URL.
- **Vehicles and drivers are no longer pushed to LocoNav.** The model observers that created, updated and deleted LocoNav vehicles and drivers whenever Fleet-Ops records changed, and the vehicle device management panel, are removed. Devices now come from LocoNav into Fleet-Ops through discovery and webhooks.
- **The `loconav/int/v1` device, settings and event receiver routes are removed.** Point LocoNav webhooks at Fleet-Ops' `webhooks/telematics/loconav` endpoint.

---
## Upgrading

- **Requires fleetbase/core-api v2.0.0** (Laravel 12, PHP 8.2 or later) and `fleetbase/fleetops-api` ^0.7.0. Upgrade the API to fleetbase/fleetbase v0.8.0 first, then this extension.
- After upgrading, create a LocoNav connection in Fleet-Ops for each account, then update the webhook URL in LocoNav.
