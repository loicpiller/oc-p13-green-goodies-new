<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Product;
use App\Factory\CartFactory;
use App\Factory\CartItemFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;

final class CartTest extends WebTestCase
{
    use Factories;

    private const QUANTITY_IN_CART = 2;
    private const NEW_QUANTITY = 5;

    private const LINES = [
        ['name' => 'Savon Bio', 'priceCents' => 1890, 'quantity' => 2, 'picture' => 'hygiene-kit'],
        ['name' => 'Gourde en bois', 'priceCents' => 450, 'quantity' => 3, 'picture' => 'wooden-bottle'],
    ];

    public function testProductPageAsksAnAnonymousUserToLogIn(): void
    {
        $client = static::createClient();
        $product = ProductFactory::createOne();

        $crawler = $client->request('GET', '/produits/'.$product->getId());

        self::assertSelectorNotExists('form.product__form');
        self::assertSame('/connexion', $crawler->selectLink('Se connecter pour commander')->attr('href'));
    }

    public function testProductPageOffersToAddAProductThatIsNotInTheCart(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());
        $product = ProductFactory::createOne();

        $client->request('GET', '/produits/'.$product->getId());

        self::assertInputValueSame('cart_quantity[quantity]', '1');
        self::assertSelectorTextSame('.product__form .button', 'Ajouter au panier');
    }

    public function testAddingAProductSavesTheQuantity(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);
        $product = ProductFactory::createOne();

        $client->request('GET', '/produits/'.$product->getId());
        $client->submitForm('Ajouter au panier', ['cart_quantity[quantity]' => (string) self::NEW_QUANTITY]);

        self::assertResponseRedirects('/produits/'.$product->getId());
        self::assertSame($user->getId(), CartFactory::repository()->findOneBy([])?->getUser()?->getId());
        self::assertSame(self::NEW_QUANTITY, $this->quantityInCart($product));

        $client->followRedirect();
        self::assertSelectorTextSame('.flashes__item', 'Votre panier a été mis à jour.');
        self::assertInputValueSame('cart_quantity[quantity]', (string) self::NEW_QUANTITY);
        self::assertSelectorTextSame('.product__form .button', 'Mettre à jour');
    }

    public function testNewQuantityReplacesTheOldOne(): void
    {
        $client = static::createClient();
        $product = $this->loginWithProductInCart($client);

        $client->request('GET', '/produits/'.$product->getId());
        $client->submitForm('Mettre à jour', ['cart_quantity[quantity]' => (string) self::NEW_QUANTITY]);

        self::assertResponseRedirects();
        self::assertSame(self::NEW_QUANTITY, $this->quantityInCart($product));
    }

    public function testQuantityZeroRemovesTheProduct(): void
    {
        $client = static::createClient();
        $product = $this->loginWithProductInCart($client);

        $client->request('GET', '/produits/'.$product->getId());
        $client->submitForm('Mettre à jour', ['cart_quantity[quantity]' => '0']);

        self::assertResponseRedirects();
        self::assertNull($this->quantityInCart($product));
        $client->followRedirect();
        self::assertSelectorTextSame('.product__form .button', 'Ajouter au panier');
    }

    #[DataProvider('invalidQuantities')]
    public function testInvalidQuantityShowsAnErrorAndKeepsTheCart(string $quantity): void
    {
        $client = static::createClient();
        $product = $this->loginWithProductInCart($client);

        $client->request('GET', '/produits/'.$product->getId());
        $client->submitForm('Mettre à jour', ['cart_quantity[quantity]' => $quantity]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('#cart_quantity_quantity-error', 'Cette valeur doit être comprise entre 0 et 999.');
        self::assertSame(self::QUANTITY_IN_CART, $this->quantityInCart($product));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidQuantities(): iterable
    {
        yield 'negative' => ['-1'];
        yield 'above the maximum' => ['1000'];
    }

    public function testSavingWithoutAValidTokenShowsAnErrorAndKeepsTheCart(): void
    {
        $client = static::createClient();
        $product = $this->loginWithProductInCart($client);

        $client->request('POST', '/produits/'.$product->getId(), [
            'cart_quantity' => ['quantity' => (string) self::NEW_QUANTITY, '_token' => 'invalid'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('.flashes__item--error', 'Le jeton CSRF est invalide. Veuillez renvoyer le formulaire.');
        self::assertSame(self::QUANTITY_IN_CART, $this->quantityInCart($product));
    }

    public function testCartPageListsTheLinesFromTheDatabase(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $cart = CartFactory::createOne(['user' => $user]);
        foreach (self::LINES as $line) {
            CartItemFactory::createOne([
                'cart' => $cart,
                'product' => ProductFactory::createOne([
                    'name' => $line['name'],
                    'priceCents' => $line['priceCents'],
                    'picture' => $line['picture'],
                ]),
                'quantity' => $line['quantity'],
            ]);
        }
        $client->loginUser($user);

        $crawler = $client->request('GET', '/panier');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(\count(self::LINES), '.cart-line');
        $totalCents = 0;
        foreach (self::LINES as $line) {
            $lineTotalCents = $line['priceCents'] * $line['quantity'];
            $totalCents += $lineTotalCents;
            $element = $crawler->filter('.cart-line')->reduce(
                static fn (Crawler $element): bool => $line['name'] === $element->filter('.cart-line__name')->text(),
            );
            self::assertMatchesRegularExpression(
                '#images/products/'.preg_quote($line['picture'], '#').'-[A-Za-z0-9]+\.webp$#',
                (string) $element->filter('.cart-line__image')->attr('src'),
            );
            self::assertSame('Quantité : '.$line['quantity'], $element->filter('.cart-line__detail')->first()->text());
            self::assertStringContainsString(
                'Prix unitaire : '.$this->expectedPrice($line['priceCents']),
                $element->filter('.cart-line__detail')->last()->text(),
            );
            self::assertStringContainsString($this->expectedPrice($lineTotalCents), $element->filter('.cart-line__total')->text());
        }
        self::assertSelectorTextContains('.cart__total-amount', $this->expectedPrice($totalCents));
    }

    public function testCartPageShowsOnlyTheLinesOfTheUser(): void
    {
        $client = static::createClient();
        $product = $this->loginWithProductInCart($client);
        CartItemFactory::createOne(['product' => ProductFactory::createOne(['name' => 'Panier d’un autre'])]);

        $client->request('GET', '/panier');

        self::assertSelectorCount(1, '.cart-line');
        self::assertSelectorTextSame('.cart-line__name', (string) $product->getName());
    }

    public function testEmptyCartShowsAMessage(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/panier');

        self::assertSelectorTextSame('.panel__text', 'Votre panier est vide.');
        self::assertSelectorNotExists('.cart__validate');
    }

    public function testClearingTheCartRemovesAllTheLines(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        CartItemFactory::createMany(\count(self::LINES), ['cart' => CartFactory::createOne(['user' => $user])]);
        $client->loginUser($user);

        $client->request('GET', '/panier');
        $client->submitForm('x Vider le panier');

        self::assertResponseRedirects('/panier');
        self::assertSame(0, CartItemFactory::repository()->count());
        $client->followRedirect();
        self::assertSelectorTextSame('.flashes__item', 'Votre panier a été vidé.');
        self::assertSelectorTextSame('.panel__text', 'Votre panier est vide.');
    }

    public function testClearingWithoutAValidTokenKeepsTheCart(): void
    {
        $client = static::createClient();
        $product = $this->loginWithProductInCart($client);

        $client->request('POST', '/panier/vider');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(self::QUANTITY_IN_CART, $this->quantityInCart($product));
    }

    private function loginWithProductInCart(KernelBrowser $client): Product
    {
        $user = UserFactory::createOne();
        $product = ProductFactory::createOne();
        CartItemFactory::createOne([
            'cart' => CartFactory::new(['user' => $user]),
            'product' => $product,
            'quantity' => self::QUANTITY_IN_CART,
        ]);
        $client->loginUser($user);

        return $product;
    }

    private function quantityInCart(Product $product): ?int
    {
        return CartItemFactory::repository()->findOneBy(['product' => $product])?->getQuantity();
    }

    private function expectedPrice(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
