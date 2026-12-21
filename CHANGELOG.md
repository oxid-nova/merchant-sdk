# Changelog

All changes of `oxid-nova/merchant-sdk` that ship. Versions follow semantic versioning.

## 0.3.0 — unreleased

For kernel 0.8.0 with the domain modules 0.2.0.

- `PlatformClient::customers()->get($id)` for the operation `getCustomer` (scope `customers:read`): `Api\Customer`
  with `Api\CustomerProfile` and `Api\Address`. The ID is the `customer.id` of the event `customer.created`.

## 0.2.0 — 2026-12-21

For kernel 0.7.0 with the catalog module 0.1.0.

- `PlatformClient::catalog()`: `product($sku)`, `products(ProductQuery)` and `categories($cursor, $limit)` for
  the operations `getProduct`, `listProducts` and `listCategories` (scope `catalog:read`). The pages have
  `nextCursor`; `ProductQuery::after($cursor)` makes the query of the next page.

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
