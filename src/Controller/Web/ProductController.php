<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Entity\Product;
use App\Entity\User;
use App\Form\CartQuantityType;
use App\Service\CartManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ProductController extends AbstractController
{
    #[Route('/produits/{id}', name: 'product_show', requirements: ['id' => Requirement::DIGITS], methods: ['GET', 'POST'])]
    public function show(Product $product, Request $request, CartManager $cartManager, #[CurrentUser] ?User $user): Response
    {
        $form = $this->createForm(CartQuantityType::class);
        $form->handleRequest($request);

        // security.yaml only lets logged-in users POST here.
        if (null !== $user && $form->isSubmitted() && $form->isValid()) {
            /** @var int $quantity */
            $quantity = $form->get('quantity')->getData();
            $cartManager->setQuantity($user, $product, $quantity);
            $this->addFlash('success', 'Votre panier a été mis à jour.');

            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        // The template shows field errors only; the CSRF error is on the form itself.
        foreach ($form->getErrors() as $error) {
            $this->addFlash('error', $error->getMessage());
        }

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'cart_quantity' => null === $user ? 0 : $cartManager->getQuantity($user, $product),
            'quantity_form' => $form,
        ]);
    }
}
