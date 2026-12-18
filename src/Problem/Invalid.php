<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Problem;

/**
 * The platform refused the data of the call (status 422).
 *
 * @api The caller is the merchant application.
 */
final class Invalid extends ApiProblem
{
    /**
     * @return array<string, string> the message for each field that the platform refused (JSON pointer)
     */
    public function fields(): array
    {
        $fields = [];
        foreach ($this->errors as $error) {
            $field = $error['field'] ?? null;
            $message = $error['message'] ?? null;
            if (is_string($field) && is_string($message)) {
                $fields[$field] = $message;
            }
        }

        return $fields;
    }
}
