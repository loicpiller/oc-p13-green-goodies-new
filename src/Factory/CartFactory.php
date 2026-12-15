<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Cart;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Cart>
 */
final class CartFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return Cart::class;
    }

    #[\Override]
    protected function defaults(): array
    {
        return [
            'user' => UserFactory::new(),
        ];
    }
}
