<?php

declare(strict_types=1);

namespace App\Placeholder;

/**
 * Temporary sample data for the views.
 *
 * This class will be deleted when the Product, Cart and Order entities exist.
 *
 * @phpstan-type Product array{id: int, name: string, shortDescription: string, description: string, priceCents: int, picture: string}
 * @phpstan-type CartLine array{product: Product, quantity: int}
 * @phpstan-type Order array{number: string, validatedAt: \DateTimeImmutable, totalCents: int}
 */
final class SampleData
{
    /**
     * @return list<Product>
     */
    public static function products(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Kit d’hygiène recyclable',
                'shortDescription' => 'Pour une salle de bain éco-friendly',
                'description' => "Un kit complet pour une salle de bain sans plastique : brosse à dents, porte-savon et pochette de rangement en matériaux recyclables.\n\nChaque élément est conçu pour durer et se recycle facilement en fin de vie.",
                'priceCents' => 2499,
                'picture' => 'hygiene-kit',
            ],
            [
                'id' => 2,
                'name' => 'Shot Tropical',
                'shortDescription' => 'Fruits frais, pressés à froid',
                'description' => "Un concentré de mangue, d’ananas et de gingembre pressés à froid pour garder toutes les vitamines des fruits.\n\nSans sucre ajouté ni conservateur, à boire frais dès le matin.",
                'priceCents' => 450,
                'picture' => 'shot-tropical',
            ],
            [
                'id' => 3,
                'name' => 'Gourde en bois',
                'shortDescription' => '50cl, bois d’olivier',
                'description' => "Une gourde isotherme de 50 cl habillée de bois d’olivier, qui garde vos boissons au frais comme au chaud.\n\nElle remplace des centaines de bouteilles jetables chaque année.",
                'priceCents' => 1690,
                'picture' => 'wooden-bottle',
            ],
            [
                'id' => 4,
                'name' => 'Disques Démaquillants x3',
                'shortDescription' => 'Solution efficace pour vous démaquiller en douceur',
                'description' => "Trois disques en coton bio lavables, doux pour la peau et efficaces sur tous les maquillages.\n\nIls passent en machine et remplacent des milliers de cotons jetables.",
                'priceCents' => 1990,
                'picture' => 'makeup-remover-pads',
            ],
            [
                'id' => 5,
                'name' => 'Bougie Lavande & Patchouli',
                'shortDescription' => 'Cire naturelle',
                'description' => "Une bougie coulée à la main dans une cire végétale, parfumée aux huiles essentielles de lavande et de patchouli.\n\nSa mèche en coton assure une combustion lente et propre pendant près de 40 heures.",
                'priceCents' => 3200,
                'picture' => 'lavender-patchouli-candle',
            ],
            [
                'id' => 6,
                'name' => 'Brosse à dent',
                'shortDescription' => 'Bois de hêtre rouge issu de forêts gérées durablement',
                'description' => "Un manche en bois de hêtre rouge issu de forêts gérées durablement et des poils souples d’origine végétale.\n\nLe manche se composte en fin de vie.",
                'priceCents' => 540,
                'picture' => 'toothbrush',
            ],
            [
                'id' => 7,
                'name' => 'Kit couvert en bois',
                'shortDescription' => 'Revêtement Bio en olivier & sac de transport',
                'description' => "Une fourchette, un couteau, une cuillère et des baguettes en bois d’olivier, avec leur sac de transport en coton bio.\n\nL’indispensable pour déjeuner partout sans couverts jetables.",
                'priceCents' => 1230,
                'picture' => 'wooden-cutlery-kit',
            ],
            [
                'id' => 8,
                'name' => 'Nécessaire, déodorant Bio',
                'shortDescription' => '50ml déodorant à l’eucalyptus',
                'description' => "Déodorant Nécessaire, une formule révolutionnaire composée exclusivement d'ingrédients naturels pour une protection efficace et bienfaisante.\n\nChaque flacon de 50 ml renferme le secret d'une fraîcheur longue durée, sans compromettre votre bien-être ni l'environnement. Conçu avec soin, ce déodorant allie le pouvoir antibactérien des extraits de plantes aux vertus apaisantes des huiles essentielles, assurant une sensation de confort toute la journée.\n\nGrâce à sa formule non irritante et respectueuse de votre peau, Nécessaire offre une alternative saine aux déodorants conventionnels, tout en préservant l'équilibre naturel de votre corps.",
                'priceCents' => 850,
                'picture' => 'organic-deodorant',
            ],
            [
                'id' => 9,
                'name' => 'Savon Bio',
                'shortDescription' => 'Thé, Orange & Girofle',
                'description' => "Un savon saponifié à froid, enrichi en thé vert, en zeste d’orange et en clou de girofle.\n\nSa formule sans huile de palme nettoie en douceur et convient à toute la famille.",
                'priceCents' => 1890,
                'picture' => 'organic-soap',
            ],
        ];
    }

    /**
     * @param int $id
     *
     * @return Product|null
     */
    public static function product(int $id): ?array
    {
        foreach (self::products() as $product) {
            if ($product['id'] === $id) {
                return $product;
            }
        }

        return null;
    }

    /**
     * @return list<CartLine>
     */
    public static function cartLines(): array
    {
        $lines = [];
        foreach ([8 => 1, 2 => 3, 9 => 2] as $productId => $quantity) {
            $product = self::product($productId);
            if (null !== $product) {
                $lines[] = ['product' => $product, 'quantity' => $quantity];
            }
        }

        return $lines;
    }

    public static function cartQuantity(int $productId): int
    {
        foreach (self::cartLines() as $line) {
            if ($line['product']['id'] === $productId) {
                return $line['quantity'];
            }
        }

        return 0;
    }

    /**
     * @param list<CartLine> $lines
     *
     * @return int
     */
    public static function cartTotalCents(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total += $line['product']['priceCents'] * $line['quantity'];
        }

        return $total;
    }

    /**
     * @return list<Order>
     */
    public static function orders(): array
    {
        return [
            ['number' => '7KQ2M9XA', 'validatedAt' => new \DateTimeImmutable('2026-12-03'), 'totalCents' => 18550],
            ['number' => 'H3TZ8C1V', 'validatedAt' => new \DateTimeImmutable('2026-11-18'), 'totalCents' => 4230],
            ['number' => '0P5RDW6N', 'validatedAt' => new \DateTimeImmutable('2026-10-27'), 'totalCents' => 2499],
            ['number' => 'B9GJ4E2S', 'validatedAt' => new \DateTimeImmutable('2026-09-09'), 'totalCents' => 6720],
            ['number' => 'MX1F7KQ0', 'validatedAt' => new \DateTimeImmutable('2026-08-14'), 'totalCents' => 1690],
        ];
    }
}
