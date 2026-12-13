<?php

declare(strict_types=1);

namespace App\Controller\Web;

use App\Placeholder\SampleData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request): Response
    {
        return $this->render('home/index.html.twig', [
            'products' => SampleData::products(),
            // Temporary: replaced by the security user.
            'connected' => $request->query->getBoolean('connected'),
        ]);
    }
}
