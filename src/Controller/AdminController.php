<?php

namespace App\Controller;

use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\LoanRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(
        BookRepository $bookRepo,
        CategoryRepository $catRepo,
        LoanRepository $loanRepo,
        UserRepository $userRepo
    ): Response {
        $books = $bookRepo->findAllWithRelations();
        $loans = $loanRepo->findAllWithRelations();

        return $this->render('admin/dashboard.html.twig', [
            'books'           => $books,
            'categories'      => $catRepo->findBy([], ['name' => 'ASC']),
            'loans'           => $loans,
            'latestUsers'     => $userRepo->findBy([], ['createdAt' => 'DESC'], 5),
            'borrowedByBook'  => $loanRepo->countActiveByBook(),
            'booksByCategory' => $bookRepo->countByCategory(),
            'stats' => [
                'books'       => count($books),
                'copies'      => $bookRepo->countCopies(),
                'categories'  => $catRepo->count([]),
                'users'       => $userRepo->count([]),
                'activeLoans' => $loanRepo->count(['returnedAt' => null]),
                'lateLoans'   => $loanRepo->countLate(),
            ],
        ]);
    }

    #[Route('/admin/add-a-book', name: 'app_admin_book')]
    public function bookForm(): Response
    {
        return $this->render('admin/book_form.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }

    #[Route('/admin/add-a-category', name: 'app_admin_category')]
    public function categoryForm(): Response
    {
        return $this->render('admin/category_form.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }
}
