<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Category;
use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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
        $books = $this->brepo->findBy(
            [],
            ['createdAt' => 'DESC'],
            5
        );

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

    #[Route('/livre/{id}', name: 'app_book_show', requirements: ['id' => '\d+'])]
    public function showBook(Book $book): Response
    {
        return $this->render('main/book.html.twig', [
            'book' => $book,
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

    #[Route('/nouveautes', name: 'app_latest_books')]
    public function latestBooks(Request $request): Response
    {
        $limit = 20;
        $page = max(1, $request->query->getInt('page', 1));

        $books = $this->brepo->findLatestPaginated($page, $limit);

        $total = count($books);
        $pages = max(1, (int) ceil($total / $limit));

        if ($page > $pages) {
            return $this->redirectToRoute('app_latest_books', ['page' => $pages]);
        }

        return $this->render('main/latest.html.twig', [
            'books' => $books,
            'page'  => $page,
            'pages' => $pages,
            'total' => $total,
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
