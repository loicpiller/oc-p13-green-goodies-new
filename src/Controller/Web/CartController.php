<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Placeholder\SampleData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Temporary: the pages always act as if a user is connected, and "?empty=1" shows the empty cart.
 */
final class CartController extends AbstractController
{
    #[Route('/panier', name: 'cart_show', methods: ['GET'])]
    public function show(Request $request): Response
    {
        $lines = $request->query->getBoolean('empty') ? [] : SampleData::cartLines();

        return $this->render('cart/show.html.twig', [
            'lines' => $lines,
            'total_cents' => SampleData::cartTotalCents($lines),
            'connected' => true,
        ]);
    }

    #[Route('/panier/vider', name: 'cart_clear', methods: ['POST'])]
    public function clear(): Response
    {
        $this->addFlash('success', 'Votre panier a été vidé.');

        return $this->redirectToRoute('cart_show', ['empty' => 1]);
    }

    #[Route('/panier/valider', name: 'cart_validate', methods: ['POST'])]
    public function validate(): Response
    {
        $this->addFlash('success', 'Votre commande a bien été validée.');

        return $this->redirectToRoute('account_show');
    }
}
