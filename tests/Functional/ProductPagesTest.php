<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\ProductFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class ProductPagesTest extends WebTestCase
{
    use Factories;

    private const PRODUCT = [
        'name' => 'Produit de test',
        'shortDescription' => 'Description courte',
        'fullDescription' => "Premier paragraphe.\n\nSecond paragraphe.",
        'priceCents' => 1250,
        'picture' => 'wooden-bottle',
    ];

    public function testHomeListsProductsFromDatabase(): void
    {
        $client = static::createClient();
        $product = ProductFactory::createOne(self::PRODUCT);
        ProductFactory::createOne();

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '.product-card');

        $card = $crawler->filter('.product-card')->first();
        self::assertSame(self::PRODUCT['name'], $card->filter('.product-card__name')->text());
        self::assertSame(self::PRODUCT['shortDescription'], $card->filter('.product-card__description')->text());
        self::assertStringContainsString($this->expectedPrice(), $card->filter('.product-card__price')->text());
        self::assertMatchesRegularExpression(
            $this->expectedImagePattern(),
            (string) $card->filter('.product-card__image')->attr('src'),
        );
        self::assertSame('/produits/'.$product->getId(), $card->filter('.product-card__link')->attr('href'));
    }

    public function testProductPageShowsProductFromDatabase(): void
    {
        $client = static::createClient();
        $product = ProductFactory::createOne(self::PRODUCT);

        $crawler = $client->request('GET', '/produits/'.$product->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', self::PRODUCT['name']);
        self::assertSelectorTextContains('.product__price', $this->expectedPrice());

        $paragraphs = explode("\n\n", self::PRODUCT['fullDescription']);
        self::assertSelectorCount(\count($paragraphs), '.product__description p');
        foreach ($paragraphs as $paragraph) {
            self::assertSelectorTextContains('.product__description', $paragraph);
        }

        self::assertMatchesRegularExpression(
            $this->expectedImagePattern('-large'),
            (string) $crawler->filter('.product__image')->attr('src'),
        );
        self::assertSame(self::PRODUCT['shortDescription'], $crawler->filter('meta[name="description"]')->attr('content'));
    }

    public function testUnknownProductReturnsNotFound(): void
    {
        $client = static::createClient();

        $client->request('GET', '/produits/999999');

        self::assertResponseStatusCodeSame(404);
    }

    private function expectedPrice(): string
    {
        return number_format(self::PRODUCT['priceCents'] / 100, 2, ',', '');
    }

    private function expectedImagePattern(string $suffix = ''): string
    {
        return '#images/products/'.preg_quote(self::PRODUCT['picture'].$suffix, '#').'-[A-Za-z0-9]+\.webp$#';
    }
}
