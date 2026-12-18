# Changelog

All changes of `oxid-nova/merchant-sdk` that ship. Versions follow semantic versioning.

## 0.1.0 — 2026-12-18

First release. For version `v1` of the public API (`oxid-nova/platform-contracts` 1.4.0, kernel 0.5.0).

- Typed client `PlatformClient` for the operations that the platform implements: `getHealth`, `listPlugins`,
  `registerPlugin`, `getPlugin`, `enablePlugin`, `disablePlugin`, `uninstallPlugin`.
- Transport over PSR-18 with mutual TLS; `symfony/http-client` is the default. Access token with one token
  request for each token lifetime, a new token before the end and after a status 401. One more attempt for a
  `GET` call. Problem details as typed exceptions.
- `vendor/bin/merchant-sdk platform:register`: registers each installed package with `extra.platform` as a
  plugin; a second run changes nothing; a registration that differs is reported and not changed.
- Event receiver `Event\EventEndpoint` (PSR-15): signature check, event envelope, handler by type and
  version, each event ID one time (`PdoProcessedEvents`, table `sdk_processed_events`).
