<?php

namespace App\Form;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Category;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Regex;

class BookFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir le titre du livre.'),
                ],
            ])
            ->add('isbn', TextType::class, [
                'label' => 'ISBN',
                'attr' => ['placeholder' => '9782070612758', 'maxlength' => 13],
                'help' => '10 ou 13 chiffres, sans tirets.',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir l\'ISBN.'),
                    new Regex(
                        pattern: '/^(\d{9}[\dX]|\d{13})$/',
                        message: 'L\'ISBN doit contenir 10 ou 13 chiffres, sans tirets.',
                    ),
                ],
            ])
            ->add('authors', EntityType::class, [
                'label' => 'Auteur(s) existant(s)',
                'class' => Author::class,
                'choice_label' => fn (Author $a) => $a->getFirstname() . ' ' . $a->getLastname(),
                'query_builder' => fn (EntityRepository $r) => $r->createQueryBuilder('a')
                    ->orderBy('a.lastname', 'ASC'),
                'multiple' => true,
                'expanded' => true,
                'by_reference' => false,
                'required' => false,
            ])
            ->add('newAuthorFirstname', TextType::class, [
                'label' => 'Prénom',
                'mapped' => false,
                'required' => false,
            ])
            ->add('newAuthorLastname', TextType::class, [
                'label' => 'Nom',
                'mapped' => false,
                'required' => false,
            ])
            ->add('categories', EntityType::class, [
                'label' => 'Catégorie(s)',
                'class' => Category::class,
                'choice_label' => 'name',
                'query_builder' => fn (EntityRepository $r) => $r->createQueryBuilder('c')
                    ->orderBy('c.name', 'ASC'),
                'multiple' => true,
                'expanded' => true,
                'by_reference' => false,
                'constraints' => [
                    new Count(min: 1, minMessage: 'Veuillez choisir au moins une catégorie.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Résumé',
                'required' => false,
                'attr' => ['rows' => 5],
            ])
            ->add('publicationDate', DateType::class, [
                'label' => 'Date de parution',
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('pageCount', IntegerType::class, [
                'label' => 'Nombre de pages',
                'required' => false,
                'constraints' => [
                    new Positive(message: 'Le nombre de pages doit être positif.'),
                ],
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'Nombre d\'exemplaires',
                'constraints' => [
                    new NotBlank(message: 'Veuillez indiquer le nombre d\'exemplaires.'),
                    new PositiveOrZero(message: 'La quantité ne peut pas être négative.'),
                ],
            ])
            ->add('coverImage', FileType::class, [
                'label' => 'Couverture',
                'mapped' => false,
                'required' => false,
                'help' => 'JPG, PNG ou WEBP — 2 Mo maximum.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez envoyer une image JPG, PNG ou WEBP.',
                        maxSizeMessage: 'L\'image ne doit pas dépasser 2 Mo.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Book::class,
        ]);
    }
}
