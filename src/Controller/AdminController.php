<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'controller_name' => 'AdminController',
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

    #[Route('/admin/manage-loan', name: 'app_admin_loan')]
    public function manageLoan(): Response
    {
        return $this->render('admin/manage_loan.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }
}
