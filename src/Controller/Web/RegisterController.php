<?php

declare(strict_types=1);

namespace App\Controller\Web;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RegisterController extends AbstractController
{
    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        // Temporary: users cannot be saved yet.
        if ($request->isMethod('POST')) {
            $this->addFlash('error', 'L’inscription n’est pas encore disponible.');

            return $this->redirectToRoute('app_register');
        }

        return $this->render('security/register.html.twig');
    }
}
