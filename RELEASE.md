> v0.2.0 ~ "LocoNav settings in the window UI"

---
## New

- **LocoNav settings on the console's settings page** (Fleet-Ops › Settings › LocoNav): your LocoNav telematics connections with their status, devices and each connection's webhook URL, the credentials a connection asks for, and how to set up the webhook.
- **Connect** opens Fleet-Ops' telematics sheet with LocoNav already chosen. While there are no connections, the page shows a single Connect button.

---
## Fixed

- The connections table fits its card: a long name or URL ends in an ellipsis, a webhook URL keeps its connection ID in view, and the status and row actions are never clipped.
- At phone width the table leaves out the URL and device count.

---
## Upgrading

- **Requires Fleetbase v0.10.0 or later** (console 0.10, `fleetbase/core-api` ^2.1, `@fleetbase/ember-core` and `@fleetbase/ember-ui` ^0.5.0) **with Fleet-Ops 0.8.0**.
- No migrations and no configuration changes; existing connections and webhook URLs keep working. Update from the Extensions page, or with `flb update`.

---
## Need help?
- [GitHub Discussions](https://github.com/fleetbase/fleetbase/discussions)
- [Discord](https://discord.gg/HnTqQ6zAVn)
---
