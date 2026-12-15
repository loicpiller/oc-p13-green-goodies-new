<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Factory\CartFactory;
use App\Factory\CartItemFactory;
use App\Factory\OrderFactory;
use App\Factory\OrderItemFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class AccountDeletionTest extends WebTestCase
{
    use Factories;

    private const CART_ITEMS = 2;
    private const ORDERS = 2;
    private const ITEMS_PER_ORDER = 3;

    public function testConfirmingTheDeletionRemovesTheAccountWithItsCartAndOrders(): void
    {
        $client = static::createClient();
        $user = $this->createUserWithCartAndOrders();
        $otherUser = $this->createUserWithCartAndOrders();
        $client->loginUser($user);

        $client->request('GET', '/mon-compte');
        $client->clickLink('Supprimer mon compte');
        self::assertResponseIsSuccessful();
        $sessionCookie = $client->getRequest()->getSession()->getName();
        $sessionId = $client->getCookieJar()->get($sessionCookie)?->getValue();
        $client->submitForm('Supprimer définitivement mon compte');

        self::assertResponseRedirects('/');
        self::assertNotSame($sessionId, $client->getCookieJar()->get($sessionCookie)?->getValue());
        self::assertSame([$otherUser->getId()], array_map(
            static fn (User $remaining): ?int => $remaining->getId(),
            UserFactory::repository()->findAll(),
        ));
        self::assertSame(1, CartFactory::repository()->count());
        self::assertSame(self::CART_ITEMS, CartItemFactory::repository()->count());
        self::assertSame(self::ORDERS, OrderFactory::repository()->count());
        self::assertSame(self::ORDERS * self::ITEMS_PER_ORDER, OrderItemFactory::repository()->count());

        $client->followRedirect();
        self::assertSelectorTextSame('.flashes__item', 'Votre compte a été supprimé.');
        self::assertSelectorTextContains('.navbar', 'Connexion');
    }

    public function testDeletingWithoutAValidTokenKeepsTheAccount(): void
    {
        $client = static::createClient();
        $user = $this->createUserWithCartAndOrders();
        $client->loginUser($user);

        $client->request('POST', '/mon-compte/supprimer', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, UserFactory::repository()->count(['id' => $user->getId()]));
        self::assertSame(self::ORDERS, OrderFactory::repository()->count());
    }

    private function createUserWithCartAndOrders(): User
    {
        $user = UserFactory::createOne();
        CartItemFactory::createMany(self::CART_ITEMS, ['cart' => CartFactory::createOne(['user' => $user])]);
        foreach (OrderFactory::createMany(self::ORDERS, ['user' => $user]) as $order) {
            OrderItemFactory::createMany(self::ITEMS_PER_ORDER, ['customerOrder' => $order]);
        }

        return $user;
    }
}
