<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\CartItem;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<CartItem>
 */
final class CartItemFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return CartItem::class;
    }

    #[\Override]
    protected function defaults(): array
    {
        return [
            'cart' => CartFactory::new(),
            'product' => ProductFactory::new(),
            'quantity' => self::faker()->numberBetween(1, 5),
        ];
    }
}
