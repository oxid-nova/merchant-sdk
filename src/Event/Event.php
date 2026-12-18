<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

use DateTimeImmutable;
use stdClass;

/**
 * An event of the platform (schema "common/event-envelope.json").
 *
 * @api The caller is the merchant application.
 */
final readonly class Event
{
    private const array TIME_FORMATS = ['Y-m-d\TH:i:s.uP', 'Y-m-d\TH:i:sP'];

    /**
     * @param string $id the same for each delivery of the event
     * @param string|null $source the platform instance
     * @param array<array-key, mixed> $payload the data of the event; its schema is "events/<type>.v<version>.json"
     */
    private function __construct(
        public string $id,
        public string $type,
        public int $version,
        public DateTimeImmutable $occurredAt,
        public ?string $source,
        public array $payload,
    ) {
    }

    /**
     * A field that the SDK does not know is ignored: the platform can add one in a minor version.
     */
    public static function fromJson(string $json): self
    {
        $envelope = json_decode($json, false);
        if (!$envelope instanceof stdClass) {
            throw InvalidEvent::notAnObject();
        }
        $payload = $envelope->payload ?? null;
        $version = $envelope->version ?? null;
        if (!$payload instanceof stdClass || !is_int($version) || $version < 1) {
            throw InvalidEvent::field('payload or version');
        }

        return new self(
            self::text($envelope, 'id'),
            self::text($envelope, 'type'),
            $version,
            self::time($envelope->occurred_at ?? null),
            isset($envelope->source) ? self::text($envelope, 'source') : null,
            (array) json_decode((string) json_encode($payload), true),
        );
    }

    private static function text(stdClass $envelope, string $field): string
    {
        $value = $envelope->{$field} ?? null;

        return is_string($value) && $value !== '' ? $value : throw InvalidEvent::field($field);
    }

    /**
     * @return string the key of the handler, for example "order.created@1"
     */
    public function name(): string
    {
        return $this->type . '@' . $this->version;
    }

    private static function time(mixed $value): DateTimeImmutable
    {
        foreach (self::TIME_FORMATS as $format) {
            $time = is_string($value) ? DateTimeImmutable::createFromFormat($format, $value) : false;
            if ($time !== false) {
                return $time;
            }
        }

        throw InvalidEvent::field('occurred_at');
    }
}
