<?php

namespace App\DataFixtures;

use App\Entity\Book;
use App\Entity\Author;
use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class BookFixtures extends Fixture implements DependentFixtureInterface
{
    public const COUNT = 60;

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $titles = [
            'Fantasy' => [
                'Le Royaume des ombres',
                'La Couronne de cristal',
                'Les Héritiers du feu',
                'La Forêt des murmures',
                'Le Dernier Dragon',
            ],
            'Science-fiction' => [
                'Au-delà des étoiles',
                'Protocole Alpha',
                'La Dernière Orbite',
                'Les Enfants de Mars',
                'Horizon 2142',
            ],
            'Romance' => [
                'Un été avec toi',
                'Les Lettres oubliées',
                'Au hasard de nos chemins',
                'Encore un printemps',
                'Nos Promesses silencieuses',
            ],
            'Policier' => [
                'Le Mystère de la chambre bleue',
                'Meurtre au bord de Loire',
                'Les Secrets du commissaire',
                'Une Disparition inquiétante',
                'La Dernière Enquête',
            ],
            'Thriller' => [
                'Ne te retourne pas',
                'Derrière la porte',
                'Le Témoin silencieux',
                'Quarante-huit heures',
                'Personne ne doit savoir',
            ],
            'Horreur' => [
                'La Maison des murmures',
                'Les Ombres de minuit',
                'Le Village oublié',
                'Sous le plancher',
                'La Nuit sans fin',
            ],
            'Histoire' => [
                'Les Secrets du Moyen Âge',
                'Au temps des empires',
                'Les Grandes Révolutions',
                'Sur les traces des Romains',
                'L’Europe au fil des siècles',
            ],
            'Biographie' => [
                'Une vie de voyages',
                'Le Chemin de la réussite',
                'Souvenirs d’une autre époque',
                'Une Vie extraordinaire',
                'Au-delà des obstacles',
            ],
            'Informatique' => [
                'Apprendre la programmation',
                'Comprendre les bases de données',
                'Architecture logicielle moderne',
                'Les Fondamentaux du Web',
                'Introduction à la cybersécurité',
            ],
            'Philosophie' => [
                'Le Sens de l’existence',
                'Penser autrement',
                'La Liberté intérieure',
                'L’Art du questionnement',
                'Comprendre le bonheur',
            ],
            'Aventure' => [
                'Au bout du monde',
                'L’Île inconnue',
                'Les Trésors du désert',
                'Expédition vers le Nord',
                'Sur les chemins perdus',
            ],
            'Jeunesse' => [
                'Le Petit Renard courageux',
                'Les Aventures de Léo',
                'Le Jardin magique',
                'Une Étoile dans ma poche',
                'Le Secret des animaux',
            ],
        ];

        $i = 0;

        foreach ($titles as $categoryName => $bookTitles) {
            foreach ($bookTitles as $title) {
                $book = new Book();

                $book->setTitle($title);
                $book->setIsbn($faker->unique()->isbn13());
                $book->setDescription($faker->paragraph(5));
                $book->setPageCount($faker->numberBetween(100, 800));
                $book->setQuantity($faker->numberBetween(1, 8));
                $book->setCoverImage(null);

                // Date d'ajout à la bibliothèque
                $createdAt = \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-2 years', '-1 month')
                );

                $book->setCreatedAt($createdAt);

                // Sélection d'un ou deux auteurs
                $authorIndexes = $faker->randomElements(
                    range(0, AuthorFixtures::COUNT - 1),
                    $faker->numberBetween(1, 2)
                );

                $earliestPublication = new \DateTimeImmutable('-15 years');

                foreach ($authorIndexes as $authorIndex) {
                    $author = $this->getReference(
                        'author_' . $authorIndex,
                        Author::class
                    );

                    $book->addAuthor($author);

                    // L'auteur doit avoir au moins 18 ans à la publication
                    $minimumDate = \DateTimeImmutable::createFromInterface(
                        $author->getBirthDate()
                    )->modify('+18 years');

                    if ($minimumDate > $earliestPublication) {
                        $earliestPublication = $minimumDate;
                    }
                }

                // Publication antérieure à l'ajout en bibliothèque
                $book->setPublicationDate(
                    $faker->dateTimeBetween(
                        \DateTime::createFromImmutable($earliestPublication),
                        \DateTime::createFromImmutable($createdAt)
                    )
                );

                // Catégorie correspondant au titre
                $book->addCategory(
                    $this->getReference(
                        'category_' . $categoryName,
                        Category::class
                    )
                );

                $manager->persist($book);

                $this->addReference('book_' . $i, $book);

                $i++;
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            AuthorFixtures::class,
            CategoryFixtures::class,
        ];
    }
}
