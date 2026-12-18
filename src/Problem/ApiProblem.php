<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Problem;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * The platform answered a call with a status of 400 or more. The fields are the problem details of the
 * answer (RFC 9457, schema "common/error.json"). The sub-classes are the statuses that a caller handles
 * most: NotFound (404), Conflict (409) and Invalid (422).
 *
 * @api The caller is the merchant application.
 */
class ApiProblem extends RuntimeException
{
    /**
     * @param list<array<array-key, mixed>> $errors the field errors of the answer
     */
    final public function __construct(
        string $operationId,
        public readonly int $status,
        public readonly string $title,
        public readonly ?string $detail,
        protected readonly array $errors,
    ) {
        parent::__construct(rtrim(sprintf('%s: status %d. %s %s', $operationId, $status, $title, $detail ?? '')));
    }

    public static function fromResponse(string $operationId, ResponseInterface $response): self
    {
        $status = $response->getStatusCode();
        $fields = json_decode((string) $response->getBody(), true);
        $fields = is_array($fields) ? $fields : [];
        $title = is_string($fields['title'] ?? null) ? $fields['title'] : '';
        $detail = is_string($fields['detail'] ?? null) ? $fields['detail'] : null;
        $errors = is_array($fields['errors'] ?? null) ? $fields['errors'] : [];
        $errors = array_values(array_filter($errors, is_array(...)));

        return match ($status) {
            404 => new NotFound($operationId, $status, $title, $detail, $errors),
            409 => new Conflict($operationId, $status, $title, $detail, $errors),
            422 => new Invalid($operationId, $status, $title, $detail, $errors),
            default => new self($operationId, $status, $title, $detail, $errors),
        };
    }
}
