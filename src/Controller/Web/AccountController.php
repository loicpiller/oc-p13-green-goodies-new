<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Placeholder\SampleData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Temporary: the page always acts as if a user is connected,
 * "?api=1" shows an enabled API access and "?empty=1" shows no orders.
 */
final class AccountController extends AbstractController
{
    #[Route('/mon-compte', name: 'account_show', methods: ['GET'])]
    public function show(Request $request): Response
    {
        return $this->render('account/show.html.twig', [
            'orders' => $request->query->getBoolean('empty') ? [] : SampleData::orders(),
            'api_access_enabled' => $request->query->getBoolean('api'),
            'connected' => true,
        ]);
    }

    #[Route('/mon-compte/acces-api', name: 'account_api_toggle', methods: ['POST'])]
    public function toggleApiAccess(): Response
    {
        $this->addFlash('success', 'Votre accès API a été mis à jour.');

        return $this->redirectToRoute('account_show');
    }
}
