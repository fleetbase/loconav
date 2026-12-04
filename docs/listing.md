LocoNav adds [LocoNav](https://loconav.com) to the telematics providers in Fleetbase Fleet-Ops. An organization connects its LocoNav account from Fleet-Ops and gets its LocoNav devices, positions and alerts there.

## What it does

- **Connections.** Each organization connects its own account with its LocoNav admin authentication token and user ID. Fleet-Ops stores the credentials encrypted. A connection can use its own LocoNav API address.
- **Connection test.** Testing a connection asks LocoNav for one device and reports whether the credentials were accepted.
- **Device discovery.** Devices are read from LocoNav a page at a time, with their active state, online flag, last position, speed, heading and last report time.
- **Webhooks.** LocoNav deliveries, single events or batches, update the reporting device and are stored as device events with the alert type, position, speed, heading and time.
- **A settings screen.** A LocoNav screen in Fleet-Ops settings lists the credentials you need, opens a new connection and shows the webhook URL with a copy button.

## What you need

A LocoNav account with an admin authentication token and user ID. For alerts and live positions, LocoNav must be able to reach your Fleetbase API to deliver webhooks.
