<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Api;

use OxidNova\MerchantSdk\Problem\UnexpectedAnswer;

/**
 * Reads the fields of an answer of the platform. A required field that is missing, or a field of another
 * type than the contract says, is an UnexpectedAnswer. A field that the SDK does not know is ignored: the
 * platform can add one in a minor version.
 */
final readonly class Answer
{
    /**
     * @param array<array-key, mixed> $fields
     */
    public function __construct(private array $fields, private string $what)
    {
    }

    public function text(string $field): string
    {
        return $this->optionalText($field) ?? throw UnexpectedAnswer::without($this->what, $field);
    }

    public function optionalText(string $field): ?string
    {
        $value = $this->fields[$field] ?? null;
        if ($value !== null && !is_string($value)) {
            throw UnexpectedAnswer::without($this->what, $field);
        }

        return $value;
    }

    public function flag(string $field): bool
    {
        $value = $this->fields[$field] ?? null;

        return is_bool($value) ? $value : throw UnexpectedAnswer::without($this->what, $field);
    }

    public function optionalFlag(string $field): ?bool
    {
        return ($this->fields[$field] ?? null) === null ? null : $this->flag($field);
    }

    /**
     * @return array<string, string> a localized text: language (BCP 47) => text; empty without the field
     */
    public function optionalTextMap(string $field): array
    {
        $texts = [];
        foreach ($this->optionalList($field) as $language => $text) {
            if (is_string($text)) {
                $texts[(string) $language] = $text;
            }
        }

        return $texts;
    }

    public function optionalNumber(string $field): ?int
    {
        $value = $this->fields[$field] ?? null;
        if ($value !== null && !is_int($value)) {
            throw UnexpectedAnswer::without($this->what, $field);
        }

        return $value;
    }

    /**
     * @return array<array-key, mixed> empty when the answer does not have the field
     */
    public function optionalList(string $field): array
    {
        $value = $this->fields[$field] ?? [];

        return is_array($value) ? $value : throw UnexpectedAnswer::without($this->what, $field);
    }

    /**
     * @return list<string>
     */
    public function optionalTexts(string $field): array
    {
        return array_values(array_filter($this->optionalList($field), is_string(...)));
    }
}
