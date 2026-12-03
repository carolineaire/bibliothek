<?php

namespace App\DataFixtures;

use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CategoryFixtures extends Fixture
{
    public const CATEGORIES = [
        'Fantasy' => 'Univers imaginaires, magie et aventures.',
        'Science-fiction' => 'Futur, technologies et exploration spatiale.',
        'Romance' => 'Histoires d’amour et relations humaines.',
        'Policier' => 'Enquêtes criminelles et mystères.',
        'Thriller' => 'Suspense, tension et rebondissements.',
        'Horreur' => 'Histoires effrayantes et surnaturelles.',
        'Histoire' => 'Événements et périodes historiques.',
        'Biographie' => 'Récits de vie et parcours personnels.',
        'Informatique' => 'Programmation et nouvelles technologies.',
        'Philosophie' => 'Réflexions sur le monde et l’existence.',
        'Aventure' => 'Voyages, découvertes et péripéties.',
        'Jeunesse' => 'Littérature destinée aux jeunes lecteurs.',
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::CATEGORIES as $name => $description) {
            $category = new Category();

            $category->setName($name);
            $category->setDescription($description);

            $manager->persist($category);

            $this->addReference('category_' . $name, $category);
        }

        $manager->flush();
    }
}
