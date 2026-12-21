<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

/**
 * Answers of the platform and events, as the contract defines them. The contract tests check them
 * against the contract files.
 */
final class Fixtures
{
    public const string PLUGIN_ID = '135419dd18446ef2369f727e1769db19';

    public const string EVENT_ID = '0195c1a2-7b1e-7c3d-9f00-0a1b2c3d4e5f';

    /**
     * @param array<string, mixed> $change
     *
     * @return array<string, mixed>
     */
    public static function plugin(array $change = []): array
    {
        return $change + [
            'id' => self::PLUGIN_ID,
            'name' => 'acme/erp-connector',
            'version' => '1.3.0',
            'state' => 'installed',
            'base_url' => 'https://merchant.internal:8443',
            'events_endpoint' => '/platform/events/acme/erp-connector',
            'manifest' => ['api' => 'v1', 'events' => ['order.created@1']],
        ];
    }

    /**
     * @param array<string, mixed> $change
     *
     * @return array<string, mixed>
     */
    public static function product(array $change = []): array
    {
        return $change + [
            'sku' => 'SHOE-42',
            'parent_sku' => 'SHOE',
            'active' => true,
            'name' => ['de' => 'Schuh', 'en' => 'Shoe'],
            'description' => ['en' => 'A shoe.'],
            'categories' => ['shoes', 'sale'],
            'attributes' => ['size' => 42, 'colors' => ['black', 'white']],
            'media' => [['url' => 'https://media.example/shoe.jpg', 'position' => 1]],
            'ean' => '4006381333931',
            'weight_g' => 850,
            'tax_class' => 'standard',
            'updated_at' => '2026-12-20T08:30:00+00:00',
        ];
    }

    /**
     * @return array<string, mixed> a customer with each field of the contract
     */
    public static function customer(): array
    {
        $address = [
            'first_name' => 'Ada',
            'last_name' => 'Miller',
            'company' => 'Acme GmbH',
            'street' => 'Main Street 1',
            'street_2' => 'Floor 2',
            'postal_code' => '79098',
            'city' => 'Freiburg',
            'region' => 'BW',
            'country' => 'DE',
            'phone' => '+49 761 1234',
            'vat_id' => 'DE123456789',
        ];
        $work = array_diff_key(['street' => 'Factory Road 5'] + $address, ['first_name' => '', 'region' => '']);

        return [
            'id' => '0123456789abcdef0123456789abcdef',
            'external_id' => 'ERP-7',
            'email' => 'ada@example.com',
            'first_name' => 'Ada',
            'last_name' => 'Miller',
            'company' => 'Acme GmbH',
            'vat_id' => 'DE123456789',
            'customer_group' => 'b2b',
            'price_list' => 'wholesale',
            'active' => true,
            'addresses' => [$address, $work],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function problem(int $status, string $title): array
    {
        return ['type' => 'about:blank', 'title' => $title, 'status' => $status];
    }

    /**
     * @param array<string, mixed> $change
     *
     * @return string the event "plugin.state_changed@1" as JSON
     */
    public static function event(array $change = []): string
    {
        return json_encode($change + [
            'id' => self::EVENT_ID,
            'type' => 'plugin.state_changed',
            'version' => 1,
            'occurred_at' => '2026-12-18T10:00:00.123456+00:00',
            'source' => 'shop-1',
            'payload' => ['plugin_id' => self::PLUGIN_ID, 'previous_state' => 'installed', 'state' => 'enabled'],
        ], JSON_THROW_ON_ERROR);
    }
}
