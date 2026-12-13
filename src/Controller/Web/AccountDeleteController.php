<?php

declare(strict_types=1);

namespace App\Controller\Web;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccountDeleteController extends AbstractController
{
    #[Route('/mon-compte/supprimer', name: 'account_delete', methods: ['GET', 'POST'])]
    public function delete(Request $request): Response
    {
        // Temporary: the account is not deleted yet.
        if ($request->isMethod('POST')) {
            $this->addFlash('success', 'Votre compte a été supprimé.');

            return $this->redirectToRoute('app_home');
        }

        return $this->render('account/delete.html.twig', [
            // Temporary: replaced by the security user.
            'connected' => true,
        ]);
    }
}
