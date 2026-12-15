<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;

final class OrderPlacer
{
    private const NUMBER_ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderRepository $orderRepository,
    ) {
    }

    public function place(User $user): ?Order
    {
        $cart = $user->getCart();
        if (null === $cart || $cart->getItems()->isEmpty()) {
            return null;
        }

        return $this->entityManager->wrapInTransaction(function () use ($user, $cart): Order {
            $order = (new Order())
                ->setNumber($this->drawUniqueNumber())
                ->setValidatedAt(new \DateTimeImmutable());
            $totalCents = 0;

            foreach ($cart->getItems() as $cartItem) {
                $unitPriceCents = (int) $cartItem->getProduct()?->getPriceCents();
                $quantity = (int) $cartItem->getQuantity();
                $order->addItem(
                    (new OrderItem())
                        ->setProduct($cartItem->getProduct())
                        ->setUnitPriceCents($unitPriceCents)
                        ->setQuantity($quantity),
                );
                $totalCents += $unitPriceCents * $quantity;
            }

            $order->setTotalCents($totalCents);
            $user->addOrder($order);
            $this->entityManager->persist($order);
            $cart->getItems()->clear();

            return $order;
        });
    }

    private function drawUniqueNumber(): string
    {
        do {
            $number = '';
            for ($i = 0; $i < 8; ++$i) {
                $number .= self::NUMBER_ALPHABET[random_int(0, 31)];
            }
        } while ($this->orderRepository->count(['number' => $number]) > 0);

        return $number;
    }
}
