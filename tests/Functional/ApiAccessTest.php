<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class ApiAccessTest extends WebTestCase
{
    use Factories;

    private const ENABLE = 'Activer mon accès API';
    private const DISABLE = 'Désactiver mon accès API';

    public function testButtonEnablesThenDisablesTheApiAccess(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);
        $client->request('GET', '/mon-compte');

        foreach ([self::ENABLE => true, self::DISABLE => false] as $button => $apiAccessEnabled) {
            $client->submitForm($button);

            self::assertResponseRedirects('/mon-compte');
            self::assertSame($apiAccessEnabled, $this->isApiAccessEnabled($user));
            $client->followRedirect();
            self::assertSelectorTextSame('.flashes__item', 'Votre accès API a été mis à jour.');
        }
    }

    public function testToggleWithoutAValidTokenKeepsTheApiAccess(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);

        $client->request('POST', '/mon-compte/acces-api', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
        self::assertFalse($this->isApiAccessEnabled($user));
    }

    private function isApiAccessEnabled(User $user): bool
    {
        return 1 === UserFactory::repository()->count(['id' => $user->getId(), 'apiAccessEnabled' => true]);
    }
}
