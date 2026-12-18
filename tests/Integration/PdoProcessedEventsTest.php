<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Integration;

use OxidNova\MerchantSdk\Event\PdoProcessedEvents;
use OxidNova\MerchantSdk\Tests\Support\Database;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The store of the processed events on a real database. Each engine reports a second row with the same
 * key in its own way, and PostgreSQL stops a transaction after the first error.
 */
final class PdoProcessedEventsTest extends TestCase
{
    private PDO $database;

    private PdoProcessedEvents $store;

    private string $module;

    protected function setUp(): void
    {
        $this->database = Database::connect();
        $this->store = new PdoProcessedEvents($this->database);
        $this->store->install();
        $this->module = 'acme/test-' . bin2hex(random_bytes(6));
        $this->database->exec('CREATE TABLE IF NOT EXISTS sdk_test_notes (text VARCHAR(190) NOT NULL PRIMARY KEY)');
    }

    protected function tearDown(): void
    {
        $this->database
            ->prepare('DELETE FROM sdk_processed_events WHERE module LIKE ?')
            ->execute([$this->module . '%']);
        $this->database->exec('DROP TABLE IF EXISTS sdk_test_notes');
    }

    public function testInstallCanRunAtEachDeployment(): void
    {
        $this->store->install();

        self::assertTrue($this->store->once($this->module, 'event-1', static function (): void {
        }));
    }

    public function testWorkRunsOneTimeForEachEventOfAModule(): void
    {
        $calls = 0;
        $work = static function () use (&$calls): void {
            $calls++;
        };

        $results = [
            $this->store->once($this->module, 'event-1', $work),
            $this->store->once($this->module, 'event-1', $work),
            $this->store->once($this->module, 'event-2', $work),
            $this->store->once($this->module . '-other', 'event-1', $work),
        ];

        self::assertSame([true, false, true, true], $results);
        self::assertSame(3, $calls);
    }

    public function testFailedWorkLeavesNothingAndRunsAgainAtTheNextDelivery(): void
    {
        $database = $this->database;
        $failing = static function () use ($database): void {
            $database->exec("INSERT INTO sdk_test_notes VALUES ('written')");
            throw new RuntimeException('The handler failed.');
        };

        try {
            $this->store->once($this->module, 'event-1', $failing);
            self::fail('The failure of the handler must reach the caller.');
        } catch (RuntimeException $failure) {
            self::assertSame('The handler failed.', $failure->getMessage());
        }

        self::assertSame(0, $this->notes());
        self::assertTrue($this->store->once($this->module, 'event-1', static function (): void {
        }));
    }

    /**
     * A handler that breaks a constraint of its own table failed. That is not "processed before".
     */
    public function testConstraintViolationInTheWorkIsAFailureOfTheWork(): void
    {
        $database = $this->database;
        $database->exec("INSERT INTO sdk_test_notes VALUES ('one')");
        $duplicate = static function () use ($database): void {
            $database->exec("INSERT INTO sdk_test_notes VALUES ('one')");
        };

        try {
            $this->store->once($this->module, 'event-1', $duplicate);
            self::fail('The failure of the handler must reach the caller.');
        } catch (PDOException) {
            self::assertSame(1, $this->notes());
        }
        self::assertTrue($this->store->once($this->module, 'event-1', static function (): void {
        }), 'The event is not marked as processed.');
    }

    /**
     * Two deliveries of one event at the same time (a second platform node after a lease ended): the second
     * one waits for the first one and does not run the work.
     */
    public function testSecondConnectionDoesNotProcessAnEventThatTheFirstOneCommitted(): void
    {
        $other = new PdoProcessedEvents(Database::connect());

        self::assertTrue($this->store->once($this->module, 'event-1', static function (): void {
        }));
        self::assertFalse($other->once($this->module, 'event-1', static function (): void {
            self::fail('The work must not run.');
        }));
    }

    private function notes(): int
    {
        $notes = $this->database->prepare('SELECT COUNT(*) FROM sdk_test_notes');
        $notes->execute();

        return (int) $notes->fetchColumn();
    }
}
