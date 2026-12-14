<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class LoginTest extends WebTestCase
{
    use Factories;

    public function testValidCredentialsLogTheUserIn(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne(['password' => 'motdepasse']);

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', ['email' => (string) $user->getEmail(), 'password' => 'motdepasse']);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('.navbar', 'Déconnexion');
    }

    public function testEmailIsCaseInsensitive(): void
    {
        $client = static::createClient();
        UserFactory::createOne(['email' => 'camille@example.com', 'password' => 'motdepasse']);

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', ['email' => 'Camille@Example.com', 'password' => 'motdepasse']);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('.navbar', 'Déconnexion');
    }

    public function testWrongPasswordShowsAnError(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne(['password' => 'motdepasse']);

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', ['email' => (string) $user->getEmail(), 'password' => 'mauvais']);

        self::assertResponseRedirects('/connexion');
        $client->followRedirect();
        self::assertSelectorTextSame('.auth__alert', 'Identifiants invalides.');
        self::assertInputValueSame('email', (string) $user->getEmail());
        self::assertSelectorTextContains('.navbar', 'Connexion');
    }

    public function testInvalidCsrfTokenRejectsTheLogin(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne(['password' => 'motdepasse']);

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            'email' => (string) $user->getEmail(),
            'password' => 'motdepasse',
            '_csrf_token' => 'invalid',
        ]);

        self::assertResponseRedirects('/connexion');
        $client->followRedirect();
        self::assertSelectorTextSame('.auth__alert', 'Jeton CSRF invalide.');
        self::assertSelectorTextNotContains('.navbar', 'Déconnexion');
    }

    public function testLogoutLogsTheUserOut(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/');
        $client->clickLink('Déconnexion');

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextNotContains('.navbar', 'Déconnexion');
        self::assertSelectorTextContains('.navbar', 'Connexion');
    }
}
