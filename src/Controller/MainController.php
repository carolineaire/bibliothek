<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MainController extends AbstractController
{
    private $brepo;
    private $emi;
    private $crepo;
    private $usrepo;

    public function __construct(BookRepository $brepo, CategoryRepository $crepo, UserRepository $usrepo, EntityManagerInterface $emi){
        $this->brepo = $brepo;
        $this->emi = $emi;
        $this->crepo = $crepo;
        $this->usrepo = $usrepo;
    }
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        //Afficher les 5 derniers livres ajoutés
        $books = $this->brepo->findBy(
            [],
            ['createdAt' => 'DESC'],
            5
        );

        //Récupération des catégories, aléatoire, par 3, et de leur 5 derners livres
        $categories = $this->crepo->findAll();
        shuffle($categories);
        $categories = array_slice($categories, 0, 3);

        $briquettes = [];
        foreach ($categories as $category) {
            $briquettes[] = [
                'category' => $category,
                'books' => $this->brepo->findLatestByCategory($category, 5)
            ];
        }

        return $this->render('main/index.html.twig', [
            'books' => $books,
            'briquettes' => $briquettes,
        ]);
    }

    #[Route('/catalog', name: 'app_catalog')]
    public function showAllCategories(): Response
    {
        $categories = $this->crepo->findBy([], ['name' => 'ASC']);
        $briquettes = [];

        foreach ($categories as $category) {
            $briquettes[] = [
                'category' => $category,
                'books' => $this->brepo->findLatestByCategory($category, 5),
            ];
        }

        return $this->render('main/catalog.html.twig', [
            'briquettes' => $briquettes,
        ]);
    }

    #[Route('/rubrik/{id}', name: 'app_category_show', requirements: ['id' => '\d+'])]
    public function showCategory(Category $category): Response
    {
        $books = $this->brepo->findLatestByCategory($category, 50);

        return $this->render('main/category.html.twig', [
            'category' => $category,
            'books'    => $books,
        ]);
    }
}
