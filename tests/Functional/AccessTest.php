<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class AccessTest extends WebTestCase
{
    use Factories;

    public function testNavbarOfAnAnonymousUser(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');

        self::assertSame(['Connexion', 'Inscription'], $crawler->filter('.navbar__link')->each(static fn ($link) => $link->text()));
    }

    public function testNavbarOfALoggedInUser(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        $crawler = $client->request('GET', '/');

        self::assertSame(
            ['Nos produits', 'Mon panier', 'Mon compte', 'Déconnexion'],
            $crawler->filter('.navbar__link')->each(static fn ($link) => $link->text()),
        );
    }

    public function testAnonymousUserIsRedirectedToTheLoginPage(): void
    {
        $client = static::createClient();
        $product = ProductFactory::createOne();

        $requests = [
            ['GET', '/panier'],
            ['POST', '/panier/vider'],
            ['POST', '/panier/valider'],
            ['GET', '/mon-compte'],
            ['POST', '/mon-compte/supprimer'],
            ['POST', '/produits/'.$product->getId()],
        ];

        foreach ($requests as [$method, $uri]) {
            $client->request($method, $uri);

            self::assertResponseRedirects('/connexion', message: $method.' '.$uri);
        }
    }

    public function testLoggedInUserCanAccessTheProtectedPages(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());
        $product = ProductFactory::createOne();

        $client->request('GET', '/panier');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/mon-compte');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/produits/'.$product->getId());
        $client->submitForm('Ajouter au panier', ['cart_quantity[quantity]' => '2']);
        self::assertResponseRedirects('/produits/'.$product->getId());
    }
}
