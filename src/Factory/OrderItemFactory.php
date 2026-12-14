<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\OrderItem;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<OrderItem>
 */
final class OrderItemFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return OrderItem::class;
    }

    #[\Override]
    protected function defaults(): array
    {
        return [
            'customerOrder' => OrderFactory::new(),
            'product' => ProductFactory::new(),
            'unitPriceCents' => self::faker()->numberBetween(300, 4000),
            'quantity' => self::faker()->numberBetween(1, 5),
        ];
    }
}
