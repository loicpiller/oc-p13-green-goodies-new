<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Product;

final readonly class ProductResource
{
    public int $id;
    public string $name;
    public string $shortDescription;
    public string $fullDescription;
    public float $price;

    public function __construct(Product $product, public string $picture)
    {
        $this->id = (int) $product->getId();
        $this->name = (string) $product->getName();
        $this->shortDescription = (string) $product->getShortDescription();
        $this->fullDescription = (string) $product->getFullDescription();
        $this->price = (int) $product->getPriceCents() / 100;
    }
}
