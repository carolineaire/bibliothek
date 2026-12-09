<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ProfileFormType;
use App\Repository\LoanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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
    #[IsGranted('ROLE_USER')]
    public function editProfile(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // --- Informations personnelles ---
        $profileForm = $this->createForm(ProfileFormType::class, $user);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted()) {
            if ($profileForm->isValid()) {
                $em->flush();
                $this->addFlash('success', 'Vos informations ont été mises à jour.');

                return $this->redirectToRoute('app_profile');
            }

            $em->refresh($user);
        }

        // --- Mot de passe ---
        $passwordForm = $this->createForm(ChangePasswordFormType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $newPassword = $passwordForm->get('newPassword')->getData();
            $user->setPassword($hasher->hashPassword($user, $newPassword));
            $em->flush();

            $this->addFlash('success', 'Votre mot de passe a été modifié.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('user-profile/edit_profil.html.twig', [
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
        ]);
    }

    #[Route('/profile/loans', name: 'app_profile_loan')]
    #[IsGranted('ROLE_USER')]
    public function loans(LoanRepository $loanRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('user-profile/user_loan.html.twig', [
            'loans' => $loanRepo->findByUserWithBook($user),
        ]);
    }
}
