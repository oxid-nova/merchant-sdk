# oxid-nova/merchant-sdk

Tier-3 SDK of the commerce platform: typed client for the public API, registration of merchant modules, event receiver.

The SDK is the only platform package that a merchant application requires (architecture document, section
9.3). It is made from the public contract (`oxid-nova/platform-contracts`), not from kernel code.

`0.x` supports version `v1` of the public API. The SDK gets the major version 1 together with the first
stable release of API `v1`.

## What it has

| Part | Class | Content |
| ---- | ----- | ------- |
| Typed client | `PlatformClient` | The operations that the platform implements: health, plugin registry, plugin lifecycle |
| Transport | `Http\Transport`, `Auth\AccessTokens` | PSR-18, mutual TLS, access token (one request for each token lifetime), typed errors |
| Registration | `Module\Registrar`, `vendor/bin/merchant-sdk platform:register` | Each installed package with `extra.platform` becomes a plugin |
| Event receiver | `Event\EventEndpoint` (PSR-15) | Signature check, event envelope, handler by type and version, each event ID one time |

Not in this version: the hook handler router, the contract test tools, and clients for the operations that
the platform answers with status 501.

## Client

```php
$client = PlatformClient::connect(Configuration::fromEnvironment(getenv()));

$client->health()->isHealthy();
$plugin = $client->plugins()->get($pluginId);     // Api\Plugin: id, name, version, state, queuedEvents
$client->plugins()->enable($pluginId);            // needs the scope "plugins:write" (operator)

$product = $client->catalog()->product('SHOE-42');   // Api\Product; needs the scope "catalog:read"
$query = new ProductQuery(limit: 100, category: 'shoes');
do {
    $page = $client->catalog()->products($query);    // Api\ProductPage: products, nextCursor
    $query = $page->nextCursor === null ? null : $query->after($page->nextCursor);
} while ($query !== null);

$customer = $client->customers()->get($id);          // Api\Customer; needs the scope "customers:read"
```

- `connect()` uses `symfony/http-client` with the client certificate. An application with its own PSR-18
  client builds `Auth\AccessTokens` and `Http\Transport` itself.
- The client asks for a token at the first call, keeps it, and asks for a new one 30 seconds before its end.
  After a status 401 it asks for a new token and sends the call one more time.
- One attempt of a call has 2 seconds (provisional). The platform waits 5 seconds for the answer to an
  event, so a call in an event handler ends before.
- A `GET` call is sent one more time when the platform does not answer or answers 502, 503 or 504. A call
  that changes state is never sent again for that reason.
- A status of 400 or more is a `Problem\ApiProblem` with `status`, `title` and `detail` of the problem
  details (RFC 9457): `NotFound` (404), `Conflict` (409), `Invalid` (422, with `fields()`). No answer is a
  `Problem\PlatformUnreachable`.

## Configuration

Each variable is required. The file `.env.dist` names them.

| Variable | Content |
| -------- | ------- |
| `PLATFORM_API_URL` | Address of the public API, `https` only |
| `PLATFORM_CLIENT_ID` | Client ID from `vendor/bin/kernel client:create` in the platform runtime |
| `PLATFORM_CLIENT_CERTIFICATE`, `PLATFORM_CLIENT_KEY` | Client certificate and private key (files) |
| `PLATFORM_CA_CERTIFICATE` | CA certificate that signed the certificate of the platform (file) |
| `MERCHANT_BASE_URL` | Private address of the merchant application, `https` only; read by `platform:register` |

Never put a certificate, a key or a signing key into the code or into the image. Mount them as secrets.

## Merchant module and registration

A merchant module is a Composer package that declares what it uses in its `composer.json`:

```json
{ "extra": { "platform": { "api": "v1", "events": ["plugin.state_changed@1"] } } }
```

```sh
vendor/bin/merchant-sdk platform:register     # reads vendor/composer/installed.json
```

- The command registers each module that the platform does not have (state `installed`). The operator
  enables it.
- The command can run at each deployment. A module with the same version is `unchanged`.
- The public API cannot change a registered plugin. A module whose version, address (`MERCHANT_BASE_URL`)
  or path for the events differs is reported as `differs`, nothing is changed, and the exit code is 1.
- The client of the command needs the scope `plugins:write`.

## Event receiver

```php
$endpoint = new EventEndpoint(
    ['acme/erp-connector' => ['order.created@1' => new OrderCreatedHandler()]],
    new SigningKeyFiles('/run/merchant/signing-keys'),
    new PdoProcessedEvents($pdo),
    $responseFactory,
    $logger,
);
$response = $endpoint->handle($serverRequest);    // PSR-15
```

- The path of a module is `/platform/events/<module name>`. `platform:register` gives it to the platform.
- The signing key of the module `acme/erp-connector` is the text of the file `acme.erp-connector.key`. The
  operator reads the key in the platform runtime: `vendor/bin/kernel plugin:signing-key <name>`.
- Answers: 204 accepted (also for an event that the module processed before, and for an event type without
  a handler), 401 signature not valid, 400 no event, 404 no such module, 503 no signing key, 500 the handler
  failed. The platform sends the event again after each status that is not 2xx.
- `PdoProcessedEvents` keeps the processed event IDs in the table `sdk_processed_events` of the database of
  the merchant application (`install()` makes it). The mark and the work of the handler are one transaction.
- Replay protection is the event ID. The contract has no time stamp, so the receiver does not check one.

## Development

Docker is the only tool that the host needs.

```sh
./bin/pre-commit-check.sh --full          # all gates; must end with "Status: COMMITABLE" before every commit
./bin/pre-commit-check.sh --gate=unit     # one gate: phpcs, phpstan, phpmd, suppressions, dead-code,
                                          # boundaries, gitleaks, unit, integration
```

The engineering rules are in `docs/_engeneering_requirements.md` of the repository `oxid-nova/docs`.
