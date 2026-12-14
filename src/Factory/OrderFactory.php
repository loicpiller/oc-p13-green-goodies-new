<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Order;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Order>
 */
final class OrderFactory extends PersistentObjectFactory
{
    private const NUMBER_ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    #[\Override]
    public static function class(): string
    {
        return Order::class;
    }

    #[\Override]
    protected function defaults(): array
    {
        return [
            'number' => self::randomNumber(),
            'totalCents' => 0,
            'user' => UserFactory::new(),
            'validatedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 year', '-1 day')),
        ];
    }

    private static function randomNumber(): string
    {
        $number = '';
        for ($i = 0; $i < 8; ++$i) {
            $number .= self::NUMBER_ALPHABET[random_int(0, 31)];
        }

        return $number;
    }
}
