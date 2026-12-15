<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

use function Zenstruck\Foundry\Persistence\save;

final class ApiTest extends WebTestCase
{
    use Factories;

    private const EMAIL = 'camille@example.com';
    private const PASSWORD = 'motdepasse';
    private const WRONG_PASSWORD = 'mauvais';

    private const MAX_LOGIN_ATTEMPTS = 5;

    private const INVALID_CREDENTIALS = 'Invalid credentials.';
    private const ACCESS_DISABLED = 'Not privileged to request the resource.';

    private const PRODUCTS = [
        [
            'name' => 'Gourde en bois',
            'shortDescription' => 'Une gourde',
            'fullDescription' => "Premier paragraphe.\n\nSecond paragraphe.",
            'priceCents' => 1250,
            'picture' => 'wooden-bottle',
        ],
        [
            'name' => 'Kit d’hygiène',
            'shortDescription' => 'Un kit',
            'fullDescription' => 'Une description.',
            'priceCents' => 3200,
            'picture' => 'hygiene-kit',
        ],
    ];

    public function testEmailIsCaseInsensitive(): void
    {
        $client = static::createClient();
        $this->createUser();

        $this->login($client, strtoupper(self::EMAIL));

        self::assertResponseIsSuccessful();
    }

    #[DataProvider('refusedLogins')]
    public function testRefusedLoginReturnsAnError(bool $apiAccessEnabled, string $password, int $status, string $message): void
    {
        $client = static::createClient();
        $this->createUser($apiAccessEnabled);

        $client->jsonRequest('POST', '/api/login', ['username' => self::EMAIL, 'password' => $password]);

        $this->assertError($client, $status, $message);
    }

    /**
     * @return iterable<string, array{bool, string, int, string}>
     */
    public static function refusedLogins(): iterable
    {
        yield 'wrong password' => [true, self::WRONG_PASSWORD, 401, self::INVALID_CREDENTIALS];
        yield 'API access disabled' => [false, self::PASSWORD, 403, self::ACCESS_DISABLED];
        // The password is checked before the API access
        yield 'wrong password and API access disabled' => [false, self::WRONG_PASSWORD, 401, self::INVALID_CREDENTIALS];
    }

    public function testTooManyLoginAttemptsAreThrottled(): void
    {
        $client = static::createClient();
        $this->createUser();

        for ($attempt = 1; $attempt <= self::MAX_LOGIN_ATTEMPTS; ++$attempt) {
            $client->jsonRequest('POST', '/api/login', ['username' => self::EMAIL, 'password' => self::WRONG_PASSWORD]);
            self::assertResponseStatusCodeSame(401);
        }
        $client->jsonRequest('POST', '/api/login', ['username' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->assertError($client, 429, 'Too many failed login attempts, please try again in 1 minute.');
    }

    /**
     * @param array<string, string> $server
     */
    #[DataProvider('missingOrInvalidTokens')]
    public function testProductsRequireAValidToken(array $server): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/products', server: $server);

        self::assertResponseStatusCodeSame(401);
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function missingOrInvalidTokens(): iterable
    {
        yield 'no token' => [[]];
        yield 'invalid token' => [['HTTP_AUTHORIZATION' => 'Bearer invalid']];
    }

    public function testTokenFromTheLoginGivesAllTheProductsInTheOrderOfTheirId(): void
    {
        $client = static::createClient();
        $this->createUser();
        $products = array_map(ProductFactory::createOne(...), self::PRODUCTS);

        $client->request('GET', '/api/products', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->login($client, self::EMAIL)]);

        self::assertResponseIsSuccessful();
        $data = $this->responseData($client);
        $expected = [];
        foreach ($products as $i => $product) {
            $row = $data[$i] ?? null;
            self::assertIsArray($row);
            $picture = $row['picture'] ?? null;
            self::assertIsString($picture);
            self::assertMatchesRegularExpression(
                '#^http://localhost/assets/images/products/'.preg_quote(self::PRODUCTS[$i]['picture'], '#').'-[A-Za-z0-9]+\.webp$#',
                $picture,
            );
            $expected[] = [
                'id' => $product->getId(),
                'name' => self::PRODUCTS[$i]['name'],
                'shortDescription' => self::PRODUCTS[$i]['shortDescription'],
                'fullDescription' => self::PRODUCTS[$i]['fullDescription'],
                'price' => (float) self::PRODUCTS[$i]['priceCents'] / 100,
                'picture' => $picture,
            ];
        }
        self::assertSame($expected, $data);
    }

    public function testTokenIssuedBeforeTheApiAccessWasDisabledIsRefused(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $token = $this->login($client, self::EMAIL);

        save($user->setApiAccessEnabled(false));
        $client->request('GET', '/api/products', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        $this->assertError($client, 403, self::ACCESS_DISABLED);
    }

    private function createUser(bool $apiAccessEnabled = true): User
    {
        return UserFactory::createOne(['email' => self::EMAIL, 'password' => self::PASSWORD, 'apiAccessEnabled' => $apiAccessEnabled]);
    }

    private function login(KernelBrowser $client, string $email): string
    {
        $client->jsonRequest('POST', '/api/login', ['username' => $email, 'password' => self::PASSWORD]);
        $token = $this->responseData($client)['token'] ?? null;
        self::assertIsString($token);

        return $token;
    }

    private function assertError(KernelBrowser $client, int $status, string $message): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertSame(['code' => $status, 'message' => $message], $this->responseData($client));
    }

    /**
     * @param KernelBrowser $client
     *
     * @return array<mixed>
     */
    private function responseData(KernelBrowser $client): array
    {
        $data = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
