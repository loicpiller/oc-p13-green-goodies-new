<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\OrderFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;

final class AccountOrdersTest extends WebTestCase
{
    use Factories;

    private const ORDERS = [
        ['number' => 'A1B2C3D4', 'validatedAt' => '2026-11-02 10:15', 'totalCents' => 2499],
        ['number' => 'E5F6G7H8', 'validatedAt' => '2026-12-01 18:40', 'totalCents' => 3200],
        ['number' => 'J9K0M1N2', 'validatedAt' => '2026-10-15 09:05', 'totalCents' => 1250],
    ];

    public function testAccountPageListsAllTheOrdersOfTheUserFromTheMostRecent(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        foreach (self::ORDERS as $order) {
            OrderFactory::createOne([
                'user' => $user,
                'number' => $order['number'],
                'validatedAt' => new \DateTimeImmutable($order['validatedAt']),
                'totalCents' => $order['totalCents'],
            ]);
        }
        OrderFactory::createOne();
        $client->loginUser($user);

        $crawler = $client->request('GET', '/mon-compte');

        $expected = self::ORDERS;
        usort($expected, static fn (array $a, array $b): int => $b['validatedAt'] <=> $a['validatedAt']);
        self::assertSame(
            array_map(static fn (array $order): array => [
                $order['number'],
                (new \DateTimeImmutable($order['validatedAt']))->format('d/m/Y'),
                number_format($order['totalCents'] / 100, 2, ',', ''),
            ], $expected),
            $crawler->filter('.data-table__row')->each(static fn (Crawler $row): array => [
                $row->filter('.data-table__cell')->eq(0)->text(),
                $row->filter('.data-table__cell')->eq(1)->text(),
                (string) preg_replace('/[^0-9,]/u', '', $row->filter('.data-table__cell')->eq(2)->text()),
            ]),
        );
    }

    public function testAccountPageWithoutOrdersShowsAMessage(): void
    {
        $client = static::createClient();
        $client->loginUser(UserFactory::createOne());

        $client->request('GET', '/mon-compte');

        self::assertSelectorTextSame('#orders-title + .panel__text', 'Vous n’avez pas encore passé de commande.');
    }
}
