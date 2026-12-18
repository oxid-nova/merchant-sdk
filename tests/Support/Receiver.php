<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use OxidNova\MerchantSdk\Event\Event;
use OxidNova\MerchantSdk\Event\EventEndpoint;
use OxidNova\MerchantSdk\Event\EventHandler;
use OxidNova\MerchantSdk\Event\PdoProcessedEvents;
use OxidNova\MerchantSdk\Event\SigningKeys;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * A merchant application for the tests of the event endpoint: one module "acme/erp-connector" with one
 * handler for "plugin.state_changed@1", a signing key and a store in a database in memory.
 */
final class Receiver implements EventHandler, SigningKeys
{
    public const string MODULE = 'acme/erp-connector';

    /** @var list<Event> the events that the handler got */
    public array $handled = [];

    public bool $handlerFails = false;

    /** The signing key of the module, made for each test. Null: the application does not have it. */
    public ?string $key;

    public readonly PDO $database;

    private EventEndpoint $endpoint;

    public function __construct()
    {
        $this->key = bin2hex(random_bytes(32));
        $this->database = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $store = new PdoProcessedEvents($this->database);
        $store->install();
        $handlers = [self::MODULE => ['plugin.state_changed@1' => $this]];
        $this->endpoint = new EventEndpoint($handlers, $this, $store, new Psr17Factory(), new NullLogger());
    }

    public function handle(Event $event): void
    {
        if ($this->handlerFails) {
            throw new RuntimeException('The handler failed.');
        }
        $this->handled[] = $event;
    }

    public function keyOf(string $module): ?string
    {
        return $this->key;
    }

    /**
     * The platform sends an event, signed with the given key.
     */
    public function deliver(string $body, string $module = self::MODULE): ResponseInterface
    {
        return $this->send('POST', EventEndpoint::pathOf($module), $body, $this->signature($body));
    }

    public function signature(string $body): string
    {
        return 'sha256=' . hash_hmac('sha256', $body, (string) $this->key);
    }

    public function send(string $method, string $path, string $body, ?string $signature): ResponseInterface
    {
        $headers = $signature === null ? [] : ['X-Platform-Signature' => $signature];

        $request = new ServerRequest($method, 'https://merchant.internal:8443' . $path, $headers, $body);

        return $this->endpoint->handle($request);
    }
}
