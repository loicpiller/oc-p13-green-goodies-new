<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\UserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;

final class RegistrationTest extends WebTestCase
{
    use Factories;

    private const VALID_DATA = [
        'registration_form[firstName]' => 'Camille',
        'registration_form[lastName]' => 'Martin',
        'registration_form[email]' => 'camille@example.com',
        'registration_form[plainPassword][first]' => 'motdepasse',
        'registration_form[plainPassword][second]' => 'motdepasse',
        'registration_form[agreeTerms]' => true,
    ];

    public function testRegistrationCreatesTheUserAndLogsItIn(): void
    {
        $client = static::createClient();

        $client->request('GET', '/inscription');
        $client->submitForm('S’inscrire', self::VALID_DATA);

        self::assertResponseRedirects('/');
        $user = UserFactory::find(['email' => 'camille@example.com']);
        self::assertSame('Camille', $user->getFirstName());
        self::assertSame('Martin', $user->getLastName());
        self::assertTrue(password_verify('motdepasse', (string) $user->getPassword()));
        self::assertNotNull($user->getTermsAcceptedAt());

        $client->followRedirect();
        self::assertSelectorTextContains('.navbar', 'Déconnexion');
    }

    /**
     * @param array<string, string|bool> $data
     * @param string                     $field
     * @param string                     $error
     */
    #[DataProvider('invalidData')]
    public function testInvalidDataShowsAnErrorUnderTheField(array $data, string $field, string $error): void
    {
        $client = static::createClient();
        UserFactory::createOne(['email' => 'taken@example.com']);

        $client->request('GET', '/inscription');
        $client->submitForm('S’inscrire', array_merge(self::VALID_DATA, $data));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('#registration_form_'.$field.'-error', $error);
        self::assertSelectorExists('#registration_form_'.$field.'[aria-invalid="true"]');
    }

    /**
     * @return iterable<string, array{array<string, string|bool>, string, string}>
     */
    public static function invalidData(): iterable
    {
        yield 'empty first name' => [
            ['registration_form[firstName]' => ''],
            'firstName',
            'Cette valeur ne doit pas être vide.',
        ];
        yield 'invalid email' => [
            ['registration_form[email]' => 'camille'],
            'email',
            'Cette valeur n\'est pas une adresse e-mail valide.',
        ];
        yield 'first name longer than the column' => [
            ['registration_form[firstName]' => str_repeat('a', 256)],
            'firstName',
            'Cette chaîne est trop longue. Elle doit contenir au maximum 255 caractères.',
        ];
        yield 'email already used' => [
            ['registration_form[email]' => 'taken@example.com'],
            'email',
            'Cette valeur est déjà utilisée.',
        ];
        yield 'email already used with another case' => [
            ['registration_form[email]' => 'Taken@Example.com'],
            'email',
            'Cette valeur est déjà utilisée.',
        ];
        yield 'short password' => [
            ['registration_form[plainPassword][first]' => 'court', 'registration_form[plainPassword][second]' => 'court'],
            'plainPassword_first',
            'Cette chaîne est trop courte. Elle doit contenir au minimum 8 caractères.',
        ];
        yield 'different confirmation' => [
            ['registration_form[plainPassword][second]' => 'autremotdepasse'],
            'plainPassword_first',
            'Les valeurs ne correspondent pas.',
        ];
        yield 'terms not accepted' => [
            ['registration_form[agreeTerms]' => false],
            'agreeTerms',
            'Vous devez accepter les CGU.',
        ];
    }
}
