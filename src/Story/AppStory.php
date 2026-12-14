<?php

declare(strict_types=1);

namespace App\Story;

use App\Entity\Product;
use App\Entity\User;
use App\Factory\CartFactory;
use App\Factory\CartItemFactory;
use App\Factory\OrderFactory;
use App\Factory\OrderItemFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use Zenstruck\Foundry\Attribute\AsFixture;
use Zenstruck\Foundry\Story;

use function Zenstruck\Foundry\faker;

#[AsFixture(name: 'main')]
final class AppStory extends Story
{
    public function build(): void
    {
        $products = ProductFactory::createSequence([
            [
                'name' => 'Kit d’hygiène recyclable',
                'shortDescription' => 'Pour une salle de bain éco-friendly',
                'fullDescription' => "Un kit complet pour une salle de bain sans plastique : brosse à dents, porte-savon et pochette de rangement en matériaux recyclables.\n\nChaque élément est conçu pour durer et se recycle facilement en fin de vie.",
                'priceCents' => 2499,
                'picture' => 'hygiene-kit',
            ],
            [
                'name' => 'Shot Tropical',
                'shortDescription' => 'Fruits frais, pressés à froid',
                'fullDescription' => "Un concentré de mangue, d’ananas et de gingembre pressés à froid pour garder toutes les vitamines des fruits.\n\nSans sucre ajouté ni conservateur, à boire frais dès le matin.",
                'priceCents' => 450,
                'picture' => 'shot-tropical',
            ],
            [
                'name' => 'Gourde en bois',
                'shortDescription' => '50cl, bois d’olivier',
                'fullDescription' => "Une gourde isotherme de 50 cl habillée de bois d’olivier, qui garde vos boissons au frais comme au chaud.\n\nElle remplace des centaines de bouteilles jetables chaque année.",
                'priceCents' => 1690,
                'picture' => 'wooden-bottle',
            ],
            [
                'name' => 'Disques Démaquillants x3',
                'shortDescription' => 'Solution efficace pour vous démaquiller en douceur',
                'fullDescription' => "Trois disques en coton bio lavables, doux pour la peau et efficaces sur tous les maquillages.\n\nIls passent en machine et remplacent des milliers de cotons jetables.",
                'priceCents' => 1990,
                'picture' => 'makeup-remover-pads',
            ],
            [
                'name' => 'Bougie Lavande & Patchouli',
                'shortDescription' => 'Cire naturelle',
                'fullDescription' => "Une bougie coulée à la main dans une cire végétale, parfumée aux huiles essentielles de lavande et de patchouli.\n\nSa mèche en coton assure une combustion lente et propre pendant près de 40 heures.",
                'priceCents' => 3200,
                'picture' => 'lavender-patchouli-candle',
            ],
            [
                'name' => 'Brosse à dent',
                'shortDescription' => 'Bois de hêtre rouge issu de forêts gérées durablement',
                'fullDescription' => "Un manche en bois de hêtre rouge issu de forêts gérées durablement et des poils souples d’origine végétale.\n\nLe manche se composte en fin de vie.",
                'priceCents' => 540,
                'picture' => 'toothbrush',
            ],
            [
                'name' => 'Kit couvert en bois',
                'shortDescription' => 'Revêtement Bio en olivier & sac de transport',
                'fullDescription' => "Une fourchette, un couteau, une cuillère et des baguettes en bois d’olivier, avec leur sac de transport en coton bio.\n\nL’indispensable pour déjeuner partout sans couverts jetables.",
                'priceCents' => 1230,
                'picture' => 'wooden-cutlery-kit',
            ],
            [
                'name' => 'Nécessaire, déodorant Bio',
                'shortDescription' => '50ml déodorant à l’eucalyptus',
                'fullDescription' => "Déodorant Nécessaire, une formule révolutionnaire composée exclusivement d'ingrédients naturels pour une protection efficace et bienfaisante.\n\nChaque flacon de 50 ml renferme le secret d'une fraîcheur longue durée, sans compromettre votre bien-être ni l'environnement. Conçu avec soin, ce déodorant allie le pouvoir antibactérien des extraits de plantes aux vertus apaisantes des huiles essentielles, assurant une sensation de confort toute la journée.\n\nGrâce à sa formule non irritante et respectueuse de votre peau, Nécessaire offre une alternative saine aux déodorants conventionnels, tout en préservant l'équilibre naturel de votre corps.",
                'priceCents' => 850,
                'picture' => 'organic-deodorant',
            ],
            [
                'name' => 'Savon Bio',
                'shortDescription' => 'Thé, Orange & Girofle',
                'fullDescription' => "Un savon saponifié à froid, enrichi en thé vert, en zeste d’orange et en clou de girofle.\n\nSa formule sans huile de palme nettoie en douceur et convient à toute la famille.",
                'priceCents' => 1890,
                'picture' => 'organic-soap',
            ],
        ]);

        $user = UserFactory::createOne([
            'email' => 'user@greengoodies.test',
            'firstName' => 'Camille',
            'lastName' => 'Martin',
            'apiAccessEnabled' => true,
        ]);
        $cart = CartFactory::createOne(['user' => $user]);
        foreach ([[7, 1], [1, 3], [8, 2]] as [$index, $quantity]) {
            CartItemFactory::createOne(['cart' => $cart, 'product' => $products[$index], 'quantity' => $quantity]);
        }
        $this->placeOrder($user, '-10 days', [[$products[0], 1], [$products[4], 2]]);
        $this->placeOrder($user, '-35 days', [[$products[2], 1]]);
        $this->placeOrder($user, '-70 days', [[$products[1], 3], [$products[5], 2], [$products[8], 1]]);
        $this->placeOrder($user, '-120 days', [[$products[3], 2], [$products[6], 1], [$products[7], 1], [$products[0], 1]]);

        $noApiUser = UserFactory::createOne([
            'email' => 'noapi@greengoodies.test',
            'firstName' => 'Alex',
            'lastName' => 'Durand',
        ]);
        $this->placeOrder($noApiUser, '-20 days', [[$products[1], 2], [$products[8], 1]]);

        foreach (UserFactory::createMany(5) as $randomUser) {
            for ($i = 0, $count = faker()->numberBetween(1, 3); $i < $count; ++$i) {
                $lines = [];
                /** @var list<Product> $picked */
                $picked = faker()->randomElements($products, faker()->numberBetween(1, 4));
                foreach ($picked as $product) {
                    $lines[] = [$product, faker()->numberBetween(1, 3)];
                }
                $this->placeOrder($randomUser, '-'.faker()->numberBetween(1, 300).' days', $lines);
            }
        }
    }

    /**
     * @param User                      $user
     * @param string                    $relativeDate
     * @param list<array{Product, int}> $lines
     */
    private function placeOrder(User $user, string $relativeDate, array $lines): void
    {
        $total = 0;
        foreach ($lines as [$product, $quantity]) {
            $total += (int) $product->getPriceCents() * $quantity;
        }

        $order = OrderFactory::createOne([
            'user' => $user,
            'validatedAt' => new \DateTimeImmutable($relativeDate),
            'totalCents' => $total,
        ]);
        foreach ($lines as [$product, $quantity]) {
            OrderItemFactory::createOne([
                'customerOrder' => $order,
                'product' => $product,
                'unitPriceCents' => $product->getPriceCents(),
                'quantity' => $quantity,
            ]);
        }
    }
}
