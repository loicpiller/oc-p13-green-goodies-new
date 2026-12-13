<?php

declare(strict_types=1);

namespace App\Controller\Web;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LoginController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request): Response
    {
        // Temporary: no user exists yet, so every login attempt fails.
        $failed = $request->isMethod('POST');

        return $this->render('security/login.html.twig', [
            'last_email' => $failed ? $request->request->getString('email') : '',
            'error' => $failed,
        ]);
    }

    #[Route('/deconnexion', name: 'app_logout', methods: ['GET'])]
    public function logout(): Response
    {
        // Temporary: the security firewall will handle this route.
        return $this->redirectToRoute('app_home');
    }
}
