<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Entity\Product;
use App\Placeholder\SampleData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class ProductController extends AbstractController
{
    #[Route('/produits/{id}', name: 'product_show', requirements: ['id' => Requirement::DIGITS], methods: ['GET', 'POST'])]
    public function show(Product $product, Request $request): Response
    {
        // Temporary: the cart is not saved yet.
        if ($request->isMethod('POST')) {
            $this->addFlash('success', 'Votre panier a été mis à jour.');

            return $this->redirectToRoute('product_show', ['id' => $product->getId(), 'connected' => 1]);
        }

        return $this->render('product/show.html.twig', [
            'product' => $product,
            // Temporary: replaced by the cart of the security user.
            'cart_quantity' => SampleData::cartQuantity((int) $product->getId()),
            // Temporary: replaced by the security user.
            'connected' => $request->query->getBoolean('connected'),
        ]);
    }
}
