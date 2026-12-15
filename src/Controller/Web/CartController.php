<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Entity\User;
use App\Service\CartManager;
use App\Service\OrderPlacer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class CartController extends AbstractController
{
    #[Route('/panier', name: 'cart_show', methods: ['GET'])]
    public function show(#[CurrentUser] User $user): Response
    {
        $lines = $user->getCart()?->getItems()->toArray() ?? [];
        $totalCents = 0;
        foreach ($lines as $line) {
            $totalCents += (int) $line->getProduct()?->getPriceCents() * (int) $line->getQuantity();
        }

        return $this->render('cart/show.html.twig', [
            'lines' => $lines,
            'total_cents' => $totalCents,
        ]);
    }

    #[Route('/panier/vider', name: 'cart_clear', methods: ['POST'])]
    #[IsCsrfTokenValid('cart_clear')]
    public function clear(#[CurrentUser] User $user, CartManager $cartManager): Response
    {
        $cartManager->clear($user);
        $this->addFlash('success', 'Votre panier a été vidé.');

        return $this->redirectToRoute('cart_show');
    }

    #[Route('/panier/valider', name: 'cart_validate', methods: ['POST'])]
    #[IsCsrfTokenValid('cart_validate')]
    public function validate(#[CurrentUser] User $user, OrderPlacer $orderPlacer): Response
    {
        if (null === $orderPlacer->place($user)) {
            return $this->redirectToRoute('cart_show');
        }

        $this->addFlash('success', 'Votre commande a bien été validée.');

        return $this->redirectToRoute('account_show');
    }
}
