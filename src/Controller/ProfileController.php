<?php

namespace App\Controller;

use App\Repository\LoanRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    #[IsGranted('ROLE_USER')]
    public function index(LoanRepository $loanRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $activeLoans = $loanRepo->count([
            'user' => $user,
            'returnedAt' => null,
        ]);

        $totalLoans = $loanRepo->count(['user' => $user]);

        return $this->render('user-profile/user_profil.html.twig', [
            'user' => $user,
            'activeLoans' => $activeLoans,
            'totalLoans' => $totalLoans,
        ]);
    }

    #[Route('/profile/edit-profile', name: 'app_profile_edit')]
    public function editProfile(): Response
    {
        return $this->render('user-profile/edit_profil.html.twig', [
            'controller_name' => 'ProfileController',
        ]);
    }

    #[Route('/profile/user-loans', name: 'app_profile_loan')]
    public function userLoans(): Response
    {
        return $this->render('user-profile/user_loan.html.twig', [
            'controller_name' => 'ProfileController',
        ]);
    }
}
