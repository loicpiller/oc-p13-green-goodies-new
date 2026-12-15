<?php

declare(strict_types=1);

namespace App\Placeholder;

/**
 * Temporary sample data for the views.
 *
 * This class will be deleted when the Product, Cart and Order entities exist.
 *
 * @phpstan-type Order array{number: string, validatedAt: \DateTimeImmutable, totalCents: int}
 */
final class SampleData
{
    /**
     * @return list<Order>
     */
    public static function orders(): array
    {
        return [
            ['number' => '7KQ2M9XA', 'validatedAt' => new \DateTimeImmutable('2026-12-03'), 'totalCents' => 18550],
            ['number' => 'H3TZ8C1V', 'validatedAt' => new \DateTimeImmutable('2026-11-18'), 'totalCents' => 4230],
            ['number' => '0P5RDW6N', 'validatedAt' => new \DateTimeImmutable('2026-10-27'), 'totalCents' => 2499],
            ['number' => 'B9GJ4E2S', 'validatedAt' => new \DateTimeImmutable('2026-09-09'), 'totalCents' => 6720],
            ['number' => 'MX1F7KQ0', 'validatedAt' => new \DateTimeImmutable('2026-08-14'), 'totalCents' => 1690],
        ];
    }
}
