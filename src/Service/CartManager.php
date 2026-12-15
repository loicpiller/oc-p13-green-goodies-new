<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class CartManager
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function getQuantity(User $user, Product $product): int
    {
        return $this->findItem($user, $product)?->getQuantity() ?? 0;
    }

    public function setQuantity(User $user, Product $product, int $quantity): void
    {
        $item = $this->findItem($user, $product);

        if (0 === $quantity) {
            if (null !== $item) {
                $item->getCart()?->removeItem($item);
            }
        } else {
            if (null === $item) {
                $item = (new CartItem())->setProduct($product);
                $this->getOrCreateCart($user)->addItem($item);
            }
            $item->setQuantity($quantity);
        }

        $this->entityManager->flush();
    }

    public function clear(User $user): void
    {
        $user->getCart()?->getItems()->clear();
        $this->entityManager->flush();
    }

    private function findItem(User $user, Product $product): ?CartItem
    {
        foreach ($user->getCart()?->getItems() ?? [] as $item) {
            if ($item->getProduct() === $product) {
                return $item;
            }
        }

        return null;
    }

    private function getOrCreateCart(User $user): Cart
    {
        $cart = $user->getCart();
        if (null === $cart) {
            $cart = new Cart();
            $user->setCart($cart);
            $this->entityManager->persist($cart);
        }

        return $cart;
    }
}
