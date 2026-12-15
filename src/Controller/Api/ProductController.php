<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\ProductResource;
use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Attribute\Route;

// The API answers in English, the web pages in French.
#[Route(defaults: ['_locale' => 'en'])]
final class ProductController extends AbstractController
{
    #[Route('/api/products', name: 'api_products', methods: ['GET'])]
    public function list(ProductRepository $productRepository, Packages $packages, UrlHelper $urlHelper): JsonResponse
    {
        // The spec types "price" as a Float: without this option, 32.0 would be written 32.
        return (new JsonResponse())
            ->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | \JSON_PRESERVE_ZERO_FRACTION)
            ->setData(array_map(
                static fn (Product $product): ProductResource => new ProductResource(
                    $product,
                    $urlHelper->getAbsoluteUrl($packages->getUrl('images/products/'.$product->getPicture().'.webp')),
                ),
                $productRepository->findBy([], ['id' => 'ASC']),
            ));
    }
}
