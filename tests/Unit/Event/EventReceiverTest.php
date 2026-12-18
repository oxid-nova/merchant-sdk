<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Event;

use OxidNova\MerchantSdk\Event\EventEndpoint;
use OxidNova\MerchantSdk\Event\PdoProcessedEvents;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Receiver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The receiver of the webhook "eventDelivery" of the public contract (PSR-15). The platform signs the body
 * with the signing key of the plugin and can send an event two times. A status from 200 to 299 means
 * "accepted"; each other status makes the platform send the event again.
 * Replay protection is the event ID (owner decision 2026-12-18): the contract has no time stamp.
 */
final class EventReceiverTest extends TestCase
{
    public function testSignedEventReachesTheHandlerOfItsTypeAndVersion(): void
    {
        $receiver = new Receiver();
        self::assertSame('', Contract::schemaErrors('events/plugin.state_changed.v1.json', Fixtures::event()));

        $response = $receiver->deliver(Fixtures::event());

        self::assertSame(204, $response->getStatusCode());
        self::assertCount(1, $receiver->handled);
        $event = $receiver->handled[0];
        self::assertSame(
            [Fixtures::EVENT_ID, 'plugin.state_changed', 1, 'shop-1', 'enabled'],
            [$event->id, $event->type, $event->version, $event->source, $event->payload['state']],
        );
        self::assertSame('2026-12-18T10:00:00.123456+00:00', $event->occurredAt->format('Y-m-d\TH:i:s.uP'));
    }

    #[DataProvider('wrongSignatures')]
    public function testEventWithoutAValidSignatureIsRefused(string $case): void
    {
        $receiver = new Receiver();
        $body = Fixtures::event();
        $signature = match ($case) {
            'no header' => null,
            'another key' => 'sha256=' . hash_hmac('sha256', $body, 'another key'),
            'signature of another body' => $receiver->signature($body . ' '),
            'no prefix' => substr($receiver->signature($body), 7),
            default => 'sha1=' . hash_hmac('sha1', $body, (string) $receiver->key),
        };

        $response = $receiver->send('POST', EventEndpoint::pathOf(Receiver::MODULE), $body, $signature);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame([], $receiver->handled);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wrongSignatures(): iterable
    {
        foreach (['no header', 'another key', 'signature of another body', 'no prefix', 'another algorithm'] as $case) {
            yield $case => [$case];
        }
    }

    public function testSameEventTwoTimesIsHandledOneTimeAndAcceptedTwoTimes(): void
    {
        $receiver = new Receiver();

        $first = $receiver->deliver(Fixtures::event());
        $second = $receiver->deliver(Fixtures::event());

        self::assertSame([204, 204], [$first->getStatusCode(), $second->getStatusCode()]);
        self::assertCount(1, $receiver->handled);
    }

    public function testEventOfATypeWithoutAHandlerIsAcceptedAndIgnored(): void
    {
        $receiver = new Receiver();

        $response = $receiver->deliver(Fixtures::event(['type' => 'order.created']));
        $otherVersion = $receiver->deliver(Fixtures::event(['id' => 'another-id', 'version' => 2]));

        self::assertSame([204, 204], [$response->getStatusCode(), $otherVersion->getStatusCode()]);
        self::assertSame([], $receiver->handled);
    }

    /**
     * The platform sends the event again after a status that is not 2xx. The event must not count as
     * processed then.
     */
    public function testEventWhoseHandlerFailedIsNotAcceptedAndIsHandledAtTheNextDelivery(): void
    {
        $receiver = new Receiver();
        $receiver->handlerFails = true;

        $failed = $receiver->deliver(Fixtures::event());
        $receiver->handlerFails = false;
        $again = $receiver->deliver(Fixtures::event());

        self::assertSame([500, 204], [$failed->getStatusCode(), $again->getStatusCode()]);
        self::assertCount(1, $receiver->handled);
    }

    #[DataProvider('bodiesThatAreNoEvent')]
    public function testSignedBodyThatIsNoEventIsRefused(string $body): void
    {
        $receiver = new Receiver();
        $contractErrors = Contract::schemaErrors('common/event-envelope.json', $body);
        self::assertNotSame('', $contractErrors, 'The contract refuses it too.');

        $response = $receiver->deliver($body);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame([], $receiver->handled);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function bodiesThatAreNoEvent(): iterable
    {
        yield 'no JSON' => ['not JSON'];
        yield 'a list' => ['[]'];
        $withoutId = array_diff_key((array) json_decode(Fixtures::event(), true), ['id' => '']);
        yield 'no ID' => [(string) json_encode($withoutId)];
        yield 'version as text' => [Fixtures::event(['version' => '1'])];
        yield 'time that is no time' => [Fixtures::event(['occurred_at' => 'yesterday'])];
        yield 'payload that is no object' => [Fixtures::event(['payload' => 'text'])];
    }

    /**
     * The platform can add a field to the envelope or to the payload in a minor version.
     */
    public function testEventWithAFieldThatTheSdkDoesNotKnowIsAccepted(): void
    {
        $receiver = new Receiver();

        $response = $receiver->deliver(Fixtures::event(['trace' => 'abc']));

        self::assertSame(204, $response->getStatusCode());
        self::assertCount(1, $receiver->handled);
    }

    public function testRequestForAModuleThatTheApplicationDoesNotHaveIsNotFound(): void
    {
        $receiver = new Receiver();

        $response = $receiver->deliver(Fixtures::event(), 'acme/unknown');

        self::assertSame(404, $response->getStatusCode());
    }

    public function testOtherMethodThanPostIsRefused(): void
    {
        $receiver = new Receiver();

        $response = $receiver->send('GET', EventEndpoint::pathOf(Receiver::MODULE), '', null);

        self::assertSame([405, 'POST'], [$response->getStatusCode(), $response->getHeaderLine('Allow')]);
    }

    /**
     * The operator did not give the signing key to the application yet. No event can be checked: the
     * platform must send it again later.
     */
    public function testModuleWithoutASigningKeyAcceptsNoEvent(): void
    {
        $receiver = new Receiver();
        $receiver->key = null;

        $response = $receiver->deliver(Fixtures::event());

        self::assertSame(503, $response->getStatusCode());
        self::assertSame([], $receiver->handled);
    }

    /**
     * A handler can end the transaction (a lost connection, a statement with an implicit commit). The
     * caller must see the failure of the handler, not a second error of the rollback.
     */
    public function testFailureOfAHandlerThatEndedTheTransactionReachesTheCaller(): void
    {
        $receiver = new Receiver();
        $store = new PdoProcessedEvents($receiver->database);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The handler failed.');

        $store->once(Receiver::MODULE, 'event-1', static function () use ($receiver): void {
            $receiver->database->rollBack();
            throw new RuntimeException('The handler failed.');
        });
    }

    public function testPathOfAModuleIsTheSameForTheRegistrationAndTheEndpoint(): void
    {
        self::assertSame('/platform/events/acme/erp-connector', EventEndpoint::pathOf('acme/erp-connector'));
    }

    /**
     * The handler and the mark "processed" are one database transaction: a handler that writes to the
     * same database and fails leaves nothing.
     */
    public function testWorkOfAFailedHandlerIsRolledBack(): void
    {
        $receiver = new Receiver();
        $receiver->database->exec('CREATE TABLE notes (text VARCHAR(10))');
        $store = new PdoProcessedEvents($receiver->database);

        try {
            $store->once(Receiver::MODULE, 'event-1', static function () use ($receiver): void {
                $receiver->database->exec("INSERT INTO notes VALUES ('written')");
                throw new RuntimeException('The handler failed.');
            });
            self::fail('The failure of the handler must reach the caller.');
        } catch (RuntimeException) {
            $notes = $receiver->database->prepare('SELECT COUNT(*) FROM notes');
            $notes->execute();
            self::assertSame(0, (int) $notes->fetchColumn());
        }
        self::assertTrue($store->once(Receiver::MODULE, 'event-1', static function (): void {
        }));
        self::assertFalse($store->once(Receiver::MODULE, 'event-1', static function (): void {
        }));
        self::assertTrue($store->once('acme/other', 'event-1', static function (): void {
        }), 'Each module processes the event.');
    }
}
