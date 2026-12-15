<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Twig\PriceExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PriceExtensionTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function prices(): iterable
    {
        yield 'cents' => [2499, '24,99 €'];
        yield 'whole euros' => [3200, '32,00 €'];
        yield 'zero' => [0, '0,00 €'];
        yield 'thousands' => [123456, '1 234,56 €'];
    }

    #[DataProvider('prices')]
    public function testFormatsCentsAsFrenchEuros(int $cents, string $expected): void
    {
        $formatted = (new PriceExtension('fr'))->formatPrice($cents);

        // The intl formatter uses non-breaking spaces before the symbol and between thousands.
        self::assertSame($expected, str_replace(["\u{202F}", "\u{00A0}"], ' ', $formatted));
    }
}
