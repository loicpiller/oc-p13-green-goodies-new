<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Product;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Product>
 */
final class ProductFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return Product::class;
    }

    #[\Override]
    protected function defaults(): array
    {
        return [
            'name' => self::faker()->words(3, true),
            'shortDescription' => self::faker()->sentence(4),
            'fullDescription' => self::faker()->paragraphs(2, true),
            'priceCents' => self::faker()->numberBetween(300, 4000),
            'picture' => self::faker()->randomElement(['hygiene-kit', 'shot-tropical', 'wooden-bottle']),
        ];
    }
}
