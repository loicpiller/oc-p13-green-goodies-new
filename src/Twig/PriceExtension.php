<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFilter;

/**
 * Formats a price in cents as euros, for example 2499 as "24,99 €" in French.
 */
final class PriceExtension
{
    private readonly \NumberFormatter $formatter;

    public function __construct(
        #[Autowire('%kernel.default_locale%')]
        string $locale,
    ) {
        $this->formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
    }

    #[AsTwigFilter('price')]
    public function formatPrice(int $cents): string
    {
        $formatted = $this->formatter->formatCurrency($cents / 100, 'EUR');
        if (false === $formatted) {
            throw new \RuntimeException(\sprintf('Cannot format the price "%d": %s', $cents, $this->formatter->getErrorMessage()));
        }

        return $formatted;
    }
}
