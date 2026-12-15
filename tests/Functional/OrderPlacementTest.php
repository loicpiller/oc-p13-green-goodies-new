<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use App\Factory\CartFactory;
use App\Factory\CartItemFactory;
use App\Factory\OrderFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class OrderPlacementTest extends WebTestCase
{
    use Factories;

    private const LINES = [
        ['priceCents' => 1890, 'quantity' => 2],
        ['priceCents' => 450, 'quantity' => 3],
    ];

    public function testValidatingTheCartPlacesAnOrder(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $products = $this->fillCart($user);
        $client->loginUser($user);

        $client->request('GET', '/panier');
        $client->submitForm('Valider la commande');

        self::assertResponseRedirects('/mon-compte');
        $order = OrderFactory::find(['user' => $user]);
        self::assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{8}$/', (string) $order->getNumber());
        self::assertSame($this->expectedTotalCents(), $order->getTotalCents());
        self::assertEqualsCanonicalizing(
            $this->expectedItems($products),
            $this->itemsOf($order),
        );
        self::assertSame(0, CartItemFactory::repository()->count());

        $client->followRedirect();
        self::assertSelectorTextSame('.flashes__item', 'Votre commande a bien été validée.');
    }

    public function testChangingThePricesAfterwardsKeepsTheOrderPrices(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $products = $this->fillCart($user);
        $client->loginUser($user);

        $client->request('GET', '/panier');
        $client->submitForm('Valider la commande');

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        foreach ($products as $product) {
            $entityManager->find(Product::class, $product->getId())?->setPriceCents((int) $product->getPriceCents() + 100);
        }
        $entityManager->flush();
        $entityManager->clear();

        $order = OrderFactory::find(['user' => $user]);
        self::assertSame($this->expectedTotalCents(), $order->getTotalCents());
        self::assertEqualsCanonicalizing(
            $this->expectedItems($products),
            $this->itemsOf($order),
        );
    }

    public function testValidatingAnEmptyCartPlacesNoOrder(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $this->fillCart($user);
        $client->loginUser($user);

        $crawler = $client->request('GET', '/panier');
        $form = $crawler->selectButton('Valider la commande')->form();
        $client->submit($form);
        $client->followRedirect();
        $client->submit($form);

        self::assertResponseRedirects('/panier');
        self::assertSame(1, OrderFactory::repository()->count());
        $client->followRedirect();
        self::assertSelectorNotExists('.flashes__item');
    }

    public function testValidatingWithoutAValidTokenPlacesNoOrder(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $this->fillCart($user);
        $client->loginUser($user);

        $client->request('POST', '/panier/valider');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, OrderFactory::repository()->count());
        self::assertSame(\count(self::LINES), CartItemFactory::repository()->count());
    }

    /**
     * @param User $user
     *
     * @return list<Product>
     */
    private function fillCart(User $user): array
    {
        $cart = CartFactory::createOne(['user' => $user]);
        $products = [];
        foreach (self::LINES as $line) {
            $product = ProductFactory::createOne(['priceCents' => $line['priceCents']]);
            CartItemFactory::createOne(['cart' => $cart, 'product' => $product, 'quantity' => $line['quantity']]);
            $products[] = $product;
        }

        return $products;
    }

    /**
     * @param list<Product> $products
     *
     * @return list<array{int|null, int, int}>
     */
    private function expectedItems(array $products): array
    {
        $items = [];
        foreach (self::LINES as $i => $line) {
            $items[] = [$products[$i]->getId(), $line['priceCents'], $line['quantity']];
        }

        return $items;
    }

    /**
     * @param Order $order
     *
     * @return list<array{int|null, int|null, int|null}>
     */
    private function itemsOf(Order $order): array
    {
        return array_values($order->getItems()->map(
            static fn ($item) => [$item->getProduct()?->getId(), $item->getUnitPriceCents(), $item->getQuantity()],
        )->toArray());
    }

    private function expectedTotalCents(): int
    {
        $totalCents = 0;
        foreach (self::LINES as $line) {
            $totalCents += $line['priceCents'] * $line['quantity'];
        }

        return $totalCents;
    }
}
