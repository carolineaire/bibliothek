<?php

namespace App\Controller;

use App\Entity\Author;
use App\Entity\Book;
use App\Form\BookFormType;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\LoanRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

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
    public function bookForm(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        AuthorRepository $authorRepo
    ): Response {
        $book = new Book();
        $book->setQuantity(1);

        return $this->handleBookForm($book, true, $request, $em, $slugger, $authorRepo);
    }

    #[Route('/admin/book/{id}/edit', name: 'app_admin_book_edit', requirements: ['id' => '\d+'])]
    public function editBook(
        Book $book,
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        AuthorRepository $authorRepo
    ): Response {
        return $this->handleBookForm($book, false, $request, $em, $slugger, $authorRepo);
    }

    #[Route('/admin/add-a-category', name: 'app_admin_category')]
    public function categoryForm(): Response
    {
        return $this->render('admin/category_form.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }

    /**
     * Traitement commun à l'ajout et à la modification d'un livre
     */
    private function handleBookForm(
        Book $book,
        bool $isNew,
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        AuthorRepository $authorRepo
    ): Response {
        $form = $this->createForm(BookFormType::class, $book);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            $newFirstname = trim((string) $form->get('newAuthorFirstname')->getData());
            $newLastname  = trim((string) $form->get('newAuthorLastname')->getData());

            // Nouvel auteur à moitié rempli
            if ($newFirstname !== '' && $newLastname === '') {
                $form->get('newAuthorLastname')->addError(new FormError('Veuillez saisir le nom de l\'auteur.'));
            }
            if ($newLastname !== '' && $newFirstname === '') {
                $form->get('newAuthorFirstname')->addError(new FormError('Veuillez saisir le prénom de l\'auteur.'));
            }

            // Ni auteur existant, ni nouvel auteur
            if ($book->getAuthors()->isEmpty() && $newFirstname === '' && $newLastname === '') {
                $form->get('authors')->addError(
                    new FormError('Choisissez un auteur existant ou ajoutez-en un nouveau.')
                );
            }

            if ($form->isValid()) {

                // Nouvel auteur (ou réutilisation s'il existe déjà)
                if ($newFirstname !== '' && $newLastname !== '') {
                    $author = $authorRepo->findOneBy([
                        'firstname' => $newFirstname,
                        'lastname'  => $newLastname,
                    ]);

                    if (!$author) {
                        $author = new Author();
                        $author->setFirstname($newFirstname);
                        $author->setLastname($newLastname);
                        $em->persist($author);
                    }

                    $book->addAuthor($author);
                }

                // Couverture : remplacée seulement si un nouveau fichier est envoyé
                $coverFile = $form->get('coverImage')->getData();

                if ($coverFile) {
                    $coversDir = $this->getParameter('kernel.project_dir') . '/public/images/covers';

                    $safeName = $slugger->slug($book->getTitle())->lower();
                    $fileName = $safeName . '-' . uniqid() . '.' . $coverFile->guessExtension();

                    $coverFile->move($coversDir, $fileName);

                    // Suppression de l'ancienne couverture
                    $oldCover = $book->getCoverImage();
                    if ($oldCover && is_file($coversDir . '/' . $oldCover)) {
                        unlink($coversDir . '/' . $oldCover);
                    }

                    $book->setCoverImage($fileName);
                }

                if ($isNew) {
                    $book->setCreatedAt(new \DateTimeImmutable());
                    $em->persist($book);
                }

                $em->flush();

                $this->addFlash('success', sprintf(
                    $isNew ? 'Le livre « %s » a bien été ajouté.' : 'Le livre « %s » a bien été modifié.',
                    $book->getTitle()
                ));

                return $this->redirectToRoute('app_admin');
            }
        }

        return $this->render('admin/book_form.html.twig', [
            'bookForm' => $form,
            'book'     => $book,
            'isEdit'   => !$isNew,
        ]);
    }
}
