<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class AccountDeleteController extends AbstractController
{
    #[Route('/mon-compte/supprimer', name: 'account_delete', methods: ['GET', 'POST'])]
    #[IsCsrfTokenValid('account_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[CurrentUser] User $user,
        Security $security,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($request->isMethod('POST')) {
            $security->logout(false);
            $entityManager->remove($user);
            $entityManager->flush();
            $this->addFlash('success', 'Votre compte a été supprimé.');

            return $this->redirectToRoute('app_home');
        }

        return $this->render('account/delete.html.twig');
    }
}
