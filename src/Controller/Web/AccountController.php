<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Entity\User;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class AccountController extends AbstractController
{
    #[Route('/mon-compte', name: 'account_show', methods: ['GET'])]
    public function show(#[CurrentUser] User $user, OrderRepository $orderRepository): Response
    {
        return $this->render('account/show.html.twig', [
            'orders' => $orderRepository->findBy(['user' => $user], ['validatedAt' => 'DESC']),
            'api_access_enabled' => $user->isApiAccessEnabled(),
        ]);
    }

    #[Route('/mon-compte/acces-api', name: 'account_api_toggle', methods: ['POST'])]
    #[IsCsrfTokenValid('account_api_toggle')]
    public function toggleApiAccess(#[CurrentUser] User $user, EntityManagerInterface $entityManager): Response
    {
        $user->setApiAccessEnabled(!$user->isApiAccessEnabled());
        $entityManager->flush();
        $this->addFlash('success', 'Votre accès API a été mis à jour.');

        return $this->redirectToRoute('account_show');
    }
}
