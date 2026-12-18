<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

use Closure;
use PDO;
use PDOException;
use Throwable;

/**
 * The processed events as a table in the database of the merchant application (PostgreSQL, MySQL or
 * SQLite). The mark and the work of the handler are one transaction: a handler that writes to the same
 * connection and fails leaves nothing. The connection must report errors as exceptions (the default of PDO)
 * and must have no open transaction.
 *
 * @api The caller is the merchant application.
 */
final readonly class PdoProcessedEvents implements ProcessedEvents
{
    private const string TABLE = 'sdk_processed_events';

    /** The class of SQLSTATE for "integrity constraint violation". */
    private const string CONSTRAINT_VIOLATION = '23';

    public function __construct(private PDO $database)
    {
    }

    /**
     * Makes the table when the database does not have it. Call it when the application is deployed.
     */
    public function install(): void
    {
        $this->database->exec(
            'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' ('
            . 'module VARCHAR(190) NOT NULL, event_id VARCHAR(190) NOT NULL, '
            . 'processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (module, event_id))',
        );
    }

    public function once(string $module, string $eventId, Closure $work): bool
    {
        $this->database->beginTransaction();
        try {
            $this->database
                ->prepare('INSERT INTO ' . self::TABLE . ' (module, event_id) VALUES (?, ?)')
                ->execute([$module, $eventId]);
            $work();
            $this->database->commit();
        } catch (Throwable $failure) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            if ($failure instanceof PDOException && $this->isKnown($module, $eventId, $failure)) {
                return false;
            }

            throw $failure;
        }

        return true;
    }

    /**
     * A second delivery of the event fails at the INSERT with a constraint violation. A constraint
     * violation in the work of the handler is a failure of the handler: the event has no row then.
     */
    private function isKnown(string $module, string $eventId, PDOException $failure): bool
    {
        if (!str_starts_with((string) $failure->getCode(), self::CONSTRAINT_VIOLATION)) {
            return false;
        }
        $known = $this->database->prepare('SELECT 1 FROM ' . self::TABLE . ' WHERE module = ? AND event_id = ?');
        $known->execute([$module, $eventId]);

        return $known->fetchColumn() !== false;
    }
}
