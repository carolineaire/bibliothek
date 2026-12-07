<?php

namespace App\Twig;

use App\Repository\CategoryRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class CategoryExtension extends AbstractExtension
{
    public function __construct(private CategoryRepository $crepo)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('nav_categories', [$this, 'getNavCategories']),
        ];
    }

    public function getNavCategories(): array
    {
        return $this->crepo->findBy([], ['name' => 'ASC']);
    }
}
